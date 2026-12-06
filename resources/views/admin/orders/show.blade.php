@extends('admin.layout')
@section('title', 'Chi tiết đơn '.$order->order_code)
@section('content')
    <a href="{{ route('admin.orders.index') }}">← Đơn hàng trà</a>
    <h1 class="my-4">Đơn {{ $order->order_code }}</h1>
    <div class="row">
        <div class="col-lg-8"><div class="card"><div class="card-body">
            <h2 class="h4">Thông tin giao hàng</h2><p>{{ $order->recipient_name }} · {{ $order->recipient_phone }}<br>{{ $order->shipping_address }}</p>
            <p>Đặt lúc {{ $order->ordered_at->timezone('Asia/Ho_Chi_Minh')->format('d/m/Y H:i') }}</p>
            <div class="table-responsive"><table class="table"><thead><tr><th>Sản phẩm</th><th>Số lượng</th><th>Đơn giá</th><th>Thành tiền</th></tr></thead><tbody>
                @foreach($order->items as $item)<tr><td>{{ $item->product_name }}</td><td>{{ $item->quantity }}</td><td class="text-nowrap">{{ number_format($item->unit_price, 0, ',', '.') }} ₫</td><td class="text-nowrap">{{ number_format($item->unit_price * $item->quantity, 0, ',', '.') }} ₫</td></tr>@endforeach
            </tbody></table></div>
            <p class="text-end fs-5"><strong>Tổng cộng {{ number_format($order->total, 0, ',', '.') }} ₫</strong></p><p>Thanh toán khi nhận hàng (COD) · Giao hàng miễn phí trong bản demo.</p>
        </div></div></div>
        <div class="col-lg-4"><div class="card"><div class="card-body">
            <h2 class="h4">Xử lý đơn hàng</h2><p>Trạng thái hiện tại <strong>{{ \App\Models\Order::STATUSES[$order->status] }}</strong></p>
            @if(\App\Models\Order::TRANSITIONS[$order->status])
                <form method="POST" action="{{ route('admin.orders.update', $order) }}">@csrf @method('PUT')
                    <label for="status" class="form-label">Chuyển trạng thái</label>
                    <select id="status" name="status" class="form-select mb-3">@foreach(\App\Models\Order::TRANSITIONS[$order->status] as $status)<option value="{{ $status }}">{{ \App\Models\Order::STATUSES[$status] }}</option>@endforeach</select>
                    <button class="btn btn-primary">Cập nhật</button>
                </form>
                <p class="text-muted mt-3 small">Hủy đơn sẽ hoàn lại số lượng sản phẩm vào tồn kho.</p>
            @else
                <p>Đơn hàng đã kết thúc.</p>
            @endif
        </div></div></div>
    </div>
@endsection
