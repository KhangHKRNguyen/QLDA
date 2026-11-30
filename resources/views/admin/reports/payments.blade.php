@extends('layouts.panel')

@section('title', 'Báo cáo thanh toán')

@section('content')
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h3>Báo cáo thanh toán</h3>
            <p class="text-muted mb-0">Thống kê tình hình giao dịch thanh toán phí nhận lớp.</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('admin.reports.payments.export', request()->query()) }}"
               class="btn btn-success">
                Xuất Excel
            </a>
            <a href="{{ route('admin.reports.payments.export-pdf', request()->query()) }}"
               class="btn btn-danger">
                Xuất PDF
            </a>
            <a href="{{ route('admin.reports.index') }}" class="btn btn-secondary">
                Quay lại tổng quan
            </a>
        </div>
    </div>

    {{-- Bộ lọc --}}
    <div class="card mb-4">
        <div class="card-body">
            <form method="GET" action="{{ route('admin.reports.payments') }}">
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
                        <label for="status">Trạng thái</label>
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
                        <a href="{{ route('admin.reports.payments') }}"
                           class="btn btn-outline-secondary">
                            Xóa lọc
                        </a>
                    </div>
                </div>
            </form>
        </div>
    </div>

    {{-- Thống kê tổng quan --}}
    <div class="row mb-4">
        <div class="col-md-4 mb-3">
            <div class="card border-left-primary h-100">
                <div class="card-body">
                    <p class="text-muted mb-1">Tổng số giao dịch</p>
                    <h3>{{ number_format($totalTransactions) }}</h3>
                </div>
            </div>
        </div>

        <div class="col-md-4 mb-3">
            <div class="card border-left-success h-100">
                <div class="card-body">
                    <p class="text-muted mb-1">Giao dịch thành công</p>
                    <h3>{{ number_format($successfulCount) }}</h3>
                </div>
            </div>
        </div>

        <div class="col-md-4 mb-3">
            <div class="card border-left-info h-100">
                <div class="card-body">
                    <p class="text-muted mb-1">Tổng phí nhận lớp đã thanh toán</p>
                    <h3>{{ number_format($successfulAmount, 0, ',', '.') }} VNĐ</h3>
                </div>
            </div>
        </div>
    </div>

    {{-- Thống kê theo trạng thái --}}
    <div class="card mb-4">
        <div class="card-header">
            <h5 class="mb-0">Thống kê theo trạng thái giao dịch</h5>
        </div>
        <div class="card-body">
            @if ($statusStatistics->isNotEmpty())
                <div class="table-responsive">
                    <table class="table table-bordered table-hover">
                        <thead>
                            <tr>
                                <th>Trạng thái</th>
                                <th class="text-center">Số lượng giao dịch</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($statusStatistics as $item)
                                <tr>
                                    <td>{{ $item->status }}</td>
                                    <td class="text-center">{{ number_format($item->total) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <p class="text-muted mb-0">Không có dữ liệu giao dịch.</p>
            @endif
        </div>
    </div>

    {{-- Danh sách giao dịch --}}
    <div class="card">
        <div class="card-header">
            <h5 class="mb-0">Danh sách giao dịch thanh toán</h5>
        </div>

        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered table-hover">
                    <thead>
                        <tr>
                            <th>Mã giao dịch</th>
                            <th>Tài khoản</th>
                            <th>Gia sư</th>
                            <th>Mã lớp</th>
                            <th>Số tiền</th>
                            <th>Trạng thái</th>
                            <th>Thời gian giao dịch</th>
                            <th>Thời gian thanh toán</th>
                        </tr>
                    </thead>

                    <tbody>
                        @forelse ($payments as $payment)
                            <tr>
                                <td>{{ $payment->payment_transaction_id }}</td>
                                <td>{{ $payment->account->username ?? '—' }}</td>
                                <td>{{ $payment->account->person->full_name ?? '—' }}</td>
                                <td>{{ $payment->tutor_class_id ?? '—' }}</td>
                                <td>{{ number_format($payment->amount, 0, ',', '.') }} VNĐ</td>
                                <td>{{ $payment->status }}</td>
                                <td>
                                    {{ $payment->transaction_at
                                        ? \Carbon\Carbon::parse($payment->transaction_at)->format('d/m/Y H:i')
                                        : '—' }}
                                </td>
                                <td>
                                    {{ $payment->paid_at
                                        ? \Carbon\Carbon::parse($payment->paid_at)->format('d/m/Y H:i')
                                        : '—' }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="text-center text-muted">
                                    Không có giao dịch thanh toán nào.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mt-3">
                {{ $payments->links() }}
            </div>
        </div>
    </div>
</div>
@endsection