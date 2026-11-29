<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePriceAlertRequest;
use App\Http\Resources\PriceAlertResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class PriceAlertController extends Controller
{
    public function index(Request $request, int $id): AnonymousResourceCollection
    {
        $gadget = $request->user()->gadgets()->findOrFail($id);
        $alerts = $gadget->priceAlerts()->get()->each->setRelation('gadget', $gadget);

        return PriceAlertResource::collection($alerts);
    }

    public function store(StorePriceAlertRequest $request, int $id): JsonResponse
    {
        $alert = DB::transaction(function () use ($request, $id) {
            $gadget = $request->user()->gadgets()->lockForUpdate()->findOrFail($id);

            if ($gadget->status !== 'wishlist') {
                throw ValidationException::withMessages([
                    'gadget' => ['Alert harga hanya dapat ditambahkan pada gadget berstatus wishlist'],
                ]);
            }

            if ($gadget->priceAlerts()->count() >= 3) {
                throw ValidationException::withMessages([
                    'gadget' => ['Maksimal 3 alert harga untuk setiap gadget'],
                ]);
            }

            $alert = $gadget->priceAlerts()->create($request->validated());
            $alert->setRelation('gadget', $gadget);

            return $alert;
        });

        Log::info('Price alert stored successfully', [
            'user' => (string) $request->user()->id,
            'action' => 'store_price_alert',
            'reason' => 'price alert created by user',
            'gadget_id' => $id,
            'price_alert_id' => $alert->id,
        ]);

        return response()->json([
            'message' => 'Alert harga berhasil ditambahkan',
            'data' => new PriceAlertResource($alert),
        ], 201);
    }

    public function destroy(Request $request, int $id, int $alertId): JsonResponse
    {
        $gadget = $request->user()->gadgets()->findOrFail($id);
        $alert = $gadget->priceAlerts()->findOrFail($alertId);
        $alert->delete();

        Log::info('Price alert deleted successfully', [
            'user' => (string) $request->user()->id,
            'action' => 'delete_price_alert',
            'reason' => 'price alert deleted by user',
            'gadget_id' => $id,
            'price_alert_id' => $alertId,
        ]);

        return response()->json([
            'message' => 'Alert harga berhasil dihapus',
        ], 200);
    }
}
