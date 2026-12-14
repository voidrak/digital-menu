<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\PaymentAccount;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AdminPaymentAccountController extends Controller
{
    public function index(): JsonResponse
    {
        $accounts = PaymentAccount::orderBy('sort_order')->orderBy('id')->get();

        return response()->json($accounts);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'provider_name' => ['required', 'string', 'max:100'],
            'account_type' => ['required', 'string', Rule::in(['bank', 'mobile_money'])],
            'account_number' => ['required', 'string', 'max:80'],
            'account_holder' => ['nullable', 'string', 'max:120'],
            'is_active' => ['nullable', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
        ]);

        $account = PaymentAccount::create([
            'provider_name' => trim($validated['provider_name']),
            'account_type' => $validated['account_type'],
            'account_number' => trim($validated['account_number']),
            'account_holder' => isset($validated['account_holder']) ? trim($validated['account_holder']) ?: null : null,
            'is_active' => $validated['is_active'] ?? true,
            'sort_order' => $validated['sort_order'] ?? ((PaymentAccount::max('sort_order') ?? 0) + 1),
        ]);

        return response()->json($account, 201);
    }

    public function update(Request $request, PaymentAccount $paymentAccount): JsonResponse
    {
        $validated = $request->validate([
            'provider_name' => ['required', 'string', 'max:100'],
            'account_type' => ['required', 'string', Rule::in(['bank', 'mobile_money'])],
            'account_number' => ['required', 'string', 'max:80'],
            'account_holder' => ['nullable', 'string', 'max:120'],
            'is_active' => ['nullable', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
        ]);

        $paymentAccount->update([
            'provider_name' => trim($validated['provider_name']),
            'account_type' => $validated['account_type'],
            'account_number' => trim($validated['account_number']),
            'account_holder' => array_key_exists('account_holder', $validated)
                ? (trim((string) $validated['account_holder']) ?: null)
                : $paymentAccount->account_holder,
            'is_active' => $validated['is_active'] ?? $paymentAccount->is_active,
            'sort_order' => $validated['sort_order'] ?? $paymentAccount->sort_order,
        ]);

        return response()->json($paymentAccount);
    }

    public function destroy(PaymentAccount $paymentAccount): JsonResponse
    {
        $paymentAccount->delete();

        return response()->json(['message' => 'Payment account deleted.']);
    }
}
