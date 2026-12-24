<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'pharmacy_name', 'drug_license_no', 'phone', 'email', 'address', 'logo_url',
    'currency_symbol', 'default_tax_percent', 'invoice_prefix', 'return_prefix', 'po_prefix',
    'receipt_width_mm', 'receipt_footer_note', 'expiry_alert_days', 'allow_no_invoice_return',
    'auto_backup_enabled', 'auto_backup_time',
])]
class ShopSetting extends Model
{
    public const CREATED_AT = null;

    /** The id of the only row in this table. */
    public const SINGLETON_ID = 1;

    public $incrementing = false;

    /**
     * Every new instance is the single settings row.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'id' => self::SINGLETON_ID,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'default_tax_percent' => 'decimal:2',
            'receipt_width_mm' => 'integer',
            'expiry_alert_days' => 'integer',
            'allow_no_invoice_return' => 'boolean',
            'auto_backup_enabled' => 'boolean',
        ];
    }
}
