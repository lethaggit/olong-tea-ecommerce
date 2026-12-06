@extends('admin.layout')
@section('title', $product->exists ? 'Sửa sản phẩm trà' : 'Thêm sản phẩm trà')
@section('content')
    <a href="{{ route('admin.products.index') }}">← Sản phẩm trà</a>
    <h1 class="my-4">{{ $product->exists ? 'Sửa sản phẩm trà' : 'Thêm sản phẩm trà' }}</h1>
    <div class="card"><div class="card-body">
        <form method="POST" enctype="multipart/form-data" action="{{ $product->exists ? route('admin.products.update', $product) : route('admin.products.store') }}">
            @csrf
            @if($product->exists) @method('PUT') <input type="hidden" name="original_stock" value="{{ old('original_stock', $product->stock_quantity) }}"> @endif
            <div class="row">
                <div class="col-md-8 mb-3"><label for="name" class="form-label">Tên sản phẩm</label><input class="form-control" id="name" name="name" maxlength="180" value="{{ old('name', $product->name) }}" required></div>
                <div class="col-md-4 mb-3"><label for="sku" class="form-label">Mã SKU</label><input class="form-control" id="sku" name="sku" maxlength="32" value="{{ old('sku', $product->sku) }}" required></div>
                <div class="col-md-6 mb-3"><label for="category_id" class="form-label">Danh mục trà</label><select class="form-select" id="category_id" name="category_id" required>@foreach($categories as $category)<option value="{{ $category->id }}" @selected(old('category_id', $product->category_id) == $category->id)>{{ $category->name }}</option>@endforeach</select></div>
                <div class="col-md-6 mb-3"><label for="slug" class="form-label">Đường dẫn sản phẩm</label><input class="form-control" id="slug" name="slug" maxlength="200" value="{{ old('slug', $product->slug) }}" placeholder="Tự tạo từ tên nếu bỏ trống"></div>
                <div class="col-md-4 mb-3"><label for="price" class="form-label">Giá bán (VND)</label><input class="form-control" id="price" name="price" type="number" min="1" max="999999999999" step="1" value="{{ old('price', $product->price) }}" required></div>
                <div class="col-md-4 mb-3"><label for="weight_grams" class="form-label">Khối lượng (g)</label><input class="form-control" id="weight_grams" name="weight_grams" type="number" min="1" max="999999" step="1" value="{{ old('weight_grams', $product->weight_grams) }}" required></div>
                <div class="col-md-4 mb-3"><label for="stock_quantity" class="form-label">Tồn kho</label><input class="form-control" id="stock_quantity" name="stock_quantity" type="number" min="0" max="999999999" step="1" value="{{ old('stock_quantity', $product->stock_quantity) }}" required></div>
                <div class="col-12 mb-3"><label for="description" class="form-label">Mô tả trà</label><textarea class="form-control" id="description" name="description" rows="5" maxlength="1000" required>{{ old('description', $product->description) }}</textarea></div>
                <div class="col-12 mb-3"><label for="image" class="form-label">Ảnh sản phẩm (JPG, PNG, WebP, tối đa 4 MB)</label><input class="form-control" id="image" name="image" type="file" accept="image/jpeg,image/png,image/webp">@if($product->image_path)<img class="mt-3 rounded" src="{{ $product->image_url }}" alt="{{ $product->name }}" width="120" height="100" style="object-fit:cover">@endif</div>
                <div class="col-12 mb-4"><input class="form-check-input me-2" type="checkbox" id="is_active" name="is_active" value="1" @checked(old('is_active', $product->is_active))><label for="is_active">Đang mở bán</label></div>
            </div>
            <button class="btn btn-primary">Lưu sản phẩm</button><a class="btn btn-link" href="{{ route('admin.products.index') }}">Quay lại</a>
        </form>
    </div></div>
@endsection
