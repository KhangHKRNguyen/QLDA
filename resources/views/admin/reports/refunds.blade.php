@extends('layouts.panel')

@section('title', 'Báo cáo hoàn tiền')
@section('heading', 'Báo cáo hoàn tiền')
@section('description', 'Theo dõi yêu cầu hoàn tiền và các giao dịch hoàn tiền thực tế.')

@section('actions')
    <div class="flex flex-wrap gap-2">
        <a href="{{ route('admin.reports.refunds.export', request()->query()) }}"
           class="px-4 py-2 rounded-lg bg-indigo-600 text-white text-sm font-medium hover:bg-indigo-700">
            Xuất Excel
        </a>
        <a href="{{ route('admin.reports.refunds.export-pdf', request()->query()) }}"
           class="px-4 py-2 rounded-lg bg-gray-700 text-white text-sm font-medium hover:bg-gray-800">
            Xuất PDF
        </a>
        <a href="{{ route('admin.reports.index') }}"
           class="px-4 py-2 rounded-lg border border-gray-300 text-gray-700 text-sm font-medium hover:bg-gray-50">
            Quay lại tổng quan
        </a>
    </div>
@endsection

@section('content')
<div class="space-y-6">

    {{-- Bộ lọc --}}
    <div class="bg-white rounded-xl border border-gray-200 p-5">
        <form method="GET" action="{{ route('admin.reports.refunds') }}"
              class="flex flex-wrap items-end gap-4">
            <div>
                <label for="from_date" class="block text-sm font-medium text-gray-700 mb-1">
                    Từ ngày
                </label>
                <input type="date"
                       name="from_date"
                       id="from_date"
                       value="{{ request('from_date') }}"
                       class="rounded-lg border-gray-300 text-sm">
            </div>

            <div>
                <label for="to_date" class="block text-sm font-medium text-gray-700 mb-1">
                    Đến ngày
                </label>
                <input type="date"
                       name="to_date"
                       id="to_date"
                       value="{{ request('to_date') }}"
                       class="rounded-lg border-gray-300 text-sm">
            </div>

            <div>
                <label for="status" class="block text-sm font-medium text-gray-700 mb-1">
                    Trạng thái yêu cầu
                </label>
                <select name="status" id="status" class="rounded-lg border-gray-300 text-sm">
                    <option value="">Tất cả trạng thái</option>
                    @foreach ($statusStatistics as $item)
                        <option value="{{ $item->status }}"
                            @selected(request('status') === $item->status)>
                            {{ $item->status }}
                        </option>
                    @endforeach
                </select>
            </div>

            <button type="submit"
                    class="px-5 py-2 rounded-lg bg-indigo-600 text-white text-sm font-medium hover:bg-indigo-700">
                Lọc báo cáo
            </button>

            <a href="{{ route('admin.reports.refunds') }}"
               class="px-5 py-2 rounded-lg border border-gray-300 text-gray-700 text-sm font-medium hover:bg-gray-50">
                Đặt lại
            </a>
        </form>
    </div>

    {{-- Thống kê tổng quan --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-5">
        @foreach ([
            'Tổng yêu cầu hoàn tiền' => number_format($totalRequests),
            'Tổng tiền dự kiến hoàn' => number_format($expectedRefundAmount, 0, ',', '.') . ' VNĐ',
            'Tổng tiền được duyệt hoàn' => number_format($approvedRefundAmount, 0, ',', '.') . ' VNĐ',
            'Số giao dịch hoàn tiền thành công' => number_format($successfulRefundCount),
            'Tổng tiền đã hoàn thực tế' => number_format($successfulRefundAmount, 0, ',', '.') . ' VNĐ',
        ] as $label => $value)
            <div class="bg-white rounded-xl border border-gray-200 p-5">
                <p class="text-sm text-gray-500">{{ $label }}</p>
                <p class="mt-2 text-2xl font-bold text-gray-900">{{ $value }}</p>
            </div>
        @endforeach
    </div>

    {{-- Thống kê theo trạng thái --}}
    <div class="bg-white rounded-xl border border-gray-200 p-5">
        <h2 class="font-semibold text-gray-900 mb-4">
            Thống kê yêu cầu theo trạng thái
        </h2>

        @forelse ($statusStatistics as $item)
            <div class="flex justify-between py-3 border-b border-gray-100 last:border-b-0">
                <span class="text-gray-700">{{ $item->status }}</span>
                <span class="font-semibold text-gray-900">{{ number_format($item->total) }}</span>
            </div>
        @empty
            <p class="text-sm text-gray-600">Không có dữ liệu yêu cầu hoàn tiền.</p>
        @endforelse
    </div>

    {{-- Danh sách yêu cầu hoàn tiền --}}
    <div class="bg-white rounded-xl border border-gray-200 overflow-hidden">
        <div class="p-5 border-b border-gray-200">
            <h2 class="font-semibold text-gray-900">Danh sách yêu cầu hoàn tiền</h2>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead class="bg-gray-50 text-gray-600">
                    <tr>
                        <th class="px-5 py-3 text-left">Mã yêu cầu</th>
                        <th class="px-5 py-3 text-left">Mã giao dịch thanh toán</th>
                        <th class="px-5 py-3 text-left">Trạng thái</th>
                        <th class="px-5 py-3 text-left">Tiền dự kiến hoàn</th>
                        <th class="px-5 py-3 text-left">Tiền được duyệt</th>
                        <th class="px-5 py-3 text-left">Ngày tiếp nhận</th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-gray-100">
                    @forelse ($refundRequests as $refund)
                        <tr>
                            <td class="px-5 py-3">{{ $refund->refund_request_id }}</td>
                            <td class="px-5 py-3">{{ $refund->payment_transaction_id ?? '—' }}</td>
                            <td class="px-5 py-3">{{ $refund->status }}</td>
                            <td class="px-5 py-3">
                                {{ number_format($refund->expected_refund_amount ?? 0, 0, ',', '.') }} VNĐ
                            </td>
                            <td class="px-5 py-3">
                                {{ number_format($refund->actual_refund_amount ?? 0, 0, ',', '.') }} VNĐ
                            </td>
                            <td class="px-5 py-3">
                                {{ $refund->received_at
                                    ? \Carbon\Carbon::parse($refund->received_at)->format('d/m/Y H:i')
                                    : '—' }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-8 text-center text-gray-600">
                                Không có yêu cầu hoàn tiền nào.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="p-5">
            {{ $refundRequests->links() }}
        </div>
    </div>

    {{-- Danh sách giao dịch hoàn tiền thực tế --}}
    <div class="bg-white rounded-xl border border-gray-200 overflow-hidden">
        <div class="p-5 border-b border-gray-200">
            <h2 class="font-semibold text-gray-900">Giao dịch hoàn tiền thành công</h2>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead class="bg-gray-50 text-gray-600">
                    <tr>
                        <th class="px-5 py-3 text-left">Mã giao dịch hoàn</th>
                        <th class="px-5 py-3 text-left">Mã yêu cầu hoàn</th>
                        <th class="px-5 py-3 text-left">Số tiền hoàn</th>
                        <th class="px-5 py-3 text-left">Trạng thái</th>
                        <th class="px-5 py-3 text-left">Thời gian hoàn</th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-gray-100">
                    @forelse ($refundTransactions as $transaction)
                        <tr>
                            <td class="px-5 py-3">{{ $transaction->refund_transaction_id }}</td>
                            <td class="px-5 py-3">{{ $transaction->refund_request_id ?? '—' }}</td>
                            <td class="px-5 py-3">
                                {{ number_format($transaction->refund_amount, 0, ',', '.') }} VNĐ
                            </td>
                            <td class="px-5 py-3">{{ $transaction->status }}</td>
                            <td class="px-5 py-3">
                                {{ $transaction->refunded_at
                                    ? \Carbon\Carbon::parse($transaction->refunded_at)->format('d/m/Y H:i')
                                    : '—' }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-8 text-center text-gray-600">
                                Chưa có giao dịch hoàn tiền thành công.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="p-5">
            {{ $refundTransactions->links() }}
        </div>
    </div>
</div>
@endsection
