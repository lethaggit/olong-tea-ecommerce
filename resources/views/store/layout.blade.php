<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Khám phá bộ sưu tập trà Olong. Chọn trà, đặt hàng và thanh toán khi nhận hàng.">
    <title>@yield('title', 'Trà Olong | Chọn trà cho mỗi ngày')</title>
    <link rel="stylesheet" href="{{ asset('assets/css/store.css') }}">
    <link rel="icon" href="data:,">
</head>
<body>
    <a class="skip-link" href="#content">Đến nội dung</a>
    <header class="site-header">
        <a class="brand" href="{{ route('home') }}" aria-label="Olong, trang chủ">OLONG<span>Trà cho mỗi ngày</span></a>
        <nav aria-label="Điều hướng chính">
            <a href="{{ route('home') }}#bo-suu-tap">Bộ sưu tập</a>
            <a class="cart-link" href="{{ route('cart.index') }}">Giỏ hàng <span>{{ array_sum(session('cart', [])) }}</span></a>
        </nav>
    </header>
    <main id="content">
        @if(session('success'))
            <div class="notice success" role="status">{{ session('success') }}</div>
        @endif
        @if($errors->any())
            <div class="notice error" role="alert">
                @foreach($errors->all() as $message)<p>{{ $message }}</p>@endforeach
            </div>
        @endif
        @yield('content')
    </main>
    <footer class="site-footer">
        <a class="brand" href="{{ route('home') }}">OLONG</a>
        <p>Trà Olong, một chút thảnh thơi mỗi ngày.</p>
        <a href="{{ route('admin') }}">Quản trị cửa hàng</a>
    </footer>
</body>
</html>
