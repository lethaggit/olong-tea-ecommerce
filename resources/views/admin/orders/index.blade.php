@extends('admin.layout')
@section('title', 'Đơn hàng trà')
@section('content')
    <h1 class="mb-4">Đơn hàng trà</h1>
    <form method="GET" class="d-flex gap-2 mb-4"><label for="status" class="align-self-center">Trạng thái</label><select class="form-select w-auto" name="status" id="status"><option value="">Tất cả</option>@foreach(\App\Models\Order::STATUSES as $value => $label)<option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>@endforeach</select><button class="btn btn-primary">Lọc</button></form>
    <div class="card"><div class="card-body table-responsive"><table class="table align-middle">
        <thead><tr><th>Mã đơn</th><th>Người nhận</th><th>Ngày đặt</th><th>Tổng tiền</th><th>Trạng thái</th><th></th></tr></thead>
        <tbody>
            @forelse($orders as $order)
                <tr><td>{{ $order->order_code }}</td><td>{{ $order->recipient_name }}<br><small>{{ $order->recipient_phone }}</small></td><td>{{ $order->ordered_at->timezone('Asia/Ho_Chi_Minh')->format('d/m/Y H:i') }}</td><td class="text-nowrap">{{ number_format($order->total, 0, ',', '.') }} ₫</td><td>{{ \App\Models\Order::STATUSES[$order->status] }}</td><td><a class="btn btn-outline-primary btn-sm text-nowrap" href="{{ route('admin.orders.show', $order) }}">Chi tiết</a></td></tr>
            @empty
                <tr><td colspan="6">Chưa có đơn hàng phù hợp.</td></tr>
            @endforelse
        </tbody>
    </table>{{ $orders->links('pagination::bootstrap-5') }}</div></div>
@endsection
