@extends('store.layout')
@section('title', $product->name.' | Trà Olong')
@section('content')
    <a class="back-link" href="{{ route('home') }}#bo-suu-tap">← Bộ sưu tập trà</a>
    <section class="product-detail">
        <img class="detail-photo" src="{{ $product->image_url }}" alt="{{ $product->image_path ? $product->name : 'Ảnh minh họa bộ sưu tập trà Olong' }}" width="900" height="900">
        <div class="detail-copy">
            <p class="category">{{ $product->category->name }}</p>
            <h1>{{ $product->name }}</h1>
            <p class="detail-price">{{ number_format($product->price, 0, ',', '.') }} ₫</p>
            <div class="description">{!! nl2br(e($product->description)) !!}</div>
            <dl class="specs">
                <div><dt>Khối lượng</dt><dd>{{ $product->weight_grams }} g</dd></div>
                <div><dt>Mã sản phẩm</dt><dd>{{ $product->sku }}</dd></div>
                <div><dt>Tình trạng</dt><dd>{{ $product->stock_quantity > 0 ? 'Còn '.$product->stock_quantity.' sản phẩm' : 'Hết hàng' }}</dd></div>
            </dl>
            <form method="POST" action="{{ route('cart.store', $product) }}" class="add-form">
                @csrf
                <label for="quantity">Số lượng</label>
                <div class="quantity-action">
                    <input id="quantity" name="quantity" type="number" min="1" max="{{ min(99, max(1, $product->stock_quantity)) }}" value="1" required {{ $product->stock_quantity < 1 ? 'disabled' : '' }}>
                    <button class="button" {{ $product->stock_quantity < 1 ? 'disabled' : '' }}>Thêm vào giỏ</button>
                </div>
            </form>
            <p class="muted">Thanh toán khi nhận hàng · Miễn phí giao hàng trong bản demo.</p>
        </div>
    </section>
@endsection
