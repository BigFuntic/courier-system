<?php

namespace Database\Seeders;

use App\Models\CourierProfile;
use App\Models\User;
use App\UserRole;
use Illuminate\Database\Seeder;

class CourierProfileSeeder extends Seeder
{
    public function run(): void
    {
        User::where('role', UserRole::Courier->value)
            ->whereDoesntHave('courierProfile')
            ->get()
            ->each(fn (User $courier) => CourierProfile::factory()->for($courier)->create());
    }
}
