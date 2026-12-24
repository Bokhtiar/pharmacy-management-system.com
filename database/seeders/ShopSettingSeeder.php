<?php

namespace Database\Seeders;

use App\Models\ShopSetting;
use Illuminate\Database\Seeder;

class ShopSettingSeeder extends Seeder
{
    /**
     * Create the settings row with placeholders to be replaced on the Settings page.
     */
    public function run(): void
    {
        ShopSetting::firstOrCreate(['id' => ShopSetting::SINGLETON_ID], [
            'pharmacy_name' => 'Your Pharmacy Name',
            'drug_license_no' => 'Not set',
            'phone' => 'Not set',
            'address' => 'Not set',
        ]);
    }
}
