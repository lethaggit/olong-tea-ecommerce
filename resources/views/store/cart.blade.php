@extends('store.layout')
@section('title', 'Giỏ hàng | Trà Olong')

@section('content')
    @if($items->isEmpty())
        <div class="sf-container sf-cart-page">
            <div class="sf-empty-state">
                <svg width="88" height="88" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z"/>
                    <path d="M3 6h18"/>
                    <path d="M16 10a4 4 0 0 1-8 0"/>
                </svg>
                <h2>Giỏ hàng của bạn đang trống</h2>
                <p>Hãy chọn cho mình một hương trà Olong yêu thích cho ngày hôm nay.</p>
                <a href="{{ route('home') }}#bo-suu-tap" class="sf-btn sf-btn-primary sf-btn-lg">Tiếp tục mua sắm</a>
            </div>
        </div>
    @else
        <div class="sf-container sf-cart-page">
            <nav class="sf-breadcrumbs" aria-label="Điều hướng phân cấp">
                <ol>
                    <li><a href="{{ route('home') }}#bo-suu-tap">Trang chủ</a></li>
                    <li>
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg>
                        <span aria-current="page">Giỏ hàng</span>
                    </li>
                </ol>
            </nav>

            <h1 class="sf-page-title">Giỏ hàng của bạn</h1>

            <div class="sf-cart-grid">
                {{-- Cart Items Card (matches storefront-main cart/page.tsx) --}}
                <div>
                    <div class="sf-card">
                        @foreach($items as $item)
                            <article class="sf-cart-item">
                                <div class="sf-cart-item-main">
                                    @if($item['product'])
                                        <a class="sf-cart-thumb" href="{{ route('products.show', $item['product']->slug) }}">
                                            <img
                                                src="{{ $item['product']->image_url }}"
                                                alt="{{ $item['product']->name }}"
                                                width="96"
                                                height="96"
                                            >
                                        </a>
                                    @else
                                        <div class="sf-cart-thumb" aria-hidden="true"></div>
                                    @endif

                                    <div class="sf-cart-details">
                                        <h2>
                                            @if($item['product'])
                                                <a href="{{ route('products.show', $item['product']->slug) }}">{{ $item['product']->name }}</a>
                                            @else
                                                Sản phẩm đã được xóa
                                            @endif
                                        </h2>

                                        <p class="sf-cart-unit tabular-nums">
                                            @if($item['product'])
                                                {{ $item['product']->category->name ?? '' }} · {{ $item['product']->weight_grams }} g ·
                                            @endif
                                            {{ number_format($item['unit_price'], 0, ',', '.') }} ₫ / sản phẩm
                                        </p>

                                        @unless($item['available'])
                                            <p class="sf-cart-error">Sản phẩm không đủ số lượng hoặc đã ngừng bán.</p>
                                        @endunless

                                        <p class="sf-cart-line-total tabular-nums">{{ number_format($item['line_total'], 0, ',', '.') }} ₫</p>
                                    </div>
                                </div>

                                <div class="sf-cart-controls">
                                    @if($item['product'])
                                        <form action="{{ route('cart.update', $item['id']) }}" method="POST" class="sf-cart-qty-form">
                                            @csrf
                                            @method('PATCH')
                                            <label class="sr-only" for="qty-{{ $item['id'] }}">Số lượng {{ $item['product']->name }}</label>
                                            <div class="sf-qty" data-qty-picker data-auto-submit="true">
                                                <button type="button" class="sf-qty-btn" data-qty-dec aria-label="Giảm số lượng">
                                                    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path d="M5 12h14"/></svg>
                                                </button>
                                                <input
                                                    id="qty-{{ $item['id'] }}"
                                                    class="sf-qty-input"
                                                    name="quantity"
                                                    type="number"
                                                    min="1"
                                                    max="99"
                                                    value="{{ $item['quantity'] }}"
                                                    required
                                                >
                                                <button type="button" class="sf-qty-btn" data-qty-inc aria-label="Tăng số lượng">
                                                    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path d="M5 12h14"/><path d="M12 5v14"/></svg>
                                                </button>
                                            </div>
                                            <button type="submit" class="sf-btn sf-btn-outline sf-btn-sm">Cập nhật</button>
                                        </form>
                                    @endif

                                    <form action="{{ route('cart.destroy', $item['id']) }}" method="POST">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="sf-btn sf-btn-destructive sf-btn-sm">
                                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                <path d="M3 6h18"/>
                                                <path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6"/>
                                                <path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"/>
                                            </svg>
                                            <span>Bỏ khỏi giỏ</span>
                                        </button>
                                    </form>
                                </div>
                            </article>
                        @endforeach
                    </div>
                </div>

                {{-- Sticky Order Summary Card --}}
                <aside class="sf-summary-card">
                    <h2>Tóm tắt đơn hàng</h2>

                    <dl class="sf-summary-dl">
                        <div class="sf-summary-row">
                            <dt>Tạm tính</dt>
                            <dd class="tabular-nums">{{ number_format($total, 0, ',', '.') }} ₫</dd>
                        </div>
                        <div class="sf-summary-row">
                            <dt>Phí giao hàng</dt>
                            <dd>Miễn phí</dd>
                        </div>
                        <div class="sf-summary-row is-total">
                            <dt>Tổng cộng</dt>
                            <dd class="tabular-nums">{{ number_format($total, 0, ',', '.') }} ₫</dd>
                        </div>
                    </dl>

                    <div class="sf-summary-actions">
                        @if($items->every(fn ($item) => $item['available']))
                            <a href="{{ route('checkout.index') }}" class="sf-btn sf-btn-primary sf-btn-lg sf-btn-full">
                                Tiến hành đặt hàng
                            </a>
                        @else
                            <div class="sf-alert sf-alert-destructive" role="alert" style="margin-bottom:4px">
                                <div class="sf-alert-body">Cập nhật giỏ hàng để tiếp tục đặt hàng.</div>
                            </div>
                        @endif

                        <a href="{{ route('home') }}#bo-suu-tap" class="sf-btn sf-btn-link sf-btn-default sf-btn-full">
                            Tiếp tục chọn trà
                        </a>
                    </div>

                    <p class="sf-summary-footnote">Thanh toán khi nhận hàng (COD).</p>
                </aside>
            </div>
        </div>
    @endif
@endsection
