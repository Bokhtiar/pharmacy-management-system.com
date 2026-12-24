<?php

namespace App\Models;

use App\Enums\DosageForm;
use Database\Factories\MedicineFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'brand_name', 'generic_name', 'strength', 'dosage_form', 'barcode', 'manufacturer_id', 'category_id', 'rack_id',
    'base_unit_name', 'reorder_level_base', 'is_controlled_drug', 'default_tax_percent', 'is_active',
])]
class Medicine extends Model
{
    /** @use HasFactory<MedicineFactory> */
    use HasFactory, SoftDeletes;

    /**
     * @return BelongsTo<Manufacturer, $this>
     */
    public function manufacturer(): BelongsTo
    {
        return $this->belongsTo(Manufacturer::class);
    }

    /**
     * @return BelongsTo<MedicineCategory, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(MedicineCategory::class, 'category_id');
    }

    /**
     * @return BelongsTo<Rack, $this>
     */
    public function rack(): BelongsTo
    {
        return $this->belongsTo(Rack::class);
    }

    /**
     * Largest unit first.
     *
     * @return HasMany<MedicineUnit, $this>
     */
    public function units(): HasMany
    {
        return $this->hasMany(MedicineUnit::class)->orderByDesc('conversion_factor')->orderBy('id');
    }

    /**
     * @return HasOne<MedicineUnit, $this>
     */
    public function baseUnit(): HasOne
    {
        return $this->hasOne(MedicineUnit::class)->where('is_base_unit', true);
    }

    /**
     * @return HasMany<MedicineBatch, $this>
     */
    public function batches(): HasMany
    {
        return $this->hasMany(MedicineBatch::class);
    }

    /**
     * The latest purchase, used to suggest prices and the supplier.
     *
     * @return HasOne<PurchaseItem, $this>
     */
    public function lastPurchaseItem(): HasOne
    {
        return $this->hasOne(PurchaseItem::class)->latestOfMany();
    }

    /**
     * Add "stock_base": the base units that may be sold today.
     *
     * @param  Builder<$this>  $query
     */
    public function scopeWithStock(Builder $query): void
    {
        $query->withSum(['batches as stock_base' => fn (Builder $query) => $query->sellable()->reorder()], 'qty_available');
    }

    /**
     * Active medicines at or below their reorder level.
     *
     * @param  Builder<$this>  $query
     */
    public function scopeLowStock(Builder $query): void
    {
        $query->withStock()->where('is_active', true)->where('reorder_level_base', '>=', MedicineBatch::sellable()->reorder()
            ->selectRaw('COALESCE(SUM(qty_available), 0)')->whereColumn('medicine_batches.medicine_id', 'medicines.id'));
    }

    /**
     * Match the brand, the generic name or the exact barcode.
     *
     * @param  Builder<$this>  $query
     */
    public function scopeSearch(Builder $query, string $term): void
    {
        $like = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $term).'%';

        $query->where(fn (Builder $query) => $query
            ->whereRaw("brand_name like ? escape '!'", [$like])
            ->orWhereRaw("generic_name like ? escape '!'", [$like])
            ->orWhere('barcode', $term));
    }

    /**
     * Other active brands with the same generic name and strength.
     *
     * @param  Builder<$this>  $query
     */
    public function scopeAlternativesTo(Builder $query, self $medicine): void
    {
        $query->whereKeyNot($medicine->id)
            ->where('generic_name', $medicine->generic_name)
            ->where('strength', $medicine->strength)
            ->where('brand_name', '!=', $medicine->brand_name)
            ->where('is_active', true);
    }

    public function label(): string
    {
        return "{$this->brand_name} {$this->strength}";
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'dosage_form' => DosageForm::class,
            'reorder_level_base' => 'integer',
            'is_controlled_drug' => 'boolean',
            'default_tax_percent' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }
}
