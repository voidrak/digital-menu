<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CafeSetting;
use App\Models\Category;
use App\Models\DiningTable;
use App\Models\PaymentAccount;
use App\Models\User;
use Illuminate\Http\JsonResponse;

class PublicMenuController extends Controller
{
    public function settings(): JsonResponse
    {
        return response()->json(CafeSetting::current());
    }

    public function menu(): JsonResponse
    {
        $categories = Category::where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->with(['menuItems' => function ($query) {
                $query->where('is_available', true)
                    ->orderBy('sort_order')
                    ->orderBy('id');
            }])
            ->get();

        $tables = DiningTable::where('is_active', true)
            ->orderBy('id')
            ->get(['id', 'name', 'table_number', 'capacity', 'qr_token']);

        $paymentAccounts = PaymentAccount::where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get(['id', 'provider_name', 'account_type', 'account_number', 'account_holder']);

        $adminPhone = User::where('role', 'admin')->value('phone') ?? '0911746063';
        $cafeSetting = CafeSetting::current();

        return response()->json([
            'cafe' => [
                'name' => $cafeSetting->cafe_name,
                'subtitle' => $cafeSetting->cafe_subtitle,
                'primary_color' => $cafeSetting->primary_color,
                'accent_color' => $cafeSetting->accent_color,
                'currency' => $cafeSetting->currency,
                'telebirr' => $adminPhone,
                'cbe_account' => '1000104430744',
            ],
            'payment_accounts' => $paymentAccounts,
            'categories' => $categories,
            'tables' => $tables,
        ]);
    }

    public function resolveTable(string $token): JsonResponse
    {
        $table = DiningTable::where('is_active', true)
            ->where(function ($query) use ($token) {
                $query->where('qr_token', $token)
                    ->orWhere('table_number', $token);
            })
            ->first();

        if (! $table) {
            return response()->json(['message' => 'Table not found or inactive.'], 404);
        }

        return response()->json([
            'id' => $table->id,
            'name' => $table->name,
            'table_number' => $table->table_number,
            'capacity' => $table->capacity,
            'qr_token' => $table->qr_token,
        ]);
    }
}
