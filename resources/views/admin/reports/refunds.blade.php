@extends('layouts.panel')

@section('title', 'Báo cáo hoàn tiền')

@section('content')
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h3>Báo cáo hoàn tiền</h3>
            <p class="text-muted mb-0">
                Theo dõi yêu cầu hoàn tiền và các giao dịch hoàn tiền thực tế.
            </p>
        </div>

        <a href="{{ route('admin.reports.index') }}" class="btn btn-secondary">
            Quay lại tổng quan
        </a>
    </div>

    {{-- Bộ lọc --}}
    <div class="card mb-4">
        <div class="card-body">
            <form method="GET" action="{{ route('admin.reports.refunds') }}">
                <div class="row align-items-end">
                    <div class="col-md-3 mb-3">
                        <label for="from_date">Từ ngày</label>
                        <input type="date"
                               name="from_date"
                               id="from_date"
                               class="form-control"
                               value="{{ request('from_date') }}">
                    </div>

                    <div class="col-md-3 mb-3">
                        <label for="to_date">Đến ngày</label>
                        <input type="date"
                               name="to_date"
                               id="to_date"
                               class="form-control"
                               value="{{ request('to_date') }}">
                    </div>

                    <div class="col-md-3 mb-3">
                        <label for="status">Trạng thái yêu cầu</label>
                        <select name="status" id="status" class="form-control">
                            <option value="">Tất cả trạng thái</option>
                            @foreach ($statusStatistics as $item)
                                <option value="{{ $item->status }}"
                                    {{ request('status') == $item->status ? 'selected' : '' }}>
                                    {{ $item->status }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-3 mb-3">
                        <button type="submit" class="btn btn-primary">
                            Lọc dữ liệu
                        </button>

                        <a href="{{ route('admin.reports.refunds') }}"
                           class="btn btn-outline-secondary">
                            Xóa lọc
                        </a>
                    </div>
                </div>
            </form>
        </div>
    </div>

    {{-- Thống kê --}}
    <div class="row mb-4">
        <div class="col-md-4 mb-3">
            <div class="card border-left-primary h-100">
                <div class="card-body">
                    <p class="text-muted mb-1">Tổng yêu cầu hoàn tiền</p>
                    <h3>{{ number_format($totalRequests) }}</h3>
                </div>
            </div>
        </div>

        <div class="col-md-4 mb-3">
            <div class="card border-left-info h-100">
                <div class="card-body">
                    <p class="text-muted mb-1">Tổng tiền dự kiến hoàn</p>
                    <h3>{{ number_format($expectedRefundAmount, 0, ',', '.') }} VNĐ</h3>
                </div>
            </div>
        </div>

        <div class="col-md-4 mb-3">
            <div class="card border-left-warning h-100">
                <div class="card-body">
                    <p class="text-muted mb-1">Tổng tiền được duyệt hoàn</p>
                    <h3>{{ number_format($approvedRefundAmount, 0, ',', '.') }} VNĐ</h3>
                </div>
            </div>
        </div>

        <div class="col-md-6 mb-3">
            <div class="card border-left-success h-100">
                <div class="card-body">
                    <p class="text-muted mb-1">Số giao dịch hoàn tiền thành công</p>
                    <h3>{{ number_format($successfulRefundCount) }}</h3>
                </div>
            </div>
        </div>

        <div class="col-md-6 mb-3">
            <div class="card border-left-success h-100">
                <div class="card-body">
                    <p class="text-muted mb-1">Tổng tiền đã hoàn thực tế</p>
                    <h3>{{ number_format($successfulRefundAmount, 0, ',', '.') }} VNĐ</h3>
                </div>
            </div>
        </div>
    </div>

    {{-- Thống kê theo trạng thái --}}
    <div class="card mb-4">
        <div class="card-header">
            <h5 class="mb-0">Thống kê yêu cầu theo trạng thái</h5>
        </div>

        <div class="card-body">
            @if ($statusStatistics->isNotEmpty())
                <div class="table-responsive">
                    <table class="table table-bordered table-hover">
                        <thead>
                            <tr>
                                <th>Trạng thái</th>
                                <th class="text-center">Số lượng yêu cầu</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($statusStatistics as $item)
                                <tr>
                                    <td>{{ $item->status }}</td>
                                    <td class="text-center">
                                        {{ number_format($item->total) }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <p class="text-muted mb-0">Không có dữ liệu yêu cầu hoàn tiền.</p>
            @endif
        </div>
    </div>

    {{-- Danh sách yêu cầu hoàn tiền --}}
    <div class="card mb-4">
        <div class="card-header">
            <h5 class="mb-0">Danh sách yêu cầu hoàn tiền</h5>
        </div>

        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered table-hover">
                    <thead>
                        <tr>
                            <th>Mã yêu cầu</th>
                            <th>Mã giao dịch thanh toán</th>
                            <th>Trạng thái</th>
                            <th>Tiền dự kiến hoàn</th>
                            <th>Tiền được duyệt</th>
                            <th>Ngày tạo</th>
                        </tr>
                    </thead>

                    <tbody>
                        @forelse ($refundRequests as $refund)
                            <tr>
                                <td>{{ $refund->refund_request_id }}</td>
                                <td>{{ $refund->payment_transaction_id ?? '—' }}</td>
                                <td>{{ $refund->status }}</td>
                                <td>
                                    {{ number_format($refund->expected_refund_amount ?? 0, 0, ',', '.') }} VNĐ
                                </td>
                                <td>
                                    {{ number_format($refund->actual_refund_amount ?? 0, 0, ',', '.') }} VNĐ
                                </td>
                                <td>
                                    {{ $refund->created_at
                                        ? \Carbon\Carbon::parse($refund->created_at)->format('d/m/Y H:i')
                                        : '—' }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center text-muted">
                                    Không có yêu cầu hoàn tiền nào.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{ $refundRequests->links() }}
        </div>
    </div>

    {{-- Danh sách giao dịch hoàn tiền thực tế --}}
    <div class="card">
        <div class="card-header">
            <h5 class="mb-0">Giao dịch hoàn tiền thành công</h5>
        </div>

        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered table-hover">
                    <thead>
                        <tr>
                            <th>Mã giao dịch hoàn</th>
                            <th>Mã yêu cầu hoàn</th>
                            <th>Số tiền hoàn</th>
                            <th>Trạng thái</th>
                            <th>Thời gian hoàn</th>
                        </tr>
                    </thead>

                    <tbody>
                        @forelse ($refundTransactions as $transaction)
                            <tr>
                                <td>{{ $transaction->refund_transaction_id }}</td>
                                <td>{{ $transaction->refund_request_id ?? '—' }}</td>
                                <td>
                                    {{ number_format($transaction->refund_amount, 0, ',', '.') }} VNĐ
                                </td>
                                <td>{{ $transaction->status }}</td>
                                <td>
                                    {{ $transaction->refunded_at
                                        ? \Carbon\Carbon::parse($transaction->refunded_at)->format('d/m/Y H:i')
                                        : '—' }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center text-muted">
                                    Chưa có giao dịch hoàn tiền thành công.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{ $refundTransactions->links() }}
        </div>
    </div>
</div>
@endsection