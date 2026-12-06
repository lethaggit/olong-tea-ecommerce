@extends('store.layout')
@section('content')
    <section class="hero">
        <div class="hero-copy">
            <h1>Một chén trà,<br>một khoảng an yên.</h1>
            <p>Khám phá bộ sưu tập trà Olong và chọn hương vị bạn yêu thích.</p>
            <a class="button" href="#bo-suu-tap">Chọn trà <span aria-hidden="true">↗</span></a>
        </div>
        <img src="{{ asset('assets/img/tea/collection.png') }}" alt="Bộ trà Olong minh họa với chén trà và lá trà" width="1536" height="1024" fetchpriority="high">
    </section>
    <section class="collection" id="bo-suu-tap">
        <h2>Bộ sưu tập trà</h2>
        <div class="catalog-tools">
            <nav class="category-nav" aria-label="Danh mục trà">
                <a class="{{ !request('category') ? 'selected' : '' }}" href="{{ route('home', array_filter(['q' => request('q')])) }}#bo-suu-tap">Tất cả</a>
                @foreach($categories as $category)
                    <a class="{{ request('category') === $category->slug ? 'selected' : '' }}" href="{{ route('home', array_filter(['category' => $category->slug, 'q' => request('q')])) }}#bo-suu-tap">{{ $category->name }}</a>
                @endforeach
            </nav>
            <form class="search-form" method="GET" action="{{ route('home') }}#bo-suu-tap" role="search">
                @if(request('category'))<input type="hidden" name="category" value="{{ request('category') }}">@endif
                <label class="sr-only" for="q">Tìm tên trà</label>
                <input id="q" name="q" type="search" placeholder="Tìm tên trà…" value="{{ request('q') }}" maxlength="100">
                <button type="submit" class="button secondary">Tìm</button>
            </form>
        </div>
        <div class="product-grid">
            @forelse($products as $product)
                <article class="product-tile">
                    <a class="product-photo" href="{{ route('products.show', $product->slug) }}">
                        <img src="{{ $product->image_url }}" alt="{{ $product->image_path ? $product->name : 'Ảnh minh họa bộ sưu tập trà Olong' }}" width="600" height="480" loading="lazy">
                    </a>
                    <p class="category">{{ $product->category->name }} · {{ $product->weight_grams }} g</p>
                    <h3><a href="{{ route('products.show', $product->slug) }}">{{ $product->name }}</a></h3>
                    <div class="product-bottom">
                        <strong>{{ number_format($product->price, 0, ',', '.') }} ₫</strong>
                        @if($product->stock_quantity > 0)
                            <form action="{{ route('cart.store', $product) }}" method="POST">
                                @csrf
                                <input type="hidden" name="quantity" value="1">
                                <button class="button small secondary" type="submit">Thêm vào giỏ</button>
                            </form>
                        @else
                            <span class="muted">Hết hàng</span>
                        @endif
                    </div>
                </article>
            @empty
                <div class="empty-state"><h3>Chưa tìm thấy trà phù hợp</h3><a href="{{ route('home') }}#bo-suu-tap">Xem tất cả sản phẩm</a></div>
            @endforelse
        </div>
        {{ $products->links('pagination::bootstrap-5') }}
    </section>
@endsection
