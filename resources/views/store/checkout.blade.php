@extends('store.layout')
@section('title', 'Thanh toán | Trà Olong')

@section('checkout_layout')
    <div class="sf-checkout-shell">
        {{-- Mobile Checkout Header --}}
        <div class="sf-checkout-mobile-header">
            <header class="sf-checkout-header">
                <a class="sf-brand" href="{{ route('home') }}" aria-label="OLONG, trang chủ">
                    <svg class="sf-brand-mark" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M11 20A7 7 0 0 1 9.8 6.1C15.5 5 17 4.48 19 2c1 2 2 4.18 2 8 0 5.5-4.78 10-10 10Z"/>
                        <path d="M2 21c0-3 1.85-5.36 5.08-6C9.5 14.52 12 13 13 12"/>
                    </svg>
                    <span>OLONG</span>
                </a>
                <a class="sf-checkout-back" href="{{ route('cart.index') }}">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="m12 19-7-7 7-7"/>
                        <path d="M19 12H5"/>
                    </svg>
                    <span>Giỏ hàng</span>
                </a>
            </header>
        </div>

        {{-- Mobile Collapsible Order Summary (matches storefront-main MobileSummaryToggle) --}}
        <div class="sf-checkout-mobile-summary">
            <button
                type="button"
                id="sf-checkout-summary-toggle"
                class="sf-checkout-mobile-toggle"
                aria-expanded="false"
                aria-controls="sf-checkout-summary-panel"
            >
                <span class="sf-checkout-mobile-toggle-left">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" style="color:#4b5563" aria-hidden="true">
                        <path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z"/>
                        <path d="M3 6h18"/>
                        <path d="M16 10a4 4 0 0 1-8 0"/>
                    </svg>
                    <span id="sf-checkout-summary-label">Hiển thị tóm tắt đơn hàng</span>
                </span>
                <span class="sf-checkout-mobile-toggle-right tabular-nums">
                    <span>{{ number_format($total, 0, ',', '.') }} ₫</span>
                    <svg class="sf-chevron" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="m6 9 6 6 6-6"/>
                    </svg>
                </span>
            </button>

            <div id="sf-checkout-summary-panel" class="sf-checkout-mobile-panel">
                <div class="sf-co-items">
                    @foreach($items as $item)
                        <div class="sf-co-item">
                            <div class="sf-co-thumb-wrap">
                                <div class="sf-co-thumb">
                                    <img src="{{ $item['product']->image_url }}" alt="{{ $item['product']->name }}" width="64" height="64">
                                </div>
                                <span class="sf-co-qty-badge tabular-nums">{{ $item['quantity'] }}</span>
                            </div>
                            <div class="sf-co-item-info">
                                <p class="sf-co-item-name">{{ $item['product']->name }}</p>
                                <p class="sf-co-item-meta">{{ $item['product']->category->name ?? '' }} · {{ $item['product']->weight_grams }} g</p>
                            </div>
                            <div class="sf-co-item-price tabular-nums">{{ number_format($item['line_total'], 0, ',', '.') }} ₫</div>
                        </div>
                    @endforeach
                </div>
                <div class="sf-co-totals">
                    <div class="sf-co-total-row">
                        <span>Tạm tính</span>
                        <span class="tabular-nums">{{ number_format($total, 0, ',', '.') }} ₫</span>
                    </div>
                    <div class="sf-co-total-row">
                        <span>Phí giao hàng</span>
                        <span>Miễn phí</span>
                    </div>
                    <div class="sf-co-total-row is-grand">
                        <span class="sf-grand-label">Tổng cộng</span>
                        <span class="sf-co-grand-value">
                            <span class="sf-co-currency">VND</span>
                            <span class="sf-co-grand-amount tabular-nums">{{ number_format($total, 0, ',', '.') }} ₫</span>
                        </span>
                    </div>
                </div>
            </div>
        </div>

        {{-- Split-Screen Checkout Grid (matches storefront-main (checkout)/layout.tsx) --}}
        <div class="sf-checkout-grid">
            {{-- Left Column: White Checkout Form --}}
            <div class="sf-checkout-main">
                <div class="sf-checkout-main-inner">
                    <div class="sf-checkout-desktop-header">
                        <header class="sf-checkout-header">
                            <a class="sf-brand" href="{{ route('home') }}" aria-label="OLONG, trang chủ">
                                <svg class="sf-brand-mark" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M11 20A7 7 0 0 1 9.8 6.1C15.5 5 17 4.48 19 2c1 2 2 4.18 2 8 0 5.5-4.78 10-10 10Z"/>
                                    <path d="M2 21c0-3 1.85-5.36 5.08-6C9.5 14.52 12 13 13 12"/>
                                </svg>
                                <span>OLONG</span>
                            </a>
                            <a class="sf-checkout-back" href="{{ route('cart.index') }}">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="m12 19-7-7 7-7"/>
                                    <path d="M19 12H5"/>
                                </svg>
                                <span>Quay lại giỏ hàng</span>
                            </a>
                        </header>
                    </div>

                    <main id="content">
                        @if(session('success'))
                            <div class="sf-alert sf-alert-success" role="status" style="margin-bottom:24px">
                                <svg class="sf-alert-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                    <path d="M21.801 10A10 10 0 1 1 17 3.335"/>
                                    <path d="m9 11 3 3L22 4"/>
                                </svg>
                                <div class="sf-alert-body">{{ session('success') }}</div>
                            </div>
                        @endif

                        @if($errors->any())
                            <div class="sf-alert sf-alert-destructive" role="alert" style="margin-bottom:24px">
                                <svg class="sf-alert-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                    <circle cx="12" cy="12" r="10"/>
                                    <line x1="12" x2="12" y1="8" y2="12"/>
                                    <line x1="12" x2="12.01" y1="16" y2="16"/>
                                </svg>
                                <div class="sf-alert-body">
                                    @foreach($errors->all() as $message)
                                        <p>{{ $message }}</p>
                                    @endforeach
                                </div>
                            </div>
                        @endif

                        <form method="POST" action="{{ route('checkout.store') }}">
                            @csrf
                            <input type="hidden" name="order_code" value="{{ $quote['code'] }}">

                            {{-- Shipping Details --}}
                            <section class="sf-checkout-section">
                                <h1 class="sf-checkout-section-title">Thông tin nhận hàng</h1>
                                <div class="sf-field-stack">
                                    <div>
                                        <label class="sf-field-label" for="recipient_name">Họ và tên người nhận</label>
                                        <input
                                            id="recipient_name"
                                            class="sf-input"
                                            name="recipient_name"
                                            autocomplete="name"
                                            maxlength="120"
                                            value="{{ old('recipient_name') }}"
                                            placeholder="Nhập họ và tên người nhận"
                                            required
                                        >
                                    </div>

                                    <div>
                                        <label class="sf-field-label" for="recipient_phone">Số điện thoại</label>
                                        <input
                                            id="recipient_phone"
                                            class="sf-input"
                                            name="recipient_phone"
                                            type="tel"
                                            autocomplete="tel"
                                            maxlength="20"
                                            value="{{ old('recipient_phone') }}"
                                            placeholder="Ví dụ 0901234567"
                                            required
                                        >
                                    </div>

                                    <div>
                                        <label class="sf-field-label" for="shipping_address">Địa chỉ giao hàng</label>
                                        <textarea
                                            id="shipping_address"
                                            class="sf-textarea"
                                            name="shipping_address"
                                            autocomplete="street-address"
                                            rows="3"
                                            maxlength="300"
                                            placeholder="Số nhà, đường, phường/xã, quận/huyện, tỉnh/thành phố"
                                            required
                                        >{{ old('shipping_address') }}</textarea>
                                    </div>
                                </div>
                            </section>

                            {{-- Delivery Method --}}
                            <section class="sf-checkout-section">
                                <h2 class="sf-checkout-section-title">Phương thức giao hàng</h2>
                                <div class="sf-option-box">
                                    <div class="sf-option-left">
                                        <span class="sf-radio-dot" aria-hidden="true"></span>
                                        <div>
                                            <p class="sf-option-title">Giao hàng tiêu chuẩn</p>
                                            <p class="sf-option-sub">Đóng gói kín khí, giao hàng tận nơi</p>
                                        </div>
                                    </div>
                                    <span class="sf-option-price">Miễn phí</span>
                                </div>
                            </section>

                            {{-- Payment Method --}}
                            <section class="sf-checkout-section">
                                <h2 class="sf-checkout-section-title">Phương thức thanh toán</h2>
                                <div class="sf-option-box">
                                    <div class="sf-option-left">
                                        <span class="sf-radio-dot" aria-hidden="true"></span>
                                        <div>
                                            <p class="sf-option-title">Thanh toán khi nhận hàng (COD)</p>
                                            <p class="sf-option-sub">Thanh toán trực tiếp bằng tiền mặt khi nhận sản phẩm.</p>
                                        </div>
                                    </div>
                                </div>
                            </section>

                            <button class="sf-btn sf-btn-checkout" type="submit">Xác nhận đặt hàng</button>
                        </form>
                    </main>
                </div>

                <footer class="sf-checkout-footer">
                    <div class="sf-checkout-footer-inner">
                        <span>&copy; {{ date('Y') }} OLONG. Bảo lưu mọi quyền.</span>
                        <a href="{{ route('home') }}">Quay lại cửa hàng</a>
                    </div>
                </footer>
            </div>

            {{-- Right Column: Sticky Light Gray Order Summary Sidebar --}}
            <aside class="sf-checkout-sidebar" aria-label="Tóm tắt đơn hàng">
                <div class="sf-checkout-sidebar-inner">
                    <div class="sf-co-items">
                        @foreach($items as $item)
                            <div class="sf-co-item">
                                <div class="sf-co-thumb-wrap">
                                    <div class="sf-co-thumb">
                                        <img src="{{ $item['product']->image_url }}" alt="{{ $item['product']->name }}" width="64" height="64">
                                    </div>
                                    <span class="sf-co-qty-badge tabular-nums">{{ $item['quantity'] }}</span>
                                </div>
                                <div class="sf-co-item-info">
                                    <p class="sf-co-item-name">{{ $item['product']->name }}</p>
                                    <p class="sf-co-item-meta">{{ $item['product']->category->name ?? '' }} · {{ $item['product']->weight_grams }} g</p>
                                </div>
                                <div class="sf-co-item-price tabular-nums">{{ number_format($item['line_total'], 0, ',', '.') }} ₫</div>
                            </div>
                        @endforeach
                    </div>

                    <div class="sf-co-totals">
                        <div class="sf-co-total-row">
                            <span>Tạm tính</span>
                            <span class="tabular-nums">{{ number_format($total, 0, ',', '.') }} ₫</span>
                        </div>
                        <div class="sf-co-total-row">
                            <span>Phí giao hàng</span>
                            <span>Miễn phí</span>
                        </div>
                        <div class="sf-co-total-row is-grand">
                            <span class="sf-grand-label">Tổng cộng</span>
                            <span class="sf-co-grand-value">
                                <span class="sf-co-currency">VND</span>
                                <span class="sf-co-grand-amount tabular-nums">{{ number_format($total, 0, ',', '.') }} ₫</span>
                            </span>
                        </div>
                    </div>
                </div>
            </aside>
        </div>
    </div>
@endsection
