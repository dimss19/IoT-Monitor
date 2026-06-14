<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Sensor yang dipakai dashboard (nama di DB / dari perangkat)
    |--------------------------------------------------------------------------
    | Kunci: field JSON untuk frontend (suhu, kelembapan, jarak).
    | Nilai: alias sensor_name yang diterima (perbandingan case-insensitive).
    */
    'sensors' => [
        'suhu' => ['Suhu', 'Temperature', 'temperature', 'temp'],
        'kelembapan' => ['Kelembapan', 'Humidity', 'humidity', 'hum'],
        'jarak' => ['Jarak', 'Distance', 'distance', 'dist'],
    ],

    'critical_distance_cm' => 10,

];
