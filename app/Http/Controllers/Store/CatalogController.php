<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\ProductCategory;
use Illuminate\Http\Request;

class CatalogController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate(['category' => 'nullable|string|max:140', 'q' => 'nullable|string|max:100']);
        $products = Product::with('category')->where('is_active', 1)
            ->when($filters['category'] ?? null, fn ($query, $slug) => $query->whereHas(
                'category', fn ($category) => $category->where('slug', $slug)
            ))
            ->when($filters['q'] ?? null, fn ($query, $term) => $query->where('name', 'like', '%'.$term.'%'))
            ->orderBy('id')->paginate(12)->withQueryString();

        return view('store.catalog', [
            'products' => $products,
            'categories' => ProductCategory::orderBy('id')->get(),
        ]);
    }

    public function show(Product $product)
    {
        abort_unless($product->is_active, 404);
        $product->load('category');

        return view('store.product', compact('product'));
    }
}
