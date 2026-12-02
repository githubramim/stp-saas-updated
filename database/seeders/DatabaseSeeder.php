<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $this->call(GradeScaleSeeder::class);
        $this->call(PlanSeeder::class);
        $this->call(SuperAdminSeeder::class);
    }
}
