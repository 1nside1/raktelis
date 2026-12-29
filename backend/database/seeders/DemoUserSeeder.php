<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/** Adds the shared demo account if it is missing. Safe to run again. */
class DemoUserSeeder extends Seeder
{
    public function run(): void
    {
        // Nobody knows this password. The "Use demo account" button is the only way in.
        User::firstOrCreate(['email' => User::DEMO_EMAIL], ['name' => 'Demo user', 'password' => Str::random(40)]);
    }
}
