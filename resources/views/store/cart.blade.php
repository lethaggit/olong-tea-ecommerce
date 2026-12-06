@extends('store.layout')
@section('title', 'Giỏ hàng | Trà Olong')
@section('content')
    <div class="page-heading"><a class="back-link" href="{{ route('home') }}#bo-suu-tap">← Tiếp tục chọn trà</a><h1>Giỏ hàng của bạn</h1></div>
    @if($items->isEmpty())
        <div class="empty-state"><h2>Giỏ hàng đang trống</h2><p>Chọn một hương trà cho ngày hôm nay.</p><a href="{{ route('home') }}#bo-suu-tap" class="button">Chọn trà</a></div>
    @else
        <div class="checkout-grid">
            <div class="cart-items">
                @foreach($items as $item)
                    <article class="cart-row">
                        @if($item['product'])<img src="{{ $item['product']->image_url }}" alt="Ảnh minh họa trà" width="120" height="120">@endif
                        <div class="cart-product">
                            <h2>{{ $item['product']?->name ?? 'Sản phẩm đã được xóa' }}</h2>
                            <p>{{ number_format($item['unit_price'], 0, ',', '.') }} ₫ / sản phẩm</p>
                            @unless($item['available'])<p class="error-text">Sản phẩm không đủ số lượng hoặc đã ngừng bán.</p>@endunless
                            <div class="cart-actions">
                                @if($item['product'])
                                    <form action="{{ route('cart.update', $item['id']) }}" method="POST" class="inline-form">
                                        @csrf @method('PATCH')
                                        <label class="sr-only" for="qty-{{ $item['id'] }}">Số lượng {{ $item['product']->name }}</label>
                                        <input id="qty-{{ $item['id'] }}" name="quantity" type="number" min="1" max="99" value="{{ $item['quantity'] }}" required>
                                        <button class="text-button">Cập nhật</button>
                                    </form>
                                @endif
                                <form action="{{ route('cart.destroy', $item['id']) }}" method="POST">@csrf @method('DELETE')<button class="text-button muted">Bỏ khỏi giỏ</button></form>
                            </div>
                        </div>
                        <strong>{{ number_format($item['line_total'], 0, ',', '.') }} ₫</strong>
                    </article>
                @endforeach
            </div>
            <aside class="summary">
                <h2>Thông tin đơn hàng</h2>
                <div class="summary-line"><span>Tạm tính</span><span>{{ number_format($total, 0, ',', '.') }} ₫</span></div>
                <div class="summary-line"><span>Phí giao hàng</span><span>Miễn phí</span></div>
                <div class="summary-line total"><span>Tổng cộng</span><strong>{{ number_format($total, 0, ',', '.') }} ₫</strong></div>
                @if($items->every(fn ($item) => $item['available']))
                    <a href="{{ route('checkout.index') }}" class="button full">Đặt hàng</a>
                @else
                    <p class="error-text">Cập nhật giỏ hàng để tiếp tục đặt hàng.</p>
                @endif
                <p class="muted">Thanh toán khi nhận hàng (COD).</p>
            </aside>
        </div>
    @endif
@endsection
