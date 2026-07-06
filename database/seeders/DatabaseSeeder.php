<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::query()->updateOrCreate(
            ['email' => 'admin@marketplace.demo'],
            [
                'name' => 'Demo Admin',
                'password' => 'password',
            ]
        );

        $this->call(ProductSeeder::class);
    }
}
