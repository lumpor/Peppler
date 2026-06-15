<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Merchant;
use App\Models\ReceivedOrder;
use App\Services\Inbound\InboundOrderReader;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Receives inbound purchase orders delivered by the Access Point and exposes
 * them to the merchant's shop.
 *
 *   POST /api/v1/inbound/documents       raw UBL Order or cXML OrderRequest in
 *   GET  /api/v1/inbound/orders          list received orders
 *   GET  /api/v1/inbound/orders/{id}     one received order (with raw payload)
 *
 * The merchant is authenticated by the api.key middleware. A real Access Point
 * integration would call POST /inbound/documents with the merchant's key when a
 * document arrives on the network; the body shown here is the bare document
 * (provider-specific envelopes would be unwrapped before this point).
 */
class InboundController extends Controller
{
    public function __construct(private readonly InboundOrderReader $reader)
    {
    }

    public function store(Request $request): JsonResponse
    {
        /** @var Merchant $merchant */
        $merchant = $request->user();

        $payload = $request->getContent();
        if (trim($payload) === '') {
            return response()->json(['message' => 'Empty request body.'], 422);
        }

        try {
            $order = $this->reader->read($payload);
        } catch (\Throwable $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        $received = $merchant->receivedOrders()->create([
            'format'          => $order->format,
            'order_reference' => $order->orderId,
            'buyer_name'      => $order->buyer['name'] ?? null,
            'currency'        => $order->currency,
            'payload'         => $payload,
            'parsed'          => $order->toArray(),
            'status'          => 'received',
        ]);

        return response()->json(['id' => $received->id, 'order' => $order->toArray()], 201);
    }

    public function index(Request $request): JsonResponse
    {
        /** @var Merchant $merchant */
        $merchant = $request->user();

        $orders = $merchant->receivedOrders()
            ->latest()
            ->get(['id', 'format', 'order_reference', 'buyer_name', 'currency', 'status', 'created_at']);

        return response()->json(['data' => $orders]);
    }

    public function show(Request $request, ReceivedOrder $receivedOrder): JsonResponse
    {
        if ($receivedOrder->merchant_id !== $request->user()->id) {
            abort(404);
        }

        return response()->json([
            'id'      => $receivedOrder->id,
            'format'  => $receivedOrder->format,
            'status'  => $receivedOrder->status,
            'order'   => $receivedOrder->parsed,
            'payload' => $receivedOrder->payload,
        ]);
    }
}
