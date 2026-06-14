<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Sensor_data;

class SensorSeeder extends Seeder
{
    public function run()
    {
        Sensor_data::create([
            'device_id' => 'ESP32_TEST',
            'sensor_name' => 'Suhu',
            'value' => 28.5
        ]);

        Sensor_data::create([
            'device_id' => 'ESP32_TEST',
            'sensor_name' => 'Kelembapan',
            'value' => 70.2
        ]);

        Sensor_data::create([
            'device_id' => 'ESP32_TEST',
            'sensor_name' => 'Jarak',
            'value' => 25.0
        ]);
    }
}