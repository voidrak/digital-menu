<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\MenuItem;
use App\Services\CloudinaryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class AdminMenuItemController extends Controller
{
    private const DEFAULT_IMAGES = [
        'menu/meat-dish.svg',
        'menu/fasting-dish.svg',
        'menu/cold-drink.svg',
        'menu/hot-drink.svg',
    ];

    public function __construct(private readonly CloudinaryService $cloudinary)
    {
    }

    public function index(Request $request): JsonResponse
    {
        $query = MenuItem::with('category')
            ->orderBy('category_id')
            ->orderBy('sort_order')
            ->orderBy('id');

        if ($request->filled('category_id')) {
            $query->where('category_id', $request->integer('category_id'));
        }

        if ($request->filled('search')) {
            $search = $request->string('search')->trim();
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        return response()->json($query->get());
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
            'title' => ['required', 'string', 'max:160'],
            'description' => ['nullable', 'string', 'max:1000'],
            'price' => ['required', 'numeric', 'min:0'],
            'is_available' => ['nullable', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'image' => ['nullable', 'file', 'image', 'max:5120'],
        ]);

        $imagePath = null;
        if ($request->hasFile('image')) {
            $imagePath = $this->storeUploadedImage($request->file('image'));
        }

        $item = MenuItem::create([
            'category_id' => $validated['category_id'] ?? null,
            'title' => $validated['title'],
            'description' => $validated['description'] ?? null,
            'price' => $validated['price'],
            'image_path' => $imagePath,
            'is_available' => $request->boolean('is_available', true),
            'sort_order' => $validated['sort_order'] ?? ((MenuItem::max('sort_order') ?? 0) + 1),
        ]);

        return response()->json($item->load('category'), 201);
    }

    public function update(Request $request, MenuItem $menuItem): JsonResponse
    {
        $validated = $request->validate([
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
            'title' => ['required', 'string', 'max:160'],
            'description' => ['nullable', 'string', 'max:1000'],
            'price' => ['required', 'numeric', 'min:0'],
            'is_available' => ['nullable', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'image' => ['nullable', 'file', 'image', 'max:5120'],
            'remove_image' => ['nullable', 'boolean'],
        ]);

        $imagePath = $menuItem->image_path;

        if ($request->boolean('remove_image')) {
            $this->deleteCustomImage($menuItem->image_path);
            $imagePath = null;
        }

        if ($request->hasFile('image')) {
            $this->deleteCustomImage($menuItem->image_path);
            $imagePath = $this->storeUploadedImage($request->file('image'));
        }

        $menuItem->update([
            'category_id' => array_key_exists('category_id', $validated) ? $validated['category_id'] : $menuItem->category_id,
            'title' => $validated['title'],
            'description' => $validated['description'] ?? null,
            'price' => $validated['price'],
            'image_path' => $imagePath,
            'is_available' => $request->has('is_available') ? $request->boolean('is_available') : $menuItem->is_available,
            'sort_order' => $validated['sort_order'] ?? $menuItem->sort_order,
        ]);

        return response()->json($menuItem->fresh('category'));
    }

    public function destroy(MenuItem $menuItem): JsonResponse
    {
        $this->deleteCustomImage($menuItem->image_path);
        $menuItem->delete();

        return response()->json(['message' => 'Menu item deleted.']);
    }

    private function storeUploadedImage(UploadedFile $file): string
    {
        if ($this->cloudinary->isConfigured()) {
            return $this->cloudinary->upload($file);
        }

        return $file->store('menu', 'public');
    }

    private function deleteCustomImage(?string $path): void
    {
        if (! $path || in_array($path, self::DEFAULT_IMAGES, true)) {
            return;
        }

        if (str_contains($path, 'res.cloudinary.com')) {
            $this->cloudinary->deleteByUrl($path);

            return;
        }

        if (Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);
        }
    }
}
