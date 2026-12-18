<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ProductController extends Controller
{
    // Menampilkan semua produk
    public function index()
    {
        $products = Product::latest()->get();

        return response()->json([
            'message' => 'Data produk berhasil diambil',
            'data' => $products->map(fn (Product $product) => $this->withImageUrl($product))
        ]);
    }

    // Menambahkan produk
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'category' => 'required|string|in:Hemat,Reguler,Premium',
            'description' => 'nullable|string',
            'price' => 'required|numeric|min:0',
            'stock' => 'required|integer|min:0',
            'image' => 'required|image|mimes:jpg,jpeg,png,webp|max:2048',
        ]);

        if (! $request->hasFile('image')) {
            abort(422, 'Foto produk wajib diunggah.');
        }

        $imagePath = $request->file('image')->store('products', 'public');
        if (! $imagePath) {
            abort(500, 'Foto produk gagal disimpan.');
        }
        $validated['image'] = $imagePath;

        $product = Product::create($validated);

        return response()->json([
            'message' => 'Produk berhasil ditambahkan',
            'data' => $this->withImageUrl($product)
        ], 201);
    }

    // Menampilkan satu produk
    public function show(string $id)
    {
        $product = Product::findOrFail($id);

        return response()->json([
            'data' => $this->withImageUrl($product)
        ]);
    }

    public function image(string $id)
    {
        $product = Product::findOrFail($id);

        if (! $product->image || ! Storage::disk('public')->exists($product->image)) {
            abort(404, 'Foto produk tidak ditemukan.');
        }

        return Storage::disk('public')->response($product->image);
    }

    
// Mengubah produk
public function update(Request $request, string $id)
{
    $product = Product::findOrFail($id);

    $validated = $request->validate([
        'name' => 'sometimes|required|string|max:255',
        'category' => 'sometimes|required|string|in:Hemat,Reguler,Premium',
        'description' => 'nullable|string',
        'price' => 'sometimes|required|numeric|min:0',
        'stock' => 'sometimes|required|integer|min:0',
        'image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
        'is_active' => 'sometimes|boolean',
    ]);

    $previousImage = $product->image;

    if ($request->hasFile('image')) {
        $imagePath = $request->file('image')->store('products', 'public');

        if (!$imagePath) {
            return response()->json([
                'message' => 'Foto gagal disimpan.'
            ], 500);
        }

        $validated['image'] = $imagePath;
    }

    $product->update($validated);
    $product->refresh();

    if (
        $request->hasFile('image') &&
        $previousImage &&
        $previousImage !== $product->image
    ) {
        Storage::disk('public')->delete($previousImage);
    }

    return response()->json([
        'message' => 'Produk berhasil diperbarui',
        'data' => $this->withImageUrl($product)
    ]);
}


    // Menghapus produk
    public function destroy(string $id)
    {
        $product = Product::findOrFail($id);

        if ($product->image) {
            Storage::disk('public')->delete($product->image);
        }

        $product->delete();

        return response()->json([
            'message' => 'Produk berhasil dihapus'
        ]);
    }

    private function withImageUrl(Product $product): Product
    {
        $product->image_url = $product->image
            ? asset('storage/' . $product->image)
            : null;
        $product->image_display_url = $product->image
            ? url('/api/products/' . $product->id . '/image')
            : null;

        return $product;
    }
}
