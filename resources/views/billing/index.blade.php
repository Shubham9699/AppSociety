@extends('layouts.app')
@section('title', $isManager ? 'Billing' : 'My bills')

@section('content')
    <div class="page-head">
        <div>
            <h1>{{ $isManager ? 'Billing and payment review' : 'My bills' }}</h1>
            @if ($isManager)
                <p>
                    @if ($resident)
                        Showing records for <strong>{{ $resident->name }}</strong>.
                        <a href="{{ route('billing.index') }}">Show the whole society</a>
                    @else
                        Society-wide maintenance bills. Approve or reject submitted payment proof here.
                    @endif
                </p>
            @else
                <p>Submit a transaction reference or a payment screenshot after you pay. The society office reviews it before the bill is marked paid.</p>
            @endif
        </div>
        @if ($isManager)
            <div class="actions">
                <button type="button" class="btn" data-modal-open="generate-modal">Generate monthly bills</button>
                <button type="button" class="btn btn-ghost" data-modal-open="generate-flat-modal">Bill one flat</button>
                <button type="button" class="btn btn-ghost" data-modal-open="bill-import-modal">Import (CSV)</button>
            </div>
        @endif
    </div>

    <div class="alert alert-info">No payment gateway is connected. This portal records payment details for review; it does not transfer money.</div>

    <div class="tiles">
        <div class="tile"><div class="label">Billed</div><div class="value">{{ inr($billed) }}</div></div>
        <div class="tile ok"><div class="label">Paid</div><div class="value">{{ inr($paid) }}</div></div>
        <div class="tile {{ $billed - $paid > 0 ? 'warn' : 'ok' }}"><div class="label">Outstanding</div><div class="value">{{ inr($billed - $paid) }}</div></div>
    </div>

    <div class="card">
        <form method="GET" action="{{ route('billing.index') }}" class="filters">
            @if ($isManager)
                <div class="field">
                    <label for="filter-resident">Resident</label>
                    <select id="filter-resident" name="resident">
                        <option value="">All residents</option>
                        @foreach ($residents as $option)
                            <option value="{{ $option->id }}" @selected(($filters['resident'] ?? '') == $option->id)>{{ $option->name }}</option>
                        @endforeach
                    </select>
                </div>
            @endif
            <div class="field">
                <label for="filter-status">Status</label>
                <select id="filter-status" name="status">
                    <option value="">All statuses</option>
                    @foreach (\App\Models\Bill::STATUSES as $value => $label)
                        <option value="{{ $value }}" @selected(($filters['status'] ?? '') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="filter-month">Billing month</label>
                <input id="filter-month" type="month" name="month" value="{{ $filters['month'] ?? '' }}">
            </div>
            <button type="submit" class="btn">Filter</button>
            <a class="btn btn-ghost" href="{{ route('billing.index') }}">Clear</a>
        </form>

        @if ($bills->isEmpty())
            <p class="empty">No bills match.</p>
        @else
            <div class="table-wrap">
                <table class="data">
                    <thead>
                    <tr>
                        <th scope="col">Sr No</th>
                        <th scope="col">Bill No</th>
                        <th scope="col">Flat</th>
                        @if ($isManager)<th scope="col">Resident</th>@endif
                        <th scope="col">Month</th>
                        <th scope="col">Amount</th>
                        <th scope="col">Due date</th>
                        <th scope="col">Status</th>
                        <th scope="col">Payment and review</th>
                        <th scope="col">Actions</th>
                    </tr>
                    </thead>
                    <tbody>
                    @foreach ($bills as $bill)
                        <tr>
                            <td class="num">{{ $bills->firstItem() + $loop->index }}</td>
                            <td class="nowrap">{{ $bill->bill_number }}</td>
                            <td>{{ $bill->flat?->label() }}</td>
                            @if ($isManager)<td>{{ $bill->flat?->owner?->name ?? '—' }}</td>@endif
                            <td class="nowrap">{{ $bill->billing_month->format('M Y') }}</td>
                            <td class="num">{{ inr($bill->amount) }}</td>
                            <td class="nowrap">{{ $bill->due_date->format('d M Y') }}</td>
                            <td>
                                <span class="badge badge-{{ $bill->status }}">{{ $bill->statusLabel() }}</span>
                                @if ($bill->isOverdue())<span class="badge badge-overdue">Overdue</span>@endif
                            </td>
                            <td class="small">
                                @if ($bill->transaction_reference)<div>Ref: {{ $bill->transaction_reference }}</div>@endif
                                @if ($bill->proof_path)<div><a href="{{ route('bills.proof', $bill) }}" target="_blank" rel="noopener">View payment screenshot</a></div>@endif
                                @if ($bill->proof_submitted_at)<div class="muted">Submitted {{ $bill->proof_submitted_at->format('d M Y') }}</div>@endif
                                @if ($bill->reviewed_at)
                                    <div class="muted">
                                        {{ $bill->status === 'rejected' ? 'Rejected' : 'Approved' }} {{ $bill->reviewed_at->format('d M Y') }}@if ($bill->reviewer) by {{ $bill->reviewer->name }}@endif
                                    </div>
                                @endif
                                @if ($bill->review_note)<div>Note: {{ $bill->review_note }}</div>@endif
                                @if (! $bill->transaction_reference && ! $bill->proof_path && ! $bill->reviewed_at)<span class="muted">—</span>@endif
                            </td>
                            <td>
                                <div class="actions">
                                    <a class="btn btn-ghost btn-sm" href="{{ route('bills.pdf', $bill) }}">PDF</a>
                                    @if ($isManager && $bill->status === 'pending_review')
                                        <button type="button" class="btn btn-sm" data-modal-open="review-modal"
                                                data-set="{{ json_encode(['action' => route('bills.review', $bill), 'bill' => $bill->id, 'label' => $bill->bill_number.' · Flat '.$bill->flat?->label().' · '.inr($bill->amount)]) }}">Review</button>
                                    @endif
                                    @if (! $isManager && $bill->acceptsPayment())
                                        <button type="button" class="btn btn-sm" data-modal-open="payment-modal"
                                                data-set="{{ json_encode(['action' => route('bills.payment', $bill), 'bill' => $bill->id, 'label' => $bill->billing_month->format('F Y').' · Flat '.$bill->flat?->label().' · '.inr($bill->amount)]) }}">{{ $bill->status === 'rejected' ? 'Resubmit payment' : 'Submit payment' }}</button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            {{ $bills->links('partials.pagination') }}
        @endif
    </div>
@endsection

@push('modals')
    @php $reopenBill = old('_bill') ? $bills->firstWhere('id', (int) old('_bill')) : null; @endphp

    @if ($isManager)
        <div class="modal" id="generate-modal" aria-hidden="true">
            <div class="modal-dialog" role="dialog" aria-modal="true" aria-labelledby="generate-modal-title">
                <div class="modal-head">
                    <h2 id="generate-modal-title">Generate monthly bills</h2>
                    <button type="button" class="modal-close" data-modal-close aria-label="Close">&times;</button>
                </div>
                <form method="POST" action="{{ route('bills.generate') }}">
                    @csrf
                    <input type="hidden" name="_modal" value="generate-modal">
                    <div class="modal-body">
                        <p>Creates one bill per assigned flat using its monthly maintenance amount. Flats already billed for the month are skipped, so nobody is billed twice.</p>
                        <div class="form-row">
                            <x-field scope="generate-modal" name="month" label="Billing month" type="month" required :value="now()->format('Y-m')" />
                            <x-field scope="generate-modal" name="due_date" label="Due date" type="date" required :value="now()->startOfMonth()->addDays(14)->format('Y-m-d')" />
                        </div>
                    </div>
                    <div class="modal-foot">
                        <button type="button" class="btn btn-ghost" data-modal-close>Cancel</button>
                        <button type="submit" class="btn">Generate bills</button>
                    </div>
                </form>
            </div>
        </div>

        <div class="modal" id="generate-flat-modal" aria-hidden="true">
            <div class="modal-dialog" role="dialog" aria-modal="true" aria-labelledby="generate-flat-modal-title">
                <div class="modal-head">
                    <h2 id="generate-flat-modal-title">Bill one flat</h2>
                    <button type="button" class="modal-close" data-modal-close aria-label="Close">&times;</button>
                </div>
                <form method="POST" action="{{ route('bills.generate-flat') }}">
                    @csrf
                    <input type="hidden" name="_modal" value="generate-flat-modal">
                    <div class="modal-body">
                        <x-select scope="generate-flat-modal" name="flat_id" label="Flat" required placeholder="Choose a flat"
                                  :options="$flats->mapWithKeys(fn ($f) => [$f->id => $f->label().' — '.($f->owner?->name ?? 'Unassigned')])->all()" />
                        <div class="form-row">
                            <x-field scope="generate-flat-modal" name="month" label="Billing month" type="month" required :value="now()->format('Y-m')" />
                            <x-field scope="generate-flat-modal" name="due_date" label="Due date" type="date" required :value="now()->startOfMonth()->addDays(14)->format('Y-m-d')" />
                        </div>
                        <x-field scope="generate-flat-modal" name="amount" label="Amount (₹)" type="number" min="1" step="0.01" help="Leave blank to use the flat's monthly maintenance amount." />
                    </div>
                    <div class="modal-foot">
                        <button type="button" class="btn btn-ghost" data-modal-close>Cancel</button>
                        <button type="submit" class="btn">Generate bill</button>
                    </div>
                </form>
            </div>
        </div>

        <div class="modal" id="bill-import-modal" aria-hidden="true">
            <div class="modal-dialog" role="dialog" aria-modal="true" aria-labelledby="bill-import-modal-title">
                <div class="modal-head">
                    <h2 id="bill-import-modal-title">Import charges and payments</h2>
                    <button type="button" class="modal-close" data-modal-close aria-label="Close">&times;</button>
                </div>
                <form method="POST" action="{{ route('bills.import') }}" enctype="multipart/form-data">
                    @csrf
                    <input type="hidden" name="_modal" value="bill-import-modal">
                    <div class="modal-body">
                        <p>Up to 500 rows per file. The whole file is validated before saving; one invalid or duplicate row rejects the import.</p>
                        <p>
                            <a href="{{ route('bills.template', 'blank') }}">Download blank template</a> ·
                            <a href="{{ route('bills.template', 'sample') }}">Download sample</a>
                        </p>
                        <p class="help">billing_month is YYYY-MM; due_date and paid_on are YYYY-MM-DD; status is unpaid or paid (paid rows need paid_on).</p>
                        <x-field scope="bill-import-modal" name="file" label="CSV file" type="file" required accept=".csv,text/csv" />
                    </div>
                    <div class="modal-foot">
                        <button type="button" class="btn btn-ghost" data-modal-close>Cancel</button>
                        <button type="submit" class="btn">Validate and import</button>
                    </div>
                </form>
            </div>
        </div>

        <div class="modal" id="review-modal" aria-hidden="true">
            <div class="modal-dialog" role="dialog" aria-modal="true" aria-labelledby="review-modal-title">
                <div class="modal-head">
                    <h2 id="review-modal-title">Review payment</h2>
                    <button type="button" class="modal-close" data-modal-close aria-label="Close">&times;</button>
                </div>
                <form method="POST" action="{{ $reopenBill ? route('bills.review', $reopenBill) : '#' }}">
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="_modal" value="review-modal">
                    <input type="hidden" name="_bill" value="{{ old('_bill') }}" data-bind-val="bill">
                    <div class="modal-body">
                        <p><strong data-bind="label">{{ $reopenBill?->bill_number }}</strong></p>
                        <p class="muted">Check the transaction reference or screenshot against your bank records before approving.</p>
                        <x-field scope="review-modal" name="review_note" label="Note to resident" type="textarea" maxlength="500" help="Required when rejecting, so the resident knows what to correct." />
                    </div>
                    <div class="modal-foot">
                        <button type="button" class="btn btn-ghost" data-modal-close>Cancel</button>
                        <button type="submit" name="decision" value="reject" class="btn btn-danger">Reject</button>
                        <button type="submit" name="decision" value="approve" class="btn">Approve and mark paid</button>
                    </div>
                </form>
            </div>
        </div>
    @else
        <div class="modal" id="payment-modal" aria-hidden="true">
            <div class="modal-dialog" role="dialog" aria-modal="true" aria-labelledby="payment-modal-title">
                <div class="modal-head">
                    <h2 id="payment-modal-title">Submit payment details</h2>
                    <button type="button" class="modal-close" data-modal-close aria-label="Close">&times;</button>
                </div>
                <form method="POST" action="{{ $reopenBill ? route('bills.payment', $reopenBill) : '#' }}" enctype="multipart/form-data">
                    @csrf
                    <input type="hidden" name="_modal" value="payment-modal">
                    <input type="hidden" name="_bill" value="{{ old('_bill') }}" data-bind-val="bill">
                    <div class="modal-body">
                        <p><strong data-bind="label">@if ($reopenBill){{ $reopenBill->billing_month->format('F Y') }} · {{ inr($reopenBill->amount) }}@endif</strong></p>
                        <p class="muted">Pay the society by your usual method first, then give the reference and/or a screenshot here. This does not transfer money.</p>
                        <x-field scope="payment-modal" name="transaction_reference" label="Transaction reference" maxlength="100" help="UPI, NEFT or cheque reference." />
                        <x-field scope="payment-modal" name="proof" label="Payment screenshot" type="file" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" help="JPG, PNG or WebP, up to 5 MB. Provide a reference, a screenshot, or both." />
                    </div>
                    <div class="modal-foot">
                        <button type="button" class="btn btn-ghost" data-modal-close>Cancel</button>
                        <button type="submit" class="btn">Submit for review</button>
                    </div>
                </form>
            </div>
        </div>
    @endif
@endpush
