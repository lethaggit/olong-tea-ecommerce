@extends('store.layout')
@section('title', 'Đặt hàng thành công | Trà Olong')

@php
    $order->items->loadMissing('product');
@endphp

@section('content')
    <section class="sf-success-page">
        {{-- Success Header (matches storefront-main order-placed/[id]/page.tsx) --}}
        <div class="sf-success-header">
            <svg class="sf-success-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M21.801 10A10 10 0 1 1 17 3.335"/>
                <path d="m9 11 3 3L22 4"/>
            </svg>
            <h1>Cảm ơn bạn đã đặt hàng, {{ $order->recipient_name }}!</h1>
            <p class="sf-success-code">Mã đơn hàng: <strong>{{ $order->order_code }}</strong></p>
            <p class="sf-success-sub">Đã nhận đơn hàng của bạn. Cửa hàng sẽ liên hệ để xác nhận giao hàng trong thời gian sớm nhất.</p>
        </div>

        {{-- Order Items Card --}}
        <div class="sf-success-card">
            <div class="sf-success-card-header">
                <h2>Sản phẩm đã đặt</h2>
            </div>

            <ul class="sf-success-items">
                @foreach($order->items as $item)
                    <li class="sf-success-item">
                        <div class="sf-success-item-thumb">
                            <img
                                src="{{ $item->product?->image_url ?? asset('assets/img/tea/collection.png') }}"
                                alt="{{ $item->product_name }}"
                                width="56"
                                height="56"
                            >
                        </div>
                        <div class="sf-success-item-info">
                            <h3>{{ $item->product_name }}</h3>
                            <p class="tabular-nums">Số lượng: {{ $item->quantity }} × {{ number_format($item->unit_price, 0, ',', '.') }} ₫</p>
                        </div>
                        <div class="sf-success-item-total tabular-nums">
                            {{ number_format($item->quantity * $item->unit_price, 0, ',', '.') }} ₫
                        </div>
                    </li>
                @endforeach
            </ul>

            <div class="sf-success-totals">
                <div class="sf-co-total-row">
                    <span style="color:var(--sf-muted-fg)">Tạm tính</span>
                    <span class="tabular-nums">{{ number_format($order->total, 0, ',', '.') }} ₫</span>
                </div>
                <div class="sf-co-total-row">
                    <span style="color:var(--sf-muted-fg)">Phí giao hàng</span>
                    <span>Miễn phí</span>
                </div>
                <div class="sf-co-total-row" style="padding-top:10px;border-top:1px solid var(--sf-border);font-weight:700;color:var(--sf-fg);font-size:1rem">
                    <span>Tổng cộng</span>
                    <span class="tabular-nums">{{ number_format($order->total, 0, ',', '.') }} ₫</span>
                </div>
            </div>
        </div>

        {{-- Shipping & Payment Details Card --}}
        <div class="sf-success-card">
            <div class="sf-success-info-grid">
                <div class="sf-success-info-col">
                    <h3>Giao đến</h3>
                    <p>
                        <strong style="color:var(--sf-fg)">{{ $order->recipient_name }}</strong><br>
                        {{ $order->recipient_phone }}<br>
                        {{ $order->shipping_address }}
                    </p>
                </div>

                <div class="sf-success-info-col">
                    <h3>Thanh toán & Trạng thái</h3>
                    <p>
                        Thanh toán khi nhận hàng (COD)<br>
                        <strong class="tabular-nums" style="color:var(--sf-fg)">{{ number_format($order->total, 0, ',', '.') }} ₫</strong>
                    </p>
                    <span class="sf-status-pill">{{ \App\Models\Order::STATUSES[$order->status] }}</span>
                </div>
            </div>
        </div>

        <div class="sf-success-actions">
            <a class="sf-btn sf-btn-primary sf-btn-lg" href="{{ route('home') }}#bo-suu-tap">Tiếp tục chọn trà</a>
        </div>
    </section>
@endsection
