<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     *
     * Order matters: ProductSeeder must run before RecipeSeeder, because
     * recipes reference products by name_en and RecipeIngredient inserts
     * will fail without a matching products row (FK + upsert key).
     */
    public function run(): void
    {
        $this->call([
            ProductSeeder::class,
            RecipeSeeder::class,
        ]);
    }
}
