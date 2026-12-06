<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        User::factory()->dispatcher()->create([
            'name' => 'Диспетчер',
            'email' => 'dispatcher@courier.test',
        ]);

        User::factory()->count(3)->sequence(
            ['name' => 'Иван Курьеров', 'email' => 'courier1@courier.test'],
            ['name' => 'Анна Курьерова', 'email' => 'courier2@courier.test'],
            ['name' => 'Пётр Курьерский', 'email' => 'courier3@courier.test'],
        )->create();

        $this->call([
            CourierProfileSeeder::class,
            OrderSeeder::class,
        ]);
    }
}
