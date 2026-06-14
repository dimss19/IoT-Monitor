<?php


namespace Database\Seeders;


use Illuminate\Database\Seeder;


class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Memanggil RelaySeeder yang sudah Bapak buat
        $this->call([
            RelaySeeder::class,
            SensorSeeder::class,
        ]);
    }
}
