<?php


namespace App\Http\Controllers\Api;


use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\RelayControl;


class RelayController extends Controller
{
    // Fungsi yang dipanggil ESP32 (GET)
    public function getStatus()
    {
        $relay = RelayControl::first();

        if (! $relay) {
            return response()->json([
                'status' => null,
                'relay_control' => null,
            ], 200);
        }

        return response()->json([
            'status' => $relay->status,
            'relay_control' => $relay->relay_control,
        ], 200);
    }

    public function updateStatus(Request $request)
    {
        $request->validate([
            'status' => 'required',
        ]);

        $relay = RelayControl::first();

        if (! $relay) {
            return response()->json(['message' => 'Relay belum dikonfigurasi'], 404);
        }

        $status = (string) (int) $request->status;
        $relay->update(['status' => $status]);

        return response()->json([
            'message' => 'Status Updated',
            'status' => $relay->fresh()->status,
        ]);
    }
}
