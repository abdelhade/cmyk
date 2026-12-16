<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            AccountSeeder::class,
            UserSeeder::class,
            CatalogSeeder::class,
            CustomerSeeder::class,
            SupplierSeeder::class,
            OrderSeeder::class,
        ]);
    }
}
