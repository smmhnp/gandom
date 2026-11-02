<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /** Production-safe by default: account provisioning is an explicit administrative action. */
    public function run(): void
    {
        // Intentionally do not create demo or default user accounts.
    }
}
