<?php

namespace App\Http\Controllers;

use App\Models\Flat;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Services\CsvReader;
use App\Services\SocietyContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

class ResidentController extends Controller
{
    public const CSV_COLUMNS = [
        'name', 'email', 'phone', 'password', 'wing', 'flat_number', 'floor',
        'area_sqft', 'occupancy', 'parking_slot', 'maintenance_amount',
    ];

    public function __construct(protected SocietyContext $context, protected ActivityLogger $activity) {}

    public function store(Request $request)
    {
        $data = $request->validate($this->rules() + [
            'email' => ['required', 'email', 'max:190', 'unique:users,email'],
        ]);

        $existing = $this->findFlat($data['wing'], $data['flat_number']);

        if ($existing && $existing->owner_id) {
            throw ValidationException::withMessages([
                'flat_number' => 'Flat '.$existing->label().' is already assigned to another resident.',
            ]);
        }

        $resident = DB::transaction(fn () => $this->createResident($data, $existing));

        $this->activity->log('resident.created', 'Resident '.$resident->name.' was added with flat '.strtoupper($data['wing']).'-'.$data['flat_number'].'.', null, [
            'resident_id' => $resident->id,
        ]);

        return redirect()->route('directory.index')->with('status', $resident->name.' was added as a resident.');
    }

    public function import(Request $request, CsvReader $csv)
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:csv,txt', 'max:2048'],
        ]);

        $rows = $csv->read($request->file('file'), self::CSV_COLUMNS);

        $existingEmails = User::whereIn('email', array_map(fn ($r) => strtolower($r['email']), $rows))
            ->pluck('email')->map(fn ($e) => strtolower($e))->flip();
        $existingFlats = Flat::all()->keyBy(fn (Flat $f) => $this->flatKey($f->wing, $f->flat_number));

        $errors = [];
        $clean = [];
        $seenEmails = [];
        $seenFlats = [];

        foreach ($rows as $line => $row) {
            $row = array_map(fn ($v) => $v === '' ? null : $v, $row);
            $row['email'] = $row['email'] ? strtolower($row['email']) : null;
            $row['occupancy'] = $row['occupancy'] ? str_replace([' ', '-'], '_', strtolower($row['occupancy'])) : null;

            $validator = Validator::make($row, $this->rules());

            foreach ($validator->errors()->all() as $message) {
                $errors[] = "Row {$line}: {$message}";
            }

            if ($row['email']) {
                if (isset($existingEmails[$row['email']])) {
                    $errors[] = "Row {$line}: The email {$row['email']} already has an account.";
                } elseif (isset($seenEmails[$row['email']])) {
                    $errors[] = "Row {$line}: The email {$row['email']} is repeated (also on row {$seenEmails[$row['email']]}).";
                }
                $seenEmails[$row['email']] ??= $line;
            }

            if ($row['wing'] && $row['flat_number']) {
                $key = $this->flatKey($row['wing'], $row['flat_number']);
                if (isset($existingFlats[$key]) && $existingFlats[$key]->owner_id) {
                    $errors[] = "Row {$line}: Flat {$row['wing']}-{$row['flat_number']} is already assigned to a resident.";
                } elseif (isset($seenFlats[$key])) {
                    $errors[] = "Row {$line}: Flat {$row['wing']}-{$row['flat_number']} is repeated (also on row {$seenFlats[$key]}).";
                }
                $seenFlats[$key] ??= $line;
            }

            $clean[] = $row;
        }

        // All-or-nothing: one bad row rejects the whole file.
        if ($errors) {
            $shown = array_slice($errors, 0, 25);
            if (count($errors) > 25) {
                $shown[] = '…and '.(count($errors) - 25).' more problem(s).';
            }

            return redirect()->route('directory.index')
                ->with('import_errors', $shown)
                ->with('error', 'Nothing was imported. Fix the problems listed below and upload the file again.');
        }

        DB::transaction(function () use ($clean, $existingFlats) {
            foreach ($clean as $row) {
                $this->createResident($row, $existingFlats[$this->flatKey($row['wing'], $row['flat_number'])] ?? null);
            }
        });

        $this->activity->log('resident.imported', count($clean).' resident(s) imported from CSV.', null, ['count' => count($clean)]);

        return redirect()->route('directory.index')->with('status', count($clean).' resident(s) imported.');
    }

    public function template(string $type)
    {
        $rows = [self::CSV_COLUMNS];

        if ($type === 'sample') {
            $rows[] = ['Asha Kulkarni', 'asha.kulkarni@example.com', '9820011111', 'Replace@This1', 'A', '101', '1', '850', 'owner_occupied', 'P-12', '3500'];
            $rows[] = ['Vikram Shah', 'vikram.shah@example.com', '9820022222', 'Replace@This2', 'B', '204', '2', '1100', 'rented', '', '4200'];
        }

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            foreach ($rows as $row) {
                fputcsv($out, $row, ',', '"', '\\');
            }
            fclose($out);
        }, "residents-{$type}.csv", ['Content-Type' => 'text/csv']);
    }

    protected function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190'],
            'phone' => ['required', 'string', 'regex:/^[0-9+\-\s]{8,20}$/'],
            'password' => ['required', Password::min(8)],
            'wing' => ['required', 'string', 'max:10'],
            'flat_number' => ['required', 'string', 'max:20'],
            'floor' => ['required', 'integer', 'between:-5,200'],
            'area_sqft' => ['nullable', 'numeric', 'min:0', 'max:99999'],
            'occupancy' => ['required', Rule::in(array_keys(Flat::OCCUPANCIES))],
            'parking_slot' => ['nullable', 'string', 'max:30'],
            'maintenance_amount' => ['required', 'numeric', 'min:0', 'max:9999999'],
        ];
    }

    protected function createResident(array $data, ?Flat $existingFlat): User
    {
        $resident = User::create([
            'society_id' => $this->context->id(),
            'name' => $data['name'],
            'email' => strtolower($data['email']),
            'phone' => $data['phone'],
            'password' => $data['password'],
            'role' => User::ROLE_RESIDENT,
            'status' => 'active',
        ]);

        $flat = $existingFlat ?? new Flat;
        $flat->fill([
            'owner_id' => $resident->id,
            'wing' => strtoupper(trim($data['wing'])),
            'flat_number' => trim($data['flat_number']),
            'floor' => (int) $data['floor'],
            'area_sqft' => $data['area_sqft'] ?? null,
            'occupancy' => $data['occupancy'],
            'parking_slot' => $data['parking_slot'] ?? null,
            'maintenance_amount' => $data['maintenance_amount'],
        ])->save();

        return $resident;
    }

    protected function findFlat(string $wing, string $number): ?Flat
    {
        return Flat::where('wing', strtoupper(trim($wing)))->where('flat_number', trim($number))->first();
    }

    protected function flatKey(string $wing, string $number): string
    {
        return strtoupper(trim($wing)).'|'.strtoupper(trim($number));
    }
}
