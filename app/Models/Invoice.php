<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Invoice extends Model
{
    use HasFactory;

    protected $fillable = [
        'number', 'user_id', 'organization_id', 'subscription_id', 'status',
        'subtotal', 'discount_total', 'tax_total', 'total', 'amount_paid',
        'currency', 'tax_label', 'tax_rate', 'billing_address', 'notes',
        'issued_on', 'due_on', 'paid_at', 'pdf_path',
    ];

    protected function casts(): array
    {
        return [
            'subtotal'       => 'decimal:2',
            'discount_total' => 'decimal:2',
            'tax_total'      => 'decimal:2',
            'total'          => 'decimal:2',
            'amount_paid'    => 'decimal:2',
            'tax_rate'       => 'decimal:2',
            'issued_on'      => 'date',
            'due_on'         => 'date',
            'paid_at'        => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function subscription(): BelongsTo
    {
        return $this->belongsTo(Subscription::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(InvoiceItem::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    public function recalculate(): void
    {
        $subtotal = (float) $this->items()->sum('amount');
        $tax = round(($subtotal - (float) $this->discount_total) * ((float) $this->tax_rate / 100), 2);

        $this->forceFill([
            'subtotal'  => $subtotal,
            'tax_total' => $tax,
            'total'     => round($subtotal - (float) $this->discount_total + $tax, 2),
        ])->save();
    }

    public function isOverdue(): bool
    {
        return $this->status === 'open' && $this->due_on?->isPast();
    }

    public function balanceDue(): float
    {
        return max(0, (float) $this->total - (float) $this->amount_paid);
    }

    public function scopeOverdue($query)
    {
        return $query->where('status', 'open')->whereDate('due_on', '<', now());
    }

    public static function nextNumber(): string
    {
        $prefix = config('nexora.billing.invoice_prefix', 'NX');
        $sequence = (int) static::whereYear('created_at', now()->year)->count() + 1;

        return sprintf('%s-%s-%05d', $prefix, now()->format('Y'), $sequence);
    }

    public function getRouteKeyName(): string
    {
        return 'number';
    }
}
