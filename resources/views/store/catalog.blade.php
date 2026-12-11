@extends('store.layout')

@php
    $activeCategorySlug = request('category');
    $searchQuery = request('q');
    $activeCategory = $activeCategorySlug
        ? $categories->firstWhere('slug', $activeCategorySlug)
        : null;
    $isFiltered = filled($activeCategorySlug) || filled($searchQuery);
@endphp

@section('content')
    @if(! $isFiltered)
        {{-- Editorial Minimalist Hero (inspired by storefront-main HeroSection) --}}
        <section class="sf-hero">
            <div class="sf-container sf-hero-inner">
                <div>
                    <span class="sf-hero-eyebrow">Bộ sưu tập trà Olong</span>
                    <h1 class="sf-hero-title">Một chén trà,<br>một khoảng an yên.</h1>
                    <p class="sf-hero-desc">
                        Khám phá bộ sưu tập trà Olong tuyển chọn với hương thơm thanh tao, hậu vị ngọt dịu cho những phút giây thư thái mỗi ngày.
                    </p>
                    <div class="sf-hero-actions">
                        <a class="sf-btn sf-btn-primary sf-btn-lg" href="#bo-suu-tap">
                            Chọn trà ngay
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M5 12h14"/>
                                <path d="m12 5 7 7-7 7"/>
                            </svg>
                        </a>
                        <a class="sf-btn sf-btn-outline sf-btn-lg" href="{{ route('cart.index') }}">
                            Xem giỏ hàng
                        </a>
                    </div>
                </div>
                <div class="sf-hero-media">
                    <img
                        src="{{ asset('assets/img/tea/collection.png') }}"
                        alt="Bộ trà Olong minh họa với chén trà và lá trà"
                        width="1536"
                        height="1024"
                        fetchpriority="high"
                    >
                </div>
            </div>
        </section>
    @else
        {{-- Filtered Category / Search Header Banner (matches storefront-main CategoryBanner) --}}
        <section class="sf-listing-banner">
            <div class="sf-container">
                <nav class="sf-breadcrumbs" aria-label="Điều hướng phân cấp">
                    <ol>
                        <li><a href="{{ route('home') }}">Trang chủ</a></li>
                        <li>
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg>
                            @if($activeCategory && filled($searchQuery))
                                <a href="{{ route('home', ['category' => $activeCategory->slug]) }}#bo-suu-tap">{{ $activeCategory->name }}</a>
                            @elseif($activeCategory)
                                <span aria-current="page">{{ $activeCategory->name }}</span>
                            @else
                                <span aria-current="page">Tìm kiếm</span>
                            @endif
                        </li>
                        @if($activeCategory && filled($searchQuery))
                            <li>
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg>
                                <span aria-current="page">“{{ $searchQuery }}”</span>
                            </li>
                        @endif
                    </ol>
                </nav>
                @if(filled($searchQuery))
                    <h1>Kết quả tìm kiếm cho “{{ $searchQuery }}”</h1>
                    <p>Tìm thấy {{ $products->total() }} sản phẩm phù hợp{{ $activeCategory ? ' trong '.$activeCategory->name : '' }}.</p>
                @elseif($activeCategory)
                    <h1>{{ $activeCategory->name }}</h1>
                    <p>Khám phá {{ $products->total() }} sản phẩm thuộc dòng {{ $activeCategory->name }}.</p>
                @else
                    <h1>Bộ sưu tập trà</h1>
                    <p>Tìm thấy {{ $products->total() }} sản phẩm.</p>
                @endif
            </div>
        </section>
    @endif

    {{-- Main Catalog Section --}}
    <section class="sf-container sf-collection" id="bo-suu-tap">
        <div class="sf-section-header">
            <h2 class="sf-section-title">
                @if($activeCategory)
                    {{ $activeCategory->name }}
                @elseif(filled($searchQuery))
                    Sản phẩm phù hợp
                @else
                    Bộ sưu tập trà
                @endif
            </h2>
            <span class="sf-product-count tabular-nums">{{ $products->total() }} sản phẩm</span>
        </div>

        {{-- Filter & Search Toolbar (matches storefront-main ProductFilters) --}}
        <div class="sf-filter-bar">
            <nav class="sf-category-pills" aria-label="Danh mục trà">
                <a
                    class="sf-category-pill {{ ! $activeCategorySlug ? 'selected' : '' }}"
                    href="{{ route('home', array_filter(['q' => $searchQuery])) }}#bo-suu-tap"
                >
                    Tất cả
                </a>
                @foreach($categories as $category)
                    <a
                        class="sf-category-pill {{ $activeCategorySlug === $category->slug ? 'selected' : '' }}"
                        href="{{ route('home', array_filter(['category' => $category->slug, 'q' => $searchQuery])) }}#bo-suu-tap"
                    >
                        {{ $category->name }}
                    </a>
                @endforeach
            </nav>

            <form class="sf-catalog-search" method="GET" action="{{ route('home') }}#bo-suu-tap" role="search">
                @if($activeCategorySlug)
                    <input type="hidden" name="category" value="{{ $activeCategorySlug }}">
                @endif
                <div class="sf-catalog-search-input-wrap">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="11" cy="11" r="8"/>
                        <path d="m21 21-4.3-4.3"/>
                    </svg>
                    <label class="sr-only" for="q">Tìm tên trà</label>
                    <input
                        id="q"
                        name="q"
                        type="search"
                        placeholder="Tìm tên trà..."
                        value="{{ $searchQuery }}"
                        maxlength="100"
                    >
                </div>
                <button type="submit" class="sf-btn sf-btn-outline sf-btn-sm">Tìm</button>
            </form>
        </div>

        {{-- Active Filter Chips (matches storefront-main FilterChips) --}}
        @if($isFiltered)
            <div class="sf-filter-chips">
                @if($activeCategory)
                    <span class="sf-chip">
                        <span>Danh mục: {{ $activeCategory->name }}</span>
                        <a
                            class="sf-chip-remove"
                            href="{{ route('home', array_filter(['q' => $searchQuery])) }}#bo-suu-tap"
                            aria-label="Xóa lọc danh mục {{ $activeCategory->name }}"
                        >
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
                        </a>
                    </span>
                @endif
                @if(filled($searchQuery))
                    <span class="sf-chip">
                        <span>Từ khóa: {{ $searchQuery }}</span>
                        <a
                            class="sf-chip-remove"
                            href="{{ route('home', array_filter(['category' => $activeCategorySlug])) }}#bo-suu-tap"
                            aria-label="Xóa từ khóa tìm kiếm"
                        >
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
                        </a>
                    </span>
                @endif
                <a class="sf-btn sf-btn-link sf-btn-sm" href="{{ route('home') }}#bo-suu-tap">Xóa tất cả</a>
            </div>
        @endif

        {{-- Product Grid (matches storefront-main ProductGrid & ProductCard) --}}
        <div class="sf-product-grid">
            @forelse($products as $product)
                <article class="sf-product-card">
                    <a class="sf-product-media" href="{{ route('products.show', $product->slug) }}">
                        <img
                            src="{{ $product->image_url }}"
                            alt="{{ $product->image_path ? $product->name : 'Ảnh minh họa bộ sưu tập trà Olong' }}"
                            width="600"
                            height="600"
                            loading="{{ $loop->index < 4 ? 'eager' : 'lazy' }}"
                        >
                        @if($product->stock_quantity <= 0)
                            <span class="sf-badge-out">Hết hàng</span>
                        @endif
                    </a>

                    <div class="sf-product-body">
                        <p class="sf-product-meta">{{ $product->category->name }} · {{ $product->weight_grams }} g</p>
                        <h3 class="sf-product-name">
                            <a href="{{ route('products.show', $product->slug) }}">{{ $product->name }}</a>
                        </h3>

                        <div class="sf-product-footer">
                            <strong class="sf-product-price tabular-nums">{{ number_format($product->price, 0, ',', '.') }} ₫</strong>

                            @if($product->stock_quantity > 0)
                                <form action="{{ route('cart.store', $product) }}" method="POST">
                                    @csrf
                                    <input type="hidden" name="quantity" value="1">
                                    <button class="sf-quick-add-btn" type="submit">
                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z"/>
                                            <path d="M3 6h18"/>
                                            <path d="M16 10a4 4 0 0 1-8 0"/>
                                        </svg>
                                        <span>Thêm vào giỏ</span>
                                    </button>
                                </form>
                            @else
                                <span class="sf-out-text">Tạm hết hàng</span>
                            @endif
                        </div>
                    </div>
                </article>
            @empty
                <div class="sf-empty-state">
                    <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="11" cy="11" r="8"/>
                        <path d="m21 21-4.3-4.3"/>
                    </svg>
                    <h3>Chưa tìm thấy trà phù hợp</h3>
                    <p>Hãy thử đổi danh mục hoặc sử dụng từ khóa tìm kiếm khác.</p>
                    <a class="sf-btn sf-btn-outline sf-btn-default" href="{{ route('home') }}#bo-suu-tap">Xem tất cả sản phẩm</a>
                </div>
            @endforelse
        </div>

        @if($products->hasPages())
            <div class="sf-pagination">
                {{ $products->links('pagination::bootstrap-5') }}
            </div>
        @endif
    </section>

    @if(! $isFiltered)
        {{-- Storefront Value Props Strip --}}
        <section class="sf-features-strip" aria-label="Điểm nổi bật">
            <div class="sf-container sf-features-grid">
                <div class="sf-feature-item">
                    <div class="sf-feature-icon" aria-hidden="true">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M11 20A7 7 0 0 1 9.8 6.1C15.5 5 17 4.48 19 2c1 2 2 4.18 2 8 0 5.5-4.78 10-10 10Z"/>
                            <path d="M2 21c0-3 1.85-5.36 5.08-6C9.5 14.52 12 13 13 12"/>
                        </svg>
                    </div>
                    <div>
                        <h3>Trà Olong tuyển chọn</h3>
                        <p>Búp trà nguyên bản được sao ủ tỉ mỉ, giữ trọn hương thơm dịu và vị ngọt hậu tự nhiên.</p>
                    </div>
                </div>

                <div class="sf-feature-item">
                    <div class="sf-feature-icon" aria-hidden="true">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M11 21.73a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73z"/>
                            <path d="M12 22V12"/>
                            <polyline points="3.29 7 12 12 20.71 7"/>
                        </svg>
                    </div>
                    <div>
                        <h3>Miễn phí giao hàng</h3>
                        <p>Đóng gói cẩn thận trong hộp kín khí giúp bảo toàn hương vị trà đến tận tay bạn.</p>
                    </div>
                </div>

                <div class="sf-feature-item">
                    <div class="sf-feature-icon" aria-hidden="true">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z"/>
                            <path d="m9 12 2 2 4-4"/>
                        </svg>
                    </div>
                    <div>
                        <h3>Thanh toán khi nhận hàng</h3>
                        <p>Đặt hàng nhanh gọn không cần tạo tài khoản, an tâm kiểm tra và thanh toán COD.</p>
                    </div>
                </div>
            </div>
        </section>
    @endif
@endsection
