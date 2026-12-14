<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\DiningTable;
use App\Models\MenuItem;
use App\Models\Order;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PublicOrderController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'dining_table_id' => ['nullable', 'integer', 'exists:dining_tables,id'],
            'table_token' => ['nullable', 'string'],
            'customer_name' => ['nullable', 'string', 'max:100'],
            'customer_phone' => ['nullable', 'string', 'max:30'],
            'notes' => ['nullable', 'string', 'max:500'],
            'payment_method' => ['nullable', 'string', 'max:80'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.menu_item_id' => ['required', 'integer', 'exists:menu_items,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:50'],
            'items.*.notes' => ['nullable', 'string', 'max:255'],
        ]);

        $order = DB::transaction(function () use ($validated) {
            $table = null;
            if (! empty($validated['table_token'])) {
                $table = DiningTable::where('qr_token', $validated['table_token'])
                    ->orWhere('table_number', $validated['table_token'])
                    ->first();
            } elseif (! empty($validated['dining_table_id'])) {
                $table = DiningTable::find($validated['dining_table_id']);
            }

            $itemIds = collect($validated['items'])->pluck('menu_item_id')->unique();
            $menuItems = MenuItem::whereIn('id', $itemIds)->get()->keyBy('id');

            $orderItemsData = [];
            $totalAmount = 0;

            foreach ($validated['items'] as $entry) {
                /** @var MenuItem|null $menuItem */
                $menuItem = $menuItems->get($entry['menu_item_id']);
                if (! $menuItem || ! $menuItem->is_available) {
                    throw ValidationException::withMessages([
                        'items' => ['One or more selected menu items are currently unavailable.'],
                    ]);
                }

                $qty = (int) $entry['quantity'];
                $unitPrice = (float) $menuItem->price;
                $subtotal = round($unitPrice * $qty, 2);
                $totalAmount += $subtotal;

                $orderItemsData[] = [
                    'menu_item_id' => $menuItem->id,
                    'title_snapshot' => $menuItem->title,
                    'unit_price' => $unitPrice,
                    'quantity' => $qty,
                    'subtotal' => $subtotal,
                    'notes' => $entry['notes'] ?? null,
                ];
            }

            $nextSeq = (Order::max('id') ?? 0) + 1001;
            $orderNumber = 'ORD-'.$nextSeq;

            $order = Order::create([
                'order_number' => $orderNumber,
                'dining_table_id' => $table?->id,
                'table_label' => $table ? $table->name : 'Takeaway / Counter',
                'customer_name' => $validated['customer_name'] ?? null,
                'customer_phone' => $validated['customer_phone'] ?? null,
                'notes' => $validated['notes'] ?? null,
                'status' => 'pending',
                'payment_status' => 'unpaid',
                'payment_method' => $validated['payment_method'] ?? 'cash',
                'total_amount' => round($totalAmount, 2),
            ]);

            $order->items()->createMany($orderItemsData);

            return $order->load(['items', 'diningTable']);
        });

        return response()->json([
            'message' => 'Order placed successfully!',
            'order' => $order,
        ], 201);
    }

    public function show(string $orderNumber): JsonResponse
    {
        $order = Order::with(['items', 'diningTable'])
            ->where('order_number', $orderNumber)
            ->first();

        if (! $order) {
            return response()->json(['message' => 'Order not found.'], 404);
        }

        return response()->json($order);
    }
}
