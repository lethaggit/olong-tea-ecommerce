@extends('store.layout')
@section('title', 'Thanh toán | Trà Olong')
@section('content')
    <div class="page-heading"><a class="back-link" href="{{ route('cart.index') }}">← Giỏ hàng</a><h1>Hoàn tất đơn hàng</h1></div>
    <form method="POST" action="{{ route('checkout.store') }}" class="checkout-grid">
        @csrf
        <input type="hidden" name="order_code" value="{{ $quote['code'] }}">
        <section class="shipping-form">
            <h2>Thông tin nhận hàng</h2>
            <label for="recipient_name">Họ và tên người nhận</label>
            <input id="recipient_name" name="recipient_name" autocomplete="name" maxlength="120" value="{{ old('recipient_name') }}" required>
            <label for="recipient_phone">Số điện thoại</label>
            <input id="recipient_phone" name="recipient_phone" type="tel" autocomplete="tel" maxlength="20" value="{{ old('recipient_phone') }}" placeholder="Ví dụ 0901234567" required>
            <label for="shipping_address">Địa chỉ giao hàng</label>
            <textarea id="shipping_address" name="shipping_address" autocomplete="street-address" rows="3" maxlength="300" required>{{ old('shipping_address') }}</textarea>
            <h2 class="payment-heading">Thanh toán</h2>
            <p class="payment-option">Thanh toán khi nhận hàng (COD)</p>
        </section>
        <aside class="summary">
            <h2>Đơn hàng của bạn</h2>
            @foreach($items as $item)
                <div class="summary-line"><span>{{ $item['product']->name }} × {{ $item['quantity'] }}</span><strong>{{ number_format($item['line_total'], 0, ',', '.') }} ₫</strong></div>
            @endforeach
            <div class="summary-line"><span>Phí giao hàng</span><span>Miễn phí</span></div>
            <div class="summary-line total"><span>Tổng cộng</span><strong>{{ number_format($total, 0, ',', '.') }} ₫</strong></div>
            <button class="button full" type="submit">Xác nhận đặt hàng</button>
        </aside>
    </form>
@endsection
