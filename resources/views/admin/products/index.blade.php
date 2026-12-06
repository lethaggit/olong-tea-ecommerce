@extends('admin.layout')
@section('title', 'Sản phẩm trà')
@section('content')
    <div class="d-flex justify-content-between align-items-center mb-4"><h1>Sản phẩm trà</h1><a class="btn btn-primary" href="{{ route('admin.products.create') }}">Thêm sản phẩm</a></div>
    <div class="card"><div class="card-body table-responsive">
        <table class="table align-middle">
            <thead><tr><th>Sản phẩm</th><th>Danh mục</th><th>Giá bán</th><th>Tồn kho</th><th>Trạng thái</th><th>Thao tác</th></tr></thead>
            <tbody>
            @forelse($products as $product)
                <tr>
                    <td><strong>{{ $product->name }}</strong><br><small>{{ $product->sku }} · {{ $product->weight_grams }} g</small></td>
                    <td>{{ $product->category->name }}</td><td class="text-nowrap">{{ number_format($product->price, 0, ',', '.') }} ₫</td>
                    <td>{{ $product->stock_quantity }}</td><td>{{ $product->is_active ? 'Đang bán' : 'Ngừng bán' }}</td>
                    <td class="text-nowrap">
                        <a href="{{ route('admin.products.edit', $product) }}" class="btn btn-outline-primary btn-sm">Sửa</a>
                        <form class="d-inline" method="POST" action="{{ route('admin.products.destroy', $product) }}" onsubmit="return confirm('Xóa sản phẩm này? Sản phẩm đã có trong đơn sẽ chuyển sang ngừng bán.')">
                            @csrf @method('DELETE')<button class="btn btn-outline-danger btn-sm">Xóa</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6">Chưa có sản phẩm.</td></tr>
            @endforelse
            </tbody>
        </table>
        {{ $products->links('pagination::bootstrap-5') }}
    </div></div>
@endsection
