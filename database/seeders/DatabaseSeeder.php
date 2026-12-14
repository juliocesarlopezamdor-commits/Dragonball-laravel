<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Artisan;

class DatabaseSeeder extends Seeder
{
    /** Solo carga los peleadores de demostración (idempotente). */
    public function run(): void
    {
        Artisan::call('torneo:cargar-demo');
    }
}
