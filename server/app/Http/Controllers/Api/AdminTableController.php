<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\DiningTable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class AdminTableController extends Controller
{
    public function index(): JsonResponse
    {
        $tables = DiningTable::withCount('orders')
            ->orderBy('id')
            ->get();

        return response()->json($tables);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'table_number' => ['required', 'string', 'max:30', 'unique:dining_tables,table_number'],
            'capacity' => ['required', 'integer', 'min:1', 'max:50'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $table = DiningTable::create([
            'name' => trim($validated['name']),
            'table_number' => strtoupper(trim($validated['table_number'])),
            'capacity' => $validated['capacity'],
            'qr_token' => $this->uniqueTokenForName($validated['name']),
            'is_active' => $validated['is_active'] ?? true,
        ]);

        return response()->json($table, 201);
    }

    public function update(Request $request, DiningTable $table): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'table_number' => [
                'required',
                'string',
                'max:30',
                Rule::unique('dining_tables', 'table_number')->ignore($table->id),
            ],
            'capacity' => ['required', 'integer', 'min:1', 'max:50'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $newName = trim($validated['name']);
        $qrToken = $table->qr_token;
        if ($newName !== $table->name) {
            $qrToken = $this->uniqueTokenForName($newName, $table->id);
        }

        $table->update([
            'name' => $newName,
            'table_number' => strtoupper(trim($validated['table_number'])),
            'capacity' => $validated['capacity'],
            'qr_token' => $qrToken,
            'is_active' => $validated['is_active'] ?? $table->is_active,
        ]);

        return response()->json($table);
    }

    public function regenerateQr(DiningTable $table): JsonResponse
    {
        $base = Str::slug($table->name) ?: Str::slug($table->table_number) ?: 'table';
        $table->update([
            'qr_token' => $base.'-'.Str::lower(Str::random(6)),
        ]);

        return response()->json($table);
    }

    public function destroy(DiningTable $table): JsonResponse
    {
        $table->delete();

        return response()->json(['message' => 'Table deleted.']);
    }

    private function uniqueTokenForName(string $name, ?int $ignoreId = null): string
    {
        $base = Str::slug($name) ?: 'table';
        $candidate = $base;
        $counter = 2;

        while (
            DiningTable::where('qr_token', $candidate)
                ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
                ->exists()
        ) {
            $candidate = $base.'-'.$counter++;
        }

        return $candidate;
    }
}
