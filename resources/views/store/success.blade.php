@extends('store.layout')
@section('title', 'Đặt hàng thành công | Trà Olong')
@section('content')
    <section class="order-success">
        <span class="success-mark" aria-hidden="true">✓</span>
        <h1>Đã nhận đơn hàng của bạn</h1>
        <p>Cảm ơn bạn đã chọn trà Olong. Cửa hàng sẽ liên hệ để xác nhận giao hàng.</p>
        <p class="order-code">{{ $order->order_code }}</p>
        <div class="order-overview">
            <div><h2>Giao đến</h2><p>{{ $order->recipient_name }}<br>{{ $order->recipient_phone }}<br>{{ $order->shipping_address }}</p></div>
            <div><h2>Thanh toán khi nhận hàng</h2><strong class="detail-price">{{ number_format($order->total, 0, ',', '.') }} ₫</strong><p>{{ \App\Models\Order::STATUSES[$order->status] }}</p></div>
        </div>
        @foreach($order->items as $item)
            <div class="summary-line"><span>{{ $item->product_name }} × {{ $item->quantity }}</span><strong>{{ number_format($item->quantity * $item->unit_price, 0, ',', '.') }} ₫</strong></div>
        @endforeach
        <a class="button" href="{{ route('home') }}#bo-suu-tap">Tiếp tục chọn trà</a>
    </section>
@endsection
