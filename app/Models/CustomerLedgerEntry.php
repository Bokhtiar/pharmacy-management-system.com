<?php

namespace App\Models;

use App\Enums\CustomerLedgerType;
use App\Enums\PaymentMethod;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'customer_id', 'entry_type', 'debit', 'credit', 'balance_after', 'payment_method', 'shift_id', 'transaction_ref', 'reference_id', 'notes', 'created_by',
])]
class CustomerLedgerEntry extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'customer_ledger';

    /**
     * @return BelongsTo<Customer, $this>
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class)->withTrashed();
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by')->withTrashed();
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'entry_type' => CustomerLedgerType::class,
            'debit' => 'decimal:2',
            'credit' => 'decimal:2',
            'balance_after' => 'decimal:2',
            'payment_method' => PaymentMethod::class,
        ];
    }
}
