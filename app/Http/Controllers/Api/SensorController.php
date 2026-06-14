<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Sensor_data;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class SensorController extends Controller
{
    public function store(Request $request)
    {
        $request->validate([
            'device_id' => 'required',
            'data' => 'required|array',
        ]);

        $results = [];

        foreach ($request->data as $item) {
            $results[] = Sensor_data::create([
                'device_id' => $request->device_id,
                'sensor_name' => $item['sensor_name'],
                'value' => $item['value'],
            ]);
        }

        return response()->json([
            'status' => 'Success',
            'message' => count($results).' Data berhasil disimpan',
            'data' => $results,
        ], 201);
    }

    /** Nilai terbaru per sensor (sesuai config iot.sensors), opsional filter device_id. */
    public function latest(Request $request)
    {
        $deviceId = $request->query('device_id');
        $critical = (float) config('iot.critical_distance_cm', 10);

        $out = [
            'suhu' => null,
            'kelembapan' => null,
            'jarak' => null,
            'alert' => false,
        ];

        foreach (config('iot.sensors', []) as $key => $aliases) {
            $names = $this->sensorNameVariants($aliases);
            $q = Sensor_data::query()->whereIn('sensor_name', $names);
            if ($deviceId !== null && $deviceId !== '') {
                $q->where('device_id', $deviceId);
            }
            $row = $q->orderByDesc('created_at')->first();
            $out[$key] = $row ? (float) $row->value : null;
        }

        if ($out['jarak'] !== null && $out['jarak'] < $critical) {
            $out['alert'] = true;
        }

        return response()->json($out);
    }

    /** Titik grafik: kelompokkan pembacaan per detik + device_id. */
    public function chart(Request $request)
    {
        $deviceId = $request->query('device_id');
        $limitBuckets = min((int) $request->query('points', 20), 100);
        $allNames = collect(config('iot.sensors', []))
            ->flatten()
            ->unique()
            ->values()
            ->all();

        $q = Sensor_data::query()
            ->whereIn('sensor_name', $this->sensorNameVariants($allNames));
        if ($deviceId !== null && $deviceId !== '') {
            $q->where('device_id', $deviceId);
        }
        $rows = $q->orderByDesc('created_at')->limit(500)->get();

        $buckets = [];
        foreach ($rows as $r) {
            $ts = Carbon::parse($r->created_at)->format('Y-m-d H:i:s');
            $bucketKey = $r->device_id.'|'.$ts;
            if (! isset($buckets[$bucketKey])) {
                $buckets[$bucketKey] = [
                    'created_at' => $r->created_at->toIso8601String(),
                    'suhu' => null,
                    'kelembapan' => null,
                    'jarak' => null,
                ];
            }
            $field = $this->resolveSensorField($r->sensor_name);
            if ($field) {
                $buckets[$bucketKey][$field] = (float) $r->value;
            }
        }

        $series = collect($buckets)->sortBy('created_at')->values()->slice(-$limitBuckets)->values();

        return response()->json(['data' => $series]);
    }

    /** Riwayat baris mentah untuk tabel. */
    public function all(Request $request)
    {
        $deviceId = $request->query('device_id');
        $limit = min((int) $request->query('limit', 200), 500);

        $q = Sensor_data::query()->orderByDesc('created_at');
        if ($deviceId !== null && $deviceId !== '') {
            $q->where('device_id', $deviceId);
        }
        $rows = $q->limit($limit)->get();

        return response()->json([
            'data' => $rows->map(fn ($r) => [
                'sensor_name' => $r->sensor_name,
                'value' => $r->value,
                'device_id' => $r->device_id,
                'created_at' => $r->created_at->toIso8601String(),
            ]),
        ]);
    }

    /** Nama unik untuk whereIn (varian casing). */
    private function sensorNameVariants(array $aliases): array
    {
        $out = [];
        foreach ($aliases as $a) {
            $out[] = $a;
            $out[] = strtolower($a);
            $out[] = strtoupper($a);
        }

        return array_values(array_unique($out));
    }

    private function resolveSensorField(string $sensorName): ?string
    {
        $lower = strtolower(trim($sensorName));
        foreach (config('iot.sensors', []) as $key => $aliases) {
            foreach ($aliases as $a) {
                if (strtolower($a) === $lower) {
                    return $key;
                }
            }
        }

        return null;
    }
}
