<?php

namespace Tests\Concerns;

use App\Models\Medicine;
use App\Models\MedicineBatch;
use App\Models\Supplier;
use App\Models\User;
use App\Services\PurchaseService;

trait BuildsStock
{
    /**
     * Receive pieces of a medicine through a real purchase.
     */
    protected function stock(Medicine $medicine, int $pieces, string $batch = 'B1', int $expiresInDays = 365, string $cost = '1.00', string $mrp = '2.00', ?Supplier $supplier = null): MedicineBatch
    {
        app(PurchaseService::class)->receive([
            'supplier_id' => ($supplier ?? Supplier::factory()->create())->id,
            'invoice_no' => uniqid('S-'),
            'purchase_date' => today()->format('Y-m-d'),
            'payment_method' => 'CASH',
            'lines' => [[
                'medicine_id' => $medicine->id,
                'unit_id' => $this->unitId($medicine, 'Piece'),
                'batch_number' => $batch,
                'expiry_date' => today()->addDays($expiresInDays)->format('Y-m-d'),
                'qty_in_unit' => $pieces,
                'purchase_price_per_unit' => $cost,
                'mrp_per_unit' => $mrp,
            ]],
        ], User::firstOrFail());

        return MedicineBatch::where('medicine_id', $medicine->id)->where('batch_number', $batch)->sole();
    }

    protected function unitId(Medicine $medicine, string $name): int
    {
        return $medicine->units()->where('unit_name', $name)->sole()->id;
    }
}
