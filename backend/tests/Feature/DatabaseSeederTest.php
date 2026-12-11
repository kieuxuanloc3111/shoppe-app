<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DatabaseSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seed_tao_admin_va_countries_va_idempotent(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class); // chạy lại không nhân bản

        $this->assertSame(1, User::where('email', 'admin@test.com')->where('role', 'admin')->count());
        $this->assertSame(8, DB::table('countries')->count());
        $this->assertSame(0, DB::table('products')->count()); // không seed data rác
    }
}
