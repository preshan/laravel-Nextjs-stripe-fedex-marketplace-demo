<?php

namespace App\Http\Controllers\Api\Admin;

use App\Contracts\Shipping\ShippingCarrier;
use App\Http\Controllers\Controller;
use App\Http\Resources\OrderResource;
use App\Models\Order;
use App\Support\SignedUrlService;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    public function index(Request $request)
    {
        $query = Order::query()->with(['customer', 'items', 'shippingLabel'])->latest();

        if ($request->filled('payment_status')) {
            $query->where('payment_status', $request->string('payment_status'));
        }

        if ($request->filled('currency')) {
            $query->where('currency', strtoupper($request->string('currency')));
        }

        return OrderResource::collection($query->paginate(20));
    }

    public function show(Order $order)
    {
        return new OrderResource($order->load(['customer', 'items', 'shippingLabel']));
    }

    public function createLabel(
        Request $request,
        Order $order,
        ShippingCarrier $fedExService,
        SignedUrlService $signedUrls,
    ) {
        if ($order->payment_status !== 'paid') {
            return response()->json(['message' => 'Order must be paid before creating a label.'], 422);
        }

        $force = $request->boolean('force');
        $label = $fedExService->createLabel($order->loadMissing(['items', 'shippingLabel']), $force);

        return response()->json([
            'data' => [
                'id' => $label->id,
                'tracking_number' => $label->tracking_number,
                'label_url' => $signedUrls->labelShowUrl($label),
                'label_format' => $label->label_format,
                'label_source' => $label->label_source,
                'label_source_label' => OrderResource::labelSourceLabel($label->label_source),
                'is_demo' => $label->is_demo,
                'service' => $label->service,
            ],
        ]);
    }
}
