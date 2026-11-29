<?php

namespace App\Http\Controllers;

use App\Models\Bill;
use App\Models\Flat;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Services\CsvReader;
use App\Services\SocietyContext;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class BillController extends Controller
{
    public const CSV_COLUMNS = ['wing', 'flat_number', 'billing_month', 'amount', 'due_date', 'status', 'transaction_reference', 'paid_on'];

    public function __construct(protected SocietyContext $context, protected ActivityLogger $activity) {}

    public function index(Request $request)
    {
        $user = $request->user();
        $isManager = $user->isManager();

        $query = Bill::with(['flat.owner', 'reviewer'])->orderByDesc('billing_month')->orderBy('flat_id');

        $resident = null;
        $residents = collect();
        $flats = collect();

        if ($isManager) {
            $residents = User::inSociety($this->context->id())->where('role', User::ROLE_RESIDENT)->orderBy('name')->get();
            $flats = Flat::with('owner')->orderBy('wing')->orderBy('flat_number')->get();

            if ($request->filled('resident')) {
                $resident = $residents->firstWhere('id', (int) $request->query('resident'));
                abort_unless($resident, 404);
                $query->whereHas('flat', fn ($q) => $q->where('owner_id', $resident->id));
            }
        } else {
            // Residents only ever see bills for flats they own.
            $query->whereHas('flat', fn ($q) => $q->where('owner_id', $user->id));
        }

        if (isset(Bill::STATUSES[(string) $request->query('status')])) {
            $query->where('status', $request->query('status'));
        }

        if ($request->filled('month') && preg_match('/^\d{4}-\d{2}$/', $request->query('month'))) {
            $query->whereDate('billing_month', $request->query('month').'-01');
        }

        $totals = (clone $query)->reorder()->selectRaw(
            "COALESCE(SUM(amount),0) AS billed, COALESCE(SUM(CASE WHEN status = 'paid' THEN amount ELSE 0 END),0) AS paid"
        )->first();

        return view('billing.index', [
            'bills' => $query->paginate(25)->withQueryString(),
            'isManager' => $isManager,
            'residents' => $residents,
            'flats' => $flats,
            'resident' => $resident,
            'billed' => (float) $totals->billed,
            'paid' => (float) $totals->paid,
            'filters' => $request->only('resident', 'status', 'month'),
        ]);
    }

    /** Generate one month's bills for every assigned flat, skipping flats already billed. */
    public function generate(Request $request)
    {
        $data = $request->validate([
            'month' => ['required', 'date_format:Y-m'],
            'due_date' => ['required', 'date'],
        ]);

        $month = Carbon::createFromFormat('Y-m-d', $data['month'].'-01')->startOfDay();
        $flats = Flat::whereNotNull('owner_id')->where('maintenance_amount', '>', 0)->get();
        $billed = Bill::whereDate('billing_month', $month)->pluck('flat_id')->flip();

        $created = 0;
        DB::transaction(function () use ($flats, $billed, $month, $data, &$created) {
            foreach ($flats as $flat) {
                if (isset($billed[$flat->id])) {
                    continue;
                }
                $this->createBill($flat, $month, (float) $flat->maintenance_amount, $data['due_date']);
                $created++;
            }
        });

        $skipped = $flats->count() - $created;
        $label = $month->format('F Y');

        if ($created === 0) {
            return back()->with('error', "No bills were generated for {$label}. "
                .($flats->isEmpty() ? 'No flats have an owner and a maintenance amount.' : 'Every eligible flat is already billed for that month.'));
        }

        $this->activity->log('bills.generated', "{$created} bill(s) generated for {$label}.", null, ['month' => $data['month'], 'created' => $created, 'skipped' => $skipped]);

        return back()->with('status', "{$created} bill(s) generated for {$label}".($skipped ? "; {$skipped} flat(s) already billed were skipped." : '.'));
    }

    public function generateForFlat(Request $request)
    {
        $data = $request->validate([
            'flat_id' => ['required', 'integer'],
            'month' => ['required', 'date_format:Y-m'],
            'due_date' => ['required', 'date'],
            'amount' => ['nullable', 'numeric', 'min:1', 'max:9999999'],
        ]);

        $flat = Flat::find($data['flat_id']); // scoped to the current society
        if (! $flat) {
            throw ValidationException::withMessages(['flat_id' => 'Choose a flat from this society.']);
        }

        $month = Carbon::createFromFormat('Y-m-d', $data['month'].'-01')->startOfDay();

        if (Bill::where('flat_id', $flat->id)->whereDate('billing_month', $month)->exists()) {
            throw ValidationException::withMessages([
                'month' => 'Flat '.$flat->label().' already has a bill for '.$month->format('F Y').'.',
            ]);
        }

        $amount = (float) ($data['amount'] ?? $flat->maintenance_amount);
        if ($amount <= 0) {
            throw ValidationException::withMessages(['amount' => 'Enter an amount; this flat has no maintenance amount set.']);
        }

        $bill = $this->createBill($flat, $month, $amount, $data['due_date']);
        $this->activity->log('bills.generated', 'Bill '.$bill->bill_number.' generated for flat '.$flat->label().'.', null, ['bill_id' => $bill->id]);

        return back()->with('status', 'Bill generated for flat '.$flat->label().' ('.$month->format('F Y').').');
    }

    /** Import monthly charges and payment records. The whole file is validated before anything is saved. */
    public function import(Request $request, CsvReader $csv)
    {
        $request->validate(['file' => ['required', 'file', 'mimes:csv,txt', 'max:2048']]);

        $rows = $csv->read($request->file('file'), self::CSV_COLUMNS);
        $flats = Flat::all()->keyBy(fn (Flat $f) => strtoupper($f->wing).'|'.strtoupper($f->flat_number));
        $existing = Bill::all(['flat_id', 'billing_month'])
            ->mapWithKeys(fn (Bill $b) => [$b->flat_id.'|'.$b->billing_month->format('Y-m') => true]);

        $errors = [];
        $clean = [];
        $seen = [];

        foreach ($rows as $line => $row) {
            $row = array_map(fn ($v) => $v === '' ? null : $v, $row);
            $row['status'] = $row['status'] ? strtolower($row['status']) : 'unpaid';

            $validator = Validator::make($row, [
                'wing' => ['required', 'string'],
                'flat_number' => ['required', 'string'],
                'billing_month' => ['required', 'date_format:Y-m'],
                'amount' => ['required', 'numeric', 'min:1', 'max:9999999'],
                'due_date' => ['required', 'date_format:Y-m-d'],
                'status' => ['required', Rule::in(['unpaid', 'paid'])],
                'transaction_reference' => ['nullable', 'string', 'max:100'],
                'paid_on' => ['nullable', 'date_format:Y-m-d', 'required_if:status,paid'],
            ]);

            if ($validator->fails()) {
                foreach ($validator->errors()->all() as $message) {
                    $errors[] = "Row {$line}: {$message}";
                }

                continue;
            }

            $flat = $flats[strtoupper($row['wing']).'|'.strtoupper($row['flat_number'])] ?? null;
            if (! $flat) {
                $errors[] = "Row {$line}: Flat {$row['wing']}-{$row['flat_number']} does not exist in this society.";

                continue;
            }

            $key = $flat->id.'|'.$row['billing_month'];
            if (isset($existing[$key])) {
                $errors[] = "Row {$line}: Flat {$flat->label()} is already billed for {$row['billing_month']}.";
            } elseif (isset($seen[$key])) {
                $errors[] = "Row {$line}: Flat {$flat->label()} / {$row['billing_month']} is repeated (also on row {$seen[$key]}).";
            }
            $seen[$key] ??= $line;

            $clean[] = [$flat, $row];
        }

        if ($errors) {
            $shown = array_slice($errors, 0, 25);
            if (count($errors) > 25) {
                $shown[] = '…and '.(count($errors) - 25).' more problem(s).';
            }

            return back()->with('import_errors', $shown)
                ->with('error', 'Nothing was imported. Fix the problems listed below and upload the file again.');
        }

        DB::transaction(function () use ($clean, $request) {
            foreach ($clean as [$flat, $row]) {
                $month = Carbon::createFromFormat('Y-m-d', $row['billing_month'].'-01')->startOfDay();
                $bill = $this->createBill($flat, $month, (float) $row['amount'], $row['due_date']);

                if ($row['status'] === 'paid') {
                    $bill->update([
                        'status' => Bill::STATUS_PAID,
                        'transaction_reference' => $row['transaction_reference'],
                        'paid_at' => Carbon::createFromFormat('Y-m-d', $row['paid_on'])->startOfDay(),
                        'reviewed_by' => $request->user()->id,
                        'reviewed_at' => now(),
                        'review_note' => 'Recorded as paid by CSV import.',
                    ]);
                }
            }
        });

        $this->activity->log('bills.imported', count($clean).' bill record(s) imported from CSV.', null, ['count' => count($clean)]);

        return back()->with('status', count($clean).' bill record(s) imported.');
    }

    public function template(string $type)
    {
        $rows = [self::CSV_COLUMNS];

        if ($type === 'sample') {
            $rows[] = ['A', '101', now()->format('Y-m'), '3500', now()->startOfMonth()->addDays(14)->format('Y-m-d'), 'unpaid', '', ''];
            $rows[] = ['B', '204', now()->subMonth()->format('Y-m'), '4200', now()->subMonth()->startOfMonth()->addDays(14)->format('Y-m-d'), 'paid', 'UPI-REF-000123', now()->subMonth()->startOfMonth()->addDays(9)->format('Y-m-d')];
        }

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            foreach ($rows as $row) {
                fputcsv($out, $row, ',', '"', '\\');
            }
            fclose($out);
        }, "bills-{$type}.csv", ['Content-Type' => 'text/csv']);
    }

    /** Resident submits a transaction reference and/or a payment screenshot. No money moves. */
    public function submitPayment(Request $request, Bill $bill)
    {
        $this->authorizeOwner($request->user(), $bill);

        if (! $bill->acceptsPayment()) {
            return back()->with('error', 'Payment details cannot be submitted for this bill in its current state.');
        }

        $data = $request->validate([
            'transaction_reference' => ['nullable', 'string', 'max:100', 'required_without:proof'],
            'proof' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:5120', 'required_without:transaction_reference'],
        ], [
            'transaction_reference.required_without' => 'Enter a transaction reference or attach a payment screenshot.',
            'proof.required_without' => 'Attach a payment screenshot or enter a transaction reference.',
            'proof.max' => 'The payment screenshot may not be larger than 5 MB.',
            'proof.mimes' => 'The payment screenshot must be a JPG, PNG or WebP image.',
        ]);

        $oldProof = $bill->proof_path;
        $newProof = $request->hasFile('proof')
            ? $request->file('proof')->store('payment-proofs/'.$bill->society_id, 'local')
            : null;

        $bill->update([
            'status' => Bill::STATUS_PENDING_REVIEW,
            'transaction_reference' => $data['transaction_reference'] ?? null,
            'proof_path' => $newProof,
            'proof_submitted_at' => now(),
            'reviewed_by' => null,
            'reviewed_at' => null,
            'review_note' => null,
        ]);

        if ($oldProof) {
            Storage::disk('local')->delete($oldProof);
        }

        $this->activity->log('payment.submitted', 'Payment details submitted for bill '.$bill->bill_number.'.', null, [
            'bill_id' => $bill->id,
            'has_proof' => (bool) $newProof,
        ]);

        return back()->with('status', 'Payment details submitted. The society office will review them; the bill is not marked paid until then.');
    }

    public function review(Request $request, Bill $bill)
    {
        if ($bill->status !== Bill::STATUS_PENDING_REVIEW) {
            return back()->with('error', 'This bill has no payment submission waiting for review.');
        }

        $data = $request->validate([
            'decision' => ['required', Rule::in(['approve', 'reject'])],
            'review_note' => ['nullable', 'string', 'max:500', 'required_if:decision,reject'],
        ], ['review_note.required_if' => 'Tell the resident why the payment proof was rejected.']);

        $approved = $data['decision'] === 'approve';

        $bill->update([
            'status' => $approved ? Bill::STATUS_PAID : Bill::STATUS_REJECTED,
            'paid_at' => $approved ? now() : null,
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
            'review_note' => $data['review_note'] ?? null,
        ]);

        $this->activity->log(
            $approved ? 'payment.approved' : 'payment.rejected',
            'Payment for bill '.$bill->bill_number.' was '.($approved ? 'approved' : 'rejected').'.',
            null,
            ['bill_id' => $bill->id]
        );

        return back()->with('status', $approved ? 'Payment approved; the bill is marked paid.' : 'Payment proof rejected; the resident can correct and resubmit.');
    }

    public function proof(Request $request, Bill $bill)
    {
        $this->authorizeManagerOrOwner($request->user(), $bill);
        abort_unless($bill->proof_path && Storage::disk('local')->exists($bill->proof_path), 404);

        return Storage::disk('local')->response($bill->proof_path, 'payment-proof-'.$bill->bill_number.'.'.pathinfo($bill->proof_path, PATHINFO_EXTENSION));
    }

    public function pdf(Request $request, Bill $bill)
    {
        $this->authorizeManagerOrOwner($request->user(), $bill);
        $bill->load('flat.owner');

        return Pdf::loadView('bills.pdf', ['bill' => $bill, 'society' => $this->context->society()])
            ->setPaper('a4')
            ->setOption('enable_font_subsetting', true)
            ->download($bill->bill_number.'.pdf');
    }

    protected function createBill(Flat $flat, Carbon $month, float $amount, string $dueDate): Bill
    {
        return Bill::create([
            'flat_id' => $flat->id,
            'bill_number' => Bill::makeNumber($flat->society_id, $flat->id, $month),
            'billing_month' => $month,
            'amount' => $amount,
            'due_date' => $dueDate,
            'status' => Bill::STATUS_UNPAID,
        ]);
    }

    protected function authorizeOwner(User $user, Bill $bill): void
    {
        abort_unless($bill->flat && (int) $bill->flat->owner_id === (int) $user->id, 403);
    }

    protected function authorizeManagerOrOwner(User $user, Bill $bill): void
    {
        if (! $user->isManager()) {
            $this->authorizeOwner($user, $bill);
        }
    }
}
