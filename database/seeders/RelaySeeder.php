<?php


namespace Database\Seeders;


use Illuminate\Database\Seeder;
use App\Models\RelayControl; // Jangan lupa panggil modelnya


class RelaySeeder extends Seeder
{
    public function run()
    {
        // Membuat data awal untuk kontrol relay
        RelayControl::create([
            'relay_control' => 'Motor DC Utama',
            'status'      => '0', // Default awal mati
        ]);
    }
}
