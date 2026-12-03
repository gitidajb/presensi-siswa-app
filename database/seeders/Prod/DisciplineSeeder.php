<?php

namespace Database\Seeders\Prod;

use Illuminate\Database\Seeder;

class DisciplineSeeder extends Seeder
{
    public function run(): void
    {
        // Urutan penting: kategori membutuhkan tingkat pelanggaran.
        $this->call([
            ViolationSeveritySeeder::class,
            ViolationCategorySeeder::class,
            AchievementCategorySeeder::class,
            SpRuleSeeder::class,
        ]);
    }
}
