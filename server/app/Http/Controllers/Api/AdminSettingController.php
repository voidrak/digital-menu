<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CafeSetting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminSettingController extends Controller
{
    public function show(): JsonResponse
    {
        return response()->json(CafeSetting::current());
    }

    public function update(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'cafe_name' => ['required', 'string', 'max:120'],
            'cafe_subtitle' => ['nullable', 'string', 'max:160'],
            'primary_color' => ['required', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'accent_color' => ['nullable', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'currency' => ['nullable', 'string', 'max:16'],
        ]);

        $setting = CafeSetting::current();
        $setting->update([
            'cafe_name' => trim($validated['cafe_name']),
            'cafe_subtitle' => isset($validated['cafe_subtitle']) ? trim($validated['cafe_subtitle']) ?: null : null,
            'primary_color' => $validated['primary_color'],
            'accent_color' => $validated['accent_color'] ?? $validated['primary_color'],
            'currency' => isset($validated['currency']) ? strtoupper(trim($validated['currency'])) : $setting->currency,
        ]);

        return response()->json([
            'message' => 'Cafe branding and theme updated.',
            'settings' => $setting->fresh(),
        ]);
    }
}
