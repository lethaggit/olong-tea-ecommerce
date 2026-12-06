<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\ProductCategory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Throwable;

class ProductController extends Controller
{
    public function index()
    {
        return view('admin.products.index', [
            'products' => Product::with('category')->orderByDesc('id')->paginate(15),
        ]);
    }

    public function create()
    {
        return view('admin.products.form', [
            'product' => new Product(['is_active' => true, 'stock_quantity' => 0, 'weight_grams' => 100]),
            'categories' => ProductCategory::orderBy('id')->get(),
        ]);
    }

    public function edit(Product $product)
    {
        return view('admin.products.form', [
            'product' => $product,
            'categories' => ProductCategory::orderBy('id')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $path = $request->file('image')?->store('tea', 'public');
        try {
            Product::create([...$data, 'image_path' => $path ? 'storage/'.$path : null]);
        } catch (Throwable $exception) {
            if ($path) {
                Storage::disk('public')->delete($path);
            }
            throw $exception;
        }

        return redirect()->route('admin.products.index')->with('success', 'Đã thêm sản phẩm trà.');
    }

    public function update(Request $request, Product $product)
    {
        $data = $this->validated($request, $product);
        $request->validate(['original_stock' => 'required|integer|min:0|max:999999999']);
        $path = $request->file('image')?->store('tea', 'public');
        try {
            DB::transaction(function () use ($request, $product, $data, $path) {
                $locked = Product::whereKey($product->id)->lockForUpdate()->firstOrFail();
                if ($locked->stock_quantity !== (int) $request->input('original_stock')) {
                    throw ValidationException::withMessages(['stock_quantity' => 'Tồn kho vừa thay đổi. Hãy mở lại trang sửa để lấy số lượng mới.']);
                }
                $locked->update($path ? [...$data, 'image_path' => 'storage/'.$path] : $data);
            });
        } catch (Throwable $exception) {
            if ($path) {
                Storage::disk('public')->delete($path);
            }
            throw $exception;
        }

        return redirect()->route('admin.products.index')->with('success', 'Đã cập nhật sản phẩm.');
    }

    public function destroy(Product $product)
    {
        $archived = DB::transaction(function () use ($product) {
            $locked = Product::whereKey($product->id)->lockForUpdate()->firstOrFail();
            if ($locked->orderItems()->exists()) {
                $locked->update(['is_active' => false]);

                return true;
            }
            $locked->delete();

            return false;
        });

        return back()->with('success', $archived
            ? 'Sản phẩm đã có trong đơn hàng, đã chuyển sang ngừng bán.'
            : 'Đã xóa sản phẩm.');
    }

    private function validated(Request $request, ?Product $product = null): array
    {
        $request->merge([
            'slug' => $request->input('slug') ?: Str::slug((string) $request->input('name')),
            'is_active' => $request->boolean('is_active') ? 1 : 0,
        ]);

        $data = $request->validate([
            'category_id' => 'required|integer|exists:product_categories,id',
            'sku' => ['required', 'string', 'max:32', Rule::unique('products')->ignore($product?->id)],
            'name' => 'required|string|max:180',
            'slug' => ['required', 'string', 'max:200', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', Rule::unique('products')->ignore($product?->id)],
            'description' => 'required|string|max:1000',
            'weight_grams' => 'required|integer|min:1|max:999999',
            'price' => 'required|integer|min:1|max:999999999999',
            'stock_quantity' => 'required|integer|min:0|max:999999999',
            'is_active' => 'required|boolean',
            'image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:4096',
        ]);
        unset($data['image']);

        return $data;
    }
}
