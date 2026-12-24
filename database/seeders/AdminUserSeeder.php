<?php

namespace Database\Seeders;

use App\Enums\RoleName;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Validator;

class AdminUserSeeder extends Seeder
{
    /**
     * Create the first admin from the ADMIN_* values in .env.
     */
    public function run(): void
    {
        $validator = Validator::make(config('pharmacy.admin'), [
            'full_name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:150'],
            'phone' => ['required', 'string', 'max:30'],
            'password' => ['required', 'string', 'min:8'],
        ]);

        if ($validator->fails()) {
            $this->command?->error('Admin user not created. Check the ADMIN_* values in .env, then run db:seed again:');

            foreach ($validator->errors()->all() as $message) {
                $this->command?->line("  - {$message}");
            }

            return;
        }

        $admin = $validator->validated();

        User::withTrashed()->firstOrCreate(['email' => $admin['email']], [
            'role_id' => Role::where('name', RoleName::Admin->value)->firstOrFail()->id,
            'full_name' => $admin['full_name'],
            'phone' => $admin['phone'],
            'password_hash' => $admin['password'],
        ]);
    }
}
