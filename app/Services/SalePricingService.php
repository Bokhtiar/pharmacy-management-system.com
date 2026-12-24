<?php

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use App\Models\Medicine;
use App\Models\MedicineBatch;
use App\Models\MedicineUnit;
use App\Models\User;
use App\Support\Money;
use Illuminate\Support\Collection;

class SalePricingService
{
    /**
     * Base units that earlier lines of the cart already take, by batch id.
     *
     * @var array<int, int>
     */
    private array $reserved = [];

    public function __construct(
        private readonly StockService $stockService,
        private readonly ShopSettingService $shopSettingService,
    ) {}

    /**
     * Pick batches (earliest expiry first) and price a cart. All amounts are in cents.
     *
     * A line that needs more than one batch becomes several rows: whole units
     * where a batch can supply them, and base units for the rest.
     *
     * @param  array<int|string, array{medicine_id: int|string, unit_id: int|string, qty: int|string, discount_amount?: string|null}>  $lines
     * @param  bool  $lock  Lock the batches because the cart is about to be sold.
     * @return array{rows: list<array<string, mixed>>, subtotal: int, item_discount_total: int, invoice_discount: int, tax_total: int, grand_total: int, has_controlled_drug: bool}
     */
    public function price(array $lines, string|int|null $invoiceDiscount, bool $lock = false): array
    {
        $medicines = Medicine::with('units')->whereKey(array_column($lines, 'medicine_id'))->get()->keyBy('id');
        $batches = $this->sellableBatches($medicines->keys()->all(), $lock);
        $defaultTax = $this->shopSettingService->get()->default_tax_percent;
        $this->reserved = [];
        $rows = [];

        foreach ($lines as $key => $line) {
            $medicine = $medicines->get((int) $line['medicine_id']);
            $unit = $medicine?->units->firstWhere('id', (int) $line['unit_id']);

            if ($medicine === null || $unit === null || ! $medicine->is_active) {
                throw BusinessRuleException::because('A medicine in the cart is no longer for sale.', 'lines');
            }

            $lineRows = $this->allocate($medicine, $unit, (int) $line['qty'], $batches->get($medicine->id, collect()));
            $gross = array_sum(array_column($lineRows, 'gross'));
            $discount = Money::cents($line['discount_amount'] ?? 0);

            if ($discount > $gross) {
                throw BusinessRuleException::because("The discount on {$medicine->label()} is more than its price.", 'lines');
            }

            foreach (Money::allocate($discount, array_column($lineRows, 'gross')) as $index => $rowDiscount) {
                $row = $lineRows[$index];
                $tax = Money::percentOf($row['gross'] - $rowDiscount, $medicine->default_tax_percent ?? $defaultTax);
                $rows[] = [...$row, 'key' => $key, 'medicine' => $medicine, 'discount' => $rowDiscount, 'tax' => $tax, 'total' => $row['gross'] - $rowDiscount + $tax];
            }
        }

        $invoiceDiscount = Money::cents($invoiceDiscount);
        $total = array_sum(array_column($rows, 'total'));

        if ($invoiceDiscount > $total) {
            throw BusinessRuleException::because('The invoice discount is more than the total.', 'invoice_discount');
        }

        return [
            'rows' => $rows,
            'subtotal' => array_sum(array_column($rows, 'gross')),
            'item_discount_total' => array_sum(array_column($rows, 'discount')),
            'invoice_discount' => $invoiceDiscount,
            'tax_total' => array_sum(array_column($rows, 'tax')),
            'grand_total' => $total - $invoiceDiscount,
            'has_controlled_drug' => $medicines->contains('is_controlled_drug', true),
        ];
    }

    /**
     * Item and invoice discounts together may not pass the role's limit.
     *
     * @param  array<string, mixed>  $cart
     */
    public function ensureDiscountAllowed(array $cart, User $actor): void
    {
        $limit = $actor->role->max_discount_percent;
        $discount = $cart['item_discount_total'] + $cart['invoice_discount'];

        $allowed = intdiv($cart['subtotal'] * Money::cents($limit), 10000);

        if ($discount > $allowed) {
            throw BusinessRuleException::because(sprintf(
                'The discount is %s, but your role can give at most %s on this bill (%s%% of %s). Lower the discount to continue.',
                Money::fromCents($discount), Money::fromCents($allowed), $limit, Money::fromCents($cart['subtotal']),
            ), 'discount');
        }
    }

    public function unitPrice(MedicineBatch $batch, MedicineUnit $unit): int
    {
        return Money::divide(Money::units4($batch->mrp_base) * $unit->conversion_factor, 100);
    }

    /**
     * @param  list<int>  $medicineIds
     * @return Collection<int, Collection<int, MedicineBatch>> Keyed by medicine id.
     */
    private function sellableBatches(array $medicineIds, bool $lock): Collection
    {
        $batches = MedicineBatch::sellable()->whereIn('medicine_id', $medicineIds)->get();

        if ($lock) {
            // Another till may have sold stock before the lock was granted, so check again.
            $locked = $this->stockService->lock($batches->modelKeys());
            $batches = $batches->map(fn (MedicineBatch $batch): MedicineBatch => $locked[$batch->id])
                ->filter(fn (MedicineBatch $batch): bool => $batch->isSellable());
        }

        return $batches->toBase()->groupBy('medicine_id');
    }

    /**
     * @param  Collection<int, MedicineBatch>  $batches
     * @return list<array{batch: MedicineBatch, unit: MedicineUnit, qty: int, qty_base: int, unit_price: int, gross: int}>
     */
    private function allocate(Medicine $medicine, MedicineUnit $unit, int $quantity, Collection $batches): array
    {
        $needed = $quantity * $unit->conversion_factor;
        $rows = [];

        foreach ($batches as $batch) {
            $free = $batch->qty_available - ($this->reserved[$batch->id] ?? 0);
            $take = min($needed, $free);

            if ($take <= 0) {
                continue;
            }

            $this->reserved[$batch->id] = ($this->reserved[$batch->id] ?? 0) + $take;
            $needed -= $take;
            $whole = intdiv($take, $unit->conversion_factor);
            $rest = $take % $unit->conversion_factor;

            if ($whole > 0) {
                $rows[] = $this->row($batch, $unit, $whole);
            }

            if ($rest > 0) {
                $rows[] = $this->row($batch, $medicine->units->firstWhere('is_base_unit', true), $rest);
            }
        }

        if ($needed > 0) {
            $available = $quantity * $unit->conversion_factor - $needed;

            throw BusinessRuleException::because("Not enough stock of {$medicine->label()}: only {$available} {$medicine->base_unit_name} left for this line.", 'stock');
        }

        return $rows;
    }

    /**
     * @return array{batch: MedicineBatch, unit: MedicineUnit, qty: int, qty_base: int, unit_price: int, gross: int}
     */
    private function row(MedicineBatch $batch, MedicineUnit $unit, int $quantity): array
    {
        $price = $this->unitPrice($batch, $unit);

        return [
            'batch' => $batch,
            'unit' => $unit,
            'qty' => $quantity,
            'qty_base' => $quantity * $unit->conversion_factor,
            'unit_price' => $price,
            'gross' => $quantity * $price,
        ];
    }
}
