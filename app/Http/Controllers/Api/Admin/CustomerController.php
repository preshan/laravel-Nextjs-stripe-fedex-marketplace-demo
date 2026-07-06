<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Customer;

class CustomerController extends Controller
{
    public function index()
    {
        $customers = Customer::query()->withCount('orders')->latest()->paginate(20);

        return response()->json([
            'data' => $customers->map(fn (Customer $customer) => [
                'id' => $customer->id,
                'email' => $customer->email,
                'name' => $customer->name,
                'phone' => $customer->phone,
                'stripe_customer_id' => $customer->stripe_customer_id,
                'stripe_payload' => $customer->stripe_payload,
                'orders_count' => $customer->orders_count,
                'created_at' => optional($customer->created_at)?->toIso8601String(),
            ]),
            'meta' => [
                'current_page' => $customers->currentPage(),
                'last_page' => $customers->lastPage(),
                'total' => $customers->total(),
            ],
        ]);
    }

    public function show(Customer $customer)
    {
        $customer->load(['orders.items', 'orders.shippingLabel']);

        return response()->json([
            'data' => [
                'id' => $customer->id,
                'email' => $customer->email,
                'name' => $customer->name,
                'phone' => $customer->phone,
                'stripe_customer_id' => $customer->stripe_customer_id,
                'stripe_payload' => $customer->stripe_payload,
                'orders' => $customer->orders,
            ],
        ]);
    }
}
