@php
    $isCheckoutLayout = View::hasSection('checkout_layout');
    $cartSession = session('cart', []);
    $cartCount = array_sum($cartSession);
    $isCartPage = request()->routeIs('cart.index');

    $navCategories = collect();
    $drawerItems = collect();
    $drawerTotal = 0;

    if (! $isCheckoutLayout) {
        $navCategories = isset($categories)
            ? $categories
            : \App\Models\ProductCategory::orderBy('id')->get();

        if (! $isCartPage && $cartCount > 0) {
            $drawerSnapshot = app(\App\Services\ShoppingCart::class)->snapshot();
            $drawerItems = $drawerSnapshot['items'];
            $drawerTotal = $drawerSnapshot['total'];
        }
    }
@endphp
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Khám phá bộ sưu tập trà Olong. Chọn trà, đặt hàng và thanh toán khi nhận hàng.">
    <title>@yield('title', 'Trà Olong | Chọn trà cho mỗi ngày')</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('assets/css/store.css') }}?v={{ filemtime(public_path('assets/css/store.css')) }}">
    <link rel="icon" href="data:,">
</head>
<body>
    <a class="skip-link" href="#content">Đến nội dung</a>

    @if($isCheckoutLayout)
        @yield('checkout_layout')
    @else
        {{-- Sticky Storefront Header (matches storefront-main SearchToggle & Header) --}}
        <header class="sf-header" id="sf-header">
            {{-- Default Header Bar --}}
            <div class="sf-header-bar">
                <div class="sf-container sf-header-inner">
                    {{-- Left: Animated Menu Toggle --}}
                    <div class="sf-header-left">
                        <button
                            type="button"
                            id="sf-menu-toggle"
                            class="sf-btn sf-btn-ghost sf-btn-icon-lg sf-menu-toggle"
                            aria-label="Mở menu điều hướng"
                            aria-expanded="false"
                            aria-controls="sf-menu-sheet"
                        >
                            <span class="sf-hamburger" aria-hidden="true">
                                <span class="sf-bar-top"></span>
                                <span class="sf-bar-mid"></span>
                                <span class="sf-bar-bot"></span>
                            </span>
                        </button>
                    </div>

                    {{-- Center: Brand Logo --}}
                    <div class="sf-header-center">
                        <a class="sf-brand" href="{{ route('home') }}" aria-label="OLONG, trang chủ">
                            <svg class="sf-brand-mark" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M11 20A7 7 0 0 1 9.8 6.1C15.5 5 17 4.48 19 2c1 2 2 4.18 2 8 0 5.5-4.78 10-10 10Z"/>
                                <path d="M2 21c0-3 1.85-5.36 5.08-6C9.5 14.52 12 13 13 12"/>
                            </svg>
                            <span>OLONG</span>
                        </a>
                    </div>

                    {{-- Right: Quick links, Search toggle, Admin/Account, Cart --}}
                    <div class="sf-header-right">
                        <nav class="sf-header-links" aria-label="Điều hướng nhanh">
                            <a class="sf-header-link {{ request()->routeIs('home') && !request('category') ? 'is-active' : '' }}" href="{{ route('home') }}#bo-suu-tap">Bộ sưu tập</a>
                            @foreach($navCategories->take(2) as $headerCat)
                                <a class="sf-header-link {{ request('category') === $headerCat->slug ? 'is-active' : '' }}" href="{{ route('home', ['category' => $headerCat->slug]) }}#bo-suu-tap">{{ $headerCat->name }}</a>
                            @endforeach
                        </nav>

                        <button
                            type="button"
                            id="sf-search-open"
                            class="sf-btn sf-btn-ghost sf-btn-icon-lg"
                            aria-label="Mở tìm kiếm"
                            aria-expanded="false"
                            aria-controls="sf-search-overlay"
                        >
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <circle cx="11" cy="11" r="8"/>
                                <path d="m21 21-4.3-4.3"/>
                            </svg>
                        </button>

                        <a
                            href="{{ route('admin') }}"
                            class="sf-btn sf-btn-ghost sf-btn-icon-lg sf-header-account"
                            aria-label="Quản trị cửa hàng"
                            title="Quản trị cửa hàng"
                        >
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/>
                                <circle cx="12" cy="7" r="4"/>
                            </svg>
                        </a>

                        <a
                            id="sf-cart-trigger"
                            href="{{ route('cart.index') }}"
                            data-cart-drawer="{{ $isCartPage ? 'false' : 'true' }}"
                            class="sf-btn sf-btn-ghost sf-btn-icon-lg sf-cart-trigger"
                            aria-label="Giỏ hàng ({{ $cartCount }} sản phẩm)"
                        >
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z"/>
                                <path d="M3 6h18"/>
                                <path d="M16 10a4 4 0 0 1-8 0"/>
                            </svg>
                            @if($cartCount > 0)
                                <span class="sf-cart-badge tabular-nums">{{ $cartCount }}</span>
                            @endif
                        </a>
                    </div>
                </div>
            </div>

            {{-- Search Bar Overlay --}}
            <div class="sf-search-overlay" id="sf-search-overlay" aria-hidden="true">
                <div class="sf-container sf-search-overlay-inner">
                    <form class="sf-search-group" method="GET" action="{{ route('home') }}#bo-suu-tap" role="search">
                        @if(request('category'))
                            <input type="hidden" name="category" value="{{ request('category') }}">
                        @endif
                        <svg class="sf-search-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="11" cy="11" r="8"/>
                            <path d="m21 21-4.3-4.3"/>
                        </svg>
                        <label class="sr-only" for="sf-header-search-input">Tìm kiếm trà Olong</label>
                        <input
                            id="sf-header-search-input"
                            name="q"
                            type="search"
                            value="{{ request('q') }}"
                            maxlength="100"
                            placeholder="Tìm kiếm trà Olong..."
                            autocomplete="off"
                        >
                        <button type="submit" class="sf-btn sf-btn-primary sf-search-submit-inline">Tìm</button>
                    </form>
                    <button
                        type="button"
                        id="sf-search-close"
                        class="sf-btn sf-btn-ghost sf-btn-icon-lg"
                        aria-label="Đóng tìm kiếm"
                    >
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M18 6 6 18"/>
                            <path d="m6 6 12 12"/>
                        </svg>
                    </button>
                </div>
            </div>
        </header>
        <div class="sf-search-backdrop" id="sf-search-backdrop" role="presentation"></div>

        {{-- Left Slide-out Menu Drawer (matches MobileMenu.tsx) --}}
        <div class="sf-sheet-backdrop" data-sheet-backdrop="menu" role="presentation"></div>
        <aside class="sf-sheet sf-sheet-left" id="sf-menu-sheet" role="dialog" aria-modal="true" aria-label="Menu điều hướng" aria-hidden="true">
            <div class="sf-sheet-header">
                <h2 class="sf-sheet-title">Menu</h2>
                <button type="button" class="sf-btn sf-btn-ghost sf-btn-icon-sm" data-sheet-close="menu" aria-label="Đóng menu">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M18 6 6 18"/>
                        <path d="m6 6 12 12"/>
                    </svg>
                </button>
            </div>
            <div class="sf-sheet-body">
                <nav class="sf-drawer-nav" aria-label="Điều hướng danh mục">
                    <a class="sf-drawer-link {{ request()->routeIs('home') && !request('category') && !request('q') ? 'is-active' : '' }}" href="{{ route('home') }}">
                        <span>Trang chủ</span>
                    </a>
                    <a class="sf-drawer-link {{ request()->routeIs('home') && !request('category') ? 'is-active' : '' }}" href="{{ route('home') }}#bo-suu-tap">
                        <span>Tất cả sản phẩm</span>
                    </a>

                    @if($navCategories->isNotEmpty())
                        <div class="sf-drawer-section-label">Danh mục trà</div>
                        @foreach($navCategories as $category)
                            <a
                                class="sf-drawer-link {{ request('category') === $category->slug ? 'is-active' : '' }}"
                                href="{{ route('home', ['category' => $category->slug]) }}#bo-suu-tap"
                            >
                                <span>{{ $category->name }}</span>
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" style="color:#9ca3af" aria-hidden="true">
                                    <path d="m9 18 6-6-6-6"/>
                                </svg>
                            </a>
                        @endforeach
                    @endif

                    <div class="sf-drawer-divider"></div>

                    <a class="sf-drawer-link {{ $isCartPage ? 'is-active' : '' }}" href="{{ route('cart.index') }}">
                        <span>Giỏ hàng</span>
                        @if($cartCount > 0)
                            <span class="sf-chip tabular-nums" style="padding:2px 8px;font-size:12px">{{ $cartCount }}</span>
                        @endif
                    </a>
                    <a class="sf-drawer-link" href="{{ route('admin') }}">
                        <span>Quản trị cửa hàng</span>
                    </a>
                </nav>
            </div>
        </aside>

        {{-- Right Slide-out Cart Drawer (matches CartDrawer.tsx) --}}
        @unless($isCartPage)
            <div class="sf-sheet-backdrop" data-sheet-backdrop="cart" role="presentation"></div>
            <aside class="sf-sheet sf-sheet-right" id="sf-cart-sheet" role="dialog" aria-modal="true" aria-label="Giỏ hàng" aria-hidden="true">
                <div class="sf-sheet-header">
                    <h2 class="sf-sheet-title">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" style="color:#4b5563" aria-hidden="true">
                            <path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z"/>
                            <path d="M3 6h18"/>
                            <path d="M16 10a4 4 0 0 1-8 0"/>
                        </svg>
                        <span>Giỏ hàng</span>
                        @if($cartCount > 0)
                            <span class="sf-sheet-count">({{ $cartCount }} sản phẩm)</span>
                        @endif
                    </h2>
                    <button type="button" class="sf-btn sf-btn-ghost sf-btn-icon-sm" data-sheet-close="cart" aria-label="Đóng giỏ hàng">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M18 6 6 18"/>
                            <path d="m6 6 12 12"/>
                        </svg>
                    </button>
                </div>

                <div class="sf-sheet-body">
                    @if($drawerItems->isEmpty())
                        <div class="sf-drawer-empty">
                            <svg width="64" height="64" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z"/>
                                <path d="M3 6h18"/>
                                <path d="M16 10a4 4 0 0 1-8 0"/>
                            </svg>
                            <p>Giỏ hàng của bạn đang trống</p>
                            <a href="{{ route('home') }}#bo-suu-tap" class="sf-btn sf-btn-link" data-sheet-close="cart">Tiếp tục mua sắm &rarr;</a>
                        </div>
                    @else
                        <ul class="sf-drawer-cart-list">
                            @foreach($drawerItems as $dItem)
                                <li class="sf-drawer-cart-item">
                                    <div class="sf-drawer-cart-thumb">
                                        @if($dItem['product'])
                                            <a href="{{ route('products.show', $dItem['product']->slug) }}">
                                                <img src="{{ $dItem['product']->image_url }}" alt="{{ $dItem['product']->name }}" width="80" height="80">
                                            </a>
                                        @endif
                                    </div>
                                    <div class="sf-drawer-cart-info">
                                        <div class="sf-drawer-cart-top">
                                            <div>
                                                @if($dItem['product'])
                                                    <a class="sf-drawer-cart-name" href="{{ route('products.show', $dItem['product']->slug) }}">{{ $dItem['product']->name }}</a>
                                                    <p class="sf-drawer-cart-meta">{{ $dItem['product']->category->name ?? '' }} · {{ $dItem['product']->weight_grams }} g</p>
                                                @else
                                                    <span class="sf-drawer-cart-name">Sản phẩm đã được xóa</span>
                                                @endif
                                            </div>
                                            <form action="{{ route('cart.destroy', $dItem['id']) }}" method="POST">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="sf-btn sf-btn-destructive sf-btn-icon-sm" style="width:28px;height:28px" aria-label="Bỏ {{ $dItem['product']?->name ?? 'sản phẩm' }} khỏi giỏ">
                                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                        <path d="M3 6h18"/>
                                                        <path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6"/>
                                                        <path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"/>
                                                    </svg>
                                                </button>
                                            </form>
                                        </div>

                                        @unless($dItem['available'])
                                            <p class="sf-cart-error">Không đủ tồn kho hoặc đã ngừng bán.</p>
                                        @endunless

                                        <div class="sf-drawer-cart-bottom">
                                            @if($dItem['product'])
                                                <form action="{{ route('cart.update', $dItem['id']) }}" method="POST">
                                                    @csrf
                                                    @method('PATCH')
                                                    <div class="sf-qty" data-qty-picker data-auto-submit="true">
                                                        <button type="button" class="sf-qty-btn" data-qty-dec aria-label="Giảm số lượng">
                                                            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path d="M5 12h14"/></svg>
                                                        </button>
                                                        <input class="sf-qty-input" name="quantity" type="number" min="1" max="99" value="{{ $dItem['quantity'] }}" required aria-label="Số lượng">
                                                        <button type="button" class="sf-qty-btn" data-qty-inc aria-label="Tăng số lượng">
                                                            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path d="M5 12h14"/><path d="M12 5v14"/></svg>
                                                        </button>
                                                    </div>
                                                </form>
                                            @endif
                                            <span class="sf-drawer-cart-price tabular-nums">{{ number_format($dItem['line_total'], 0, ',', '.') }} ₫</span>
                                        </div>
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>

                @if($drawerItems->isNotEmpty())
                    <div class="sf-sheet-footer">
                        <div class="sf-drawer-summary-rows">
                            <div class="sf-drawer-summary-row is-total">
                                <span>Tạm tính</span>
                                <span class="tabular-nums">{{ number_format($drawerTotal, 0, ',', '.') }} ₫</span>
                            </div>
                            <div class="sf-drawer-summary-row">
                                <span style="color:var(--sf-muted-fg)">Phí giao hàng</span>
                                <span style="color:var(--sf-muted-fg)">Miễn phí</span>
                            </div>
                        </div>
                        <div class="sf-drawer-actions">
                            @if($drawerItems->every(fn ($item) => $item['available']))
                                <a href="{{ route('checkout.index') }}" class="sf-btn sf-btn-primary sf-btn-lg sf-btn-full">Thanh toán</a>
                            @else
                                <p class="sf-cart-error" style="text-align:center;margin:0 0 6px">Cập nhật giỏ hàng để tiếp tục đặt hàng.</p>
                            @endif
                            <a href="{{ route('cart.index') }}" class="sf-btn sf-btn-link sf-btn-default sf-btn-full">Xem giỏ hàng</a>
                        </div>
                    </div>
                @endif
            </aside>
        @endunless

        <main id="content" class="sf-main">
            @if(session('success') || $errors->any())
                <div class="sf-container sf-notices">
                    @if(session('success'))
                        <div class="sf-alert sf-alert-success" role="status">
                            <svg class="sf-alert-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M21.801 10A10 10 0 1 1 17 3.335"/>
                                <path d="m9 11 3 3L22 4"/>
                            </svg>
                            <div class="sf-alert-body">{{ session('success') }}</div>
                            <button type="button" class="sf-alert-close" data-alert-close aria-label="Đóng thông báo">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
                            </button>
                        </div>
                    @endif
                    @if($errors->any())
                        <div class="sf-alert sf-alert-destructive" role="alert">
                            <svg class="sf-alert-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <circle cx="12" cy="12" r="10"/>
                                <line x1="12" x2="12" y1="8" y2="12"/>
                                <line x1="12" x2="12.01" y1="16" y2="16"/>
                            </svg>
                            <div class="sf-alert-body">
                                @foreach($errors->all() as $message)
                                    <p>{{ $message }}</p>
                                @endforeach
                            </div>
                            <button type="button" class="sf-alert-close" data-alert-close aria-label="Đóng cảnh báo">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
                            </button>
                        </div>
                    @endif
                </div>
            @endif

            @yield('content')
        </main>

        {{-- Dark Charcoal Footer (matches storefront-main Footer.tsx) --}}
        <footer class="sf-footer">
            <div class="sf-container sf-footer-inner">
                <div class="sf-footer-grid">
                    {{-- Brand --}}
                    <div class="sf-footer-brand-col">
                        <a class="sf-footer-brand" href="{{ route('home') }}">
                            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M11 20A7 7 0 0 1 9.8 6.1C15.5 5 17 4.48 19 2c1 2 2 4.18 2 8 0 5.5-4.78 10-10 10Z"/>
                                <path d="M2 21c0-3 1.85-5.36 5.08-6C9.5 14.52 12 13 13 12"/>
                            </svg>
                            <span>OLONG</span>
                        </a>
                        <p class="sf-footer-desc">
                            Trà Olong tuyển chọn, lưu giữ trọn vẹn hương thơm thanh tao và vị ngọt hậu cho những phút giây thảnh thơi mỗi ngày.
                        </p>
                        <a class="sf-footer-cta" href="{{ route('home') }}#bo-suu-tap">
                            Khám phá bộ sưu tập <span aria-hidden="true">&rarr;</span>
                        </a>
                    </div>

                    {{-- Shop / Categories --}}
                    <div>
                        <h3 class="sf-footer-heading">Cửa hàng</h3>
                        <ul class="sf-footer-list">
                            <li><a href="{{ route('home') }}#bo-suu-tap">Tất cả sản phẩm</a></li>
                            @foreach($navCategories as $footerCat)
                                <li>
                                    <a href="{{ route('home', ['category' => $footerCat->slug]) }}#bo-suu-tap">{{ $footerCat->name }}</a>
                                </li>
                            @endforeach
                        </ul>
                    </div>

                    {{-- Shopping & Account --}}
                    <div>
                        <h3 class="sf-footer-heading">Mua sắm</h3>
                        <ul class="sf-footer-list">
                            <li><a href="{{ route('cart.index') }}">Giỏ hàng</a></li>
                            <li><a href="{{ route('checkout.index') }}">Thanh toán</a></li>
                            <li><a href="{{ route('admin') }}">Quản trị cửa hàng</a></li>
                        </ul>
                    </div>

                    {{-- Store Policies / Guarantees --}}
                    <div>
                        <h3 class="sf-footer-heading">Cam kết</h3>
                        <ul class="sf-footer-list">
                            <li><span>Thanh toán khi nhận hàng (COD)</span></li>
                            <li><span>Miễn phí giao hàng toàn quốc</span></li>
                            <li><span>Đóng gói kín khí giữ hương</span></li>
                            <li><span>Tuyển chọn búp trà nguyên bản</span></li>
                        </ul>
                    </div>
                </div>

                <div class="sf-footer-bottom">
                    <p>&copy; {{ date('Y') }} OLONG. Trà cho mỗi ngày.</p>
                </div>
            </div>
        </footer>
    @endif

    <script src="{{ asset('assets/js/store.js') }}?v={{ filemtime(public_path('assets/js/store.js')) }}" defer></script>
</body>
</html>
