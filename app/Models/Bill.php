<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSociety;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Bill extends Model
{
    use BelongsToSociety;

    public const STATUS_UNPAID = 'unpaid';

    public const STATUS_PENDING_REVIEW = 'pending_review';

    public const STATUS_PAID = 'paid';

    public const STATUS_REJECTED = 'rejected';

    public const STATUSES = [
        self::STATUS_UNPAID => 'Unpaid',
        self::STATUS_PENDING_REVIEW => 'Pending review',
        self::STATUS_PAID => 'Paid',
        self::STATUS_REJECTED => 'Proof rejected',
    ];

    protected $fillable = [
        'flat_id', 'bill_number', 'billing_month', 'amount', 'due_date', 'status',
        'transaction_reference', 'proof_path', 'proof_submitted_at',
        'reviewed_by', 'reviewed_at', 'review_note', 'paid_at',
    ];

    protected $hidden = ['proof_path'];

    protected $casts = [
        'billing_month' => 'date',
        'due_date' => 'date',
        'amount' => 'decimal:2',
        'proof_submitted_at' => 'datetime',
        'reviewed_at' => 'datetime',
        'paid_at' => 'datetime',
    ];

    public function flat(): BelongsTo
    {
        return $this->belongsTo(Flat::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? ucfirst($this->status);
    }

    /** A resident may submit (or resubmit) payment details only in these states. */
    public function acceptsPayment(): bool
    {
        return in_array($this->status, [self::STATUS_UNPAID, self::STATUS_REJECTED], true);
    }

    public function isOverdue(): bool
    {
        return $this->status !== self::STATUS_PAID && $this->due_date->isPast() && ! $this->due_date->isToday();
    }

    public static function makeNumber(int $societyId, int $flatId, \DateTimeInterface $month): string
    {
        return sprintf('SB-%03d-%s-%04d', $societyId, $month->format('Ym'), $flatId);
    }
}
