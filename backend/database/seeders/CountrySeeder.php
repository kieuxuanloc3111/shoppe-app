<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CountrySeeder extends Seeder
{
    // idempotent — chạy lại không nhân bản
    public function run(): void
    {
        foreach (['Vietnam', 'United States', 'United Kingdom', 'Japan', 'Korea', 'China', 'Thailand', 'Singapore'] as $name) {
            DB::table('countries')->updateOrInsert(['name' => $name]);
        }
    }
}
