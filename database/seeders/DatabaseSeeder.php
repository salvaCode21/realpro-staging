<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            DbQuestionsSeeder::class,
            OptionsSeeder::class,
            KrTextsSeeder::class,
            OptionValueMapSeeder::class,
            MlSeedDataSeeder::class,
        ]);
    }
}
