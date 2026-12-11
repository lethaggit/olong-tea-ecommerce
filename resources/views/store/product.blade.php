@extends('store.layout')
@section('title', $product->name.' | Trà Olong')

@section('content')
    <div class="sf-container sf-pdp">
        {{-- Breadcrumbs (matches storefront-main Breadcrumbs.tsx) --}}
        <nav class="sf-breadcrumbs" aria-label="Điều hướng phân cấp">
            <ol>
                <li><a href="{{ route('home') }}">Trang chủ</a></li>
                <li>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg>
                    <a href="{{ route('home', ['category' => $product->category->slug]) }}#bo-suu-tap">{{ $product->category->name }}</a>
                </li>
                <li>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg>
                    <span aria-current="page">{{ $product->name }}</span>
                </li>
            </ol>
        </nav>

        {{-- Product Details Grid (matches ProductDetails.tsx & MediaGallery.tsx) --}}
        <section class="sf-pdp-grid">
            {{-- Media Gallery --}}
            <div>
                <button
                    type="button"
                    id="sf-lightbox-open"
                    class="sf-gallery-main"
                    aria-label="Phóng to hình ảnh {{ $product->name }}"
                >
                    <img
                        src="{{ $product->image_url }}"
                        alt="{{ $product->image_path ? $product->name : 'Ảnh minh họa bộ sưu tập trà Olong' }}"
                        width="900"
                        height="900"
                        fetchpriority="high"
                    >
                    <span class="sf-zoom-hint" aria-hidden="true">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="11" cy="11" r="8"/>
                            <line x1="21" x2="16.65" y1="21" y2="16.65"/>
                            <line x1="11" x2="11" y1="8" y2="14"/>
                            <line x1="8" x2="14" y1="11" y2="11"/>
                        </svg>
                        Nhấn để phóng to
                    </span>
                </button>
            </div>

            {{-- Product Info --}}
            <div>
                <a class="sf-pdp-category" href="{{ route('home', ['category' => $product->category->slug]) }}#bo-suu-tap">
                    {{ $product->category->name }}
                </a>

                <h1 class="sf-pdp-title">{{ $product->name }}</h1>

                <p class="sf-pdp-price tabular-nums">{{ number_format($product->price, 0, ',', '.') }} ₫</p>

                {{-- Stock Status --}}
                <div class="sf-stock-status {{ $product->stock_quantity > 0 ? 'is-in' : 'is-out' }}">
                    @if($product->stock_quantity > 0)
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M21.801 10A10 10 0 1 1 17 3.335"/>
                            <path d="m9 11 3 3L22 4"/>
                        </svg>
                        <span>Còn hàng ({{ $product->stock_quantity }} sản phẩm)</span>
                    @else
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="12" cy="12" r="10"/>
                            <path d="m15 9-6 6"/>
                            <path d="m9 9 6 6"/>
                        </svg>
                        <span>Hết hàng</span>
                    @endif
                </div>

                {{-- Quantity & Add to Cart Form --}}
                <form method="POST" action="{{ route('cart.store', $product) }}" class="sf-pdp-form">
                    @csrf
                    <label class="sf-pdp-form-label" for="quantity">Số lượng</label>
                    <div class="sf-pdp-buy-row">
                        <div class="sf-qty is-lg" data-qty-picker>
                            <button
                                type="button"
                                class="sf-qty-btn"
                                data-qty-dec
                                aria-label="Giảm số lượng"
                                {{ $product->stock_quantity < 1 ? 'disabled' : '' }}
                            >
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path d="M5 12h14"/></svg>
                            </button>
                            <input
                                id="quantity"
                                class="sf-qty-input"
                                name="quantity"
                                type="number"
                                min="1"
                                max="{{ min(99, max(1, $product->stock_quantity)) }}"
                                value="1"
                                required
                                {{ $product->stock_quantity < 1 ? 'disabled' : '' }}
                            >
                            <button
                                type="button"
                                class="sf-qty-btn"
                                data-qty-inc
                                aria-label="Tăng số lượng"
                                {{ $product->stock_quantity < 1 ? 'disabled' : '' }}
                            >
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path d="M5 12h14"/><path d="M12 5v14"/></svg>
                            </button>
                        </div>

                        <button
                            type="submit"
                            class="sf-btn sf-btn-primary sf-btn-lg"
                            {{ $product->stock_quantity < 1 ? 'disabled' : '' }}
                        >
                            @if($product->stock_quantity > 0)
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z"/>
                                    <path d="M3 6h18"/>
                                    <path d="M16 10a4 4 0 0 1-8 0"/>
                                </svg>
                                <span>Thêm vào giỏ hàng</span>
                            @else
                                <span>Hết hàng</span>
                            @endif
                        </button>
                    </div>
                </form>

                <div class="sf-pdp-note">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M11 21.73a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73z"/>
                        <path d="M12 22V12"/>
                        <polyline points="3.29 7 12 12 20.71 7"/>
                    </svg>
                    <span>Thanh toán khi nhận hàng (COD) · Miễn phí giao hàng.</span>
                </div>

                {{-- Description --}}
                @if(filled($product->description))
                    <div class="sf-pdp-section">
                        <h2>Mô tả sản phẩm</h2>
                        <div class="sf-pdp-description">{!! nl2br(e($product->description)) !!}</div>
                    </div>
                @endif

                {{-- Details --}}
                <div class="sf-pdp-section">
                    <h2>Thông tin chi tiết</h2>
                    <dl class="sf-specs-list">
                        <div class="sf-specs-row">
                            <dt>Mã sản phẩm</dt>
                            <dd>{{ $product->sku }}</dd>
                        </div>
                        <div class="sf-specs-row">
                            <dt>Danh mục</dt>
                            <dd>{{ $product->category->name }}</dd>
                        </div>
                        <div class="sf-specs-row">
                            <dt>Khối lượng</dt>
                            <dd>{{ $product->weight_grams }} g</dd>
                        </div>
                        <div class="sf-specs-row">
                            <dt>Tình trạng</dt>
                            <dd>{{ $product->stock_quantity > 0 ? 'Còn '.$product->stock_quantity.' sản phẩm' : 'Hết hàng' }}</dd>
                        </div>
                    </dl>
                </div>
            </div>
        </section>
    </div>

    {{-- Fullscreen Media Lightbox (matches MediaLightbox.tsx) --}}
    <div
        id="sf-lightbox"
        class="sf-lightbox"
        role="dialog"
        aria-modal="true"
        aria-label="Xem phóng to ảnh {{ $product->name }}"
        aria-hidden="true"
    >
        <button type="button" id="sf-lightbox-close" class="sf-lightbox-close" aria-label="Đóng ảnh phóng to">
            <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M18 6 6 18"/>
                <path d="m6 6 12 12"/>
            </svg>
        </button>
        <img
            src="{{ $product->image_url }}"
            alt="{{ $product->image_path ? $product->name : 'Ảnh minh họa bộ sưu tập trà Olong' }}"
        >
    </div>
@endsection
