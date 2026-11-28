
@extends('layouts.panel')

@section('title', 'Báo cáo tổng quan')
@section('heading', 'Báo cáo tổng quan')
@section('description', 'Theo dõi tình hình hoạt động của trung tâm gia sư')

@section('content')
<div class="space-y-6">

    {{-- Bộ lọc thời gian --}}
    <div class="bg-white rounded-xl border border-gray-200 p-5">
        <form method="GET" action="{{ url('/admin/bao-cao') }}"
              class="flex flex-wrap items-end gap-4">
            <div>
                <label for="from_date" class="block text-sm font-medium text-gray-700 mb-1">
                    Từ ngày
                </label>
                <input type="date" id="from_date" name="from_date"
                       value="{{ request('from_date') }}"
                       class="rounded-lg border-gray-300 text-sm">
            </div>

            <div>
                <label for="to_date" class="block text-sm font-medium text-gray-700 mb-1">
                    Đến ngày
                </label>
                <input type="date" id="to_date" name="to_date"
                       value="{{ request('to_date') }}"
                       class="rounded-lg border-gray-300 text-sm">
            </div>

            <button type="submit"
                    class="px-5 py-2 rounded-lg bg-indigo-600 text-white text-sm font-medium hover:bg-indigo-700">
                Lọc báo cáo
            </button>

            <a href="{{ url('/admin/bao-cao') }}"
               class="px-5 py-2 rounded-lg border border-gray-300 text-gray-700 text-sm hover:bg-gray-50">
                Đặt lại
            </a>
        </form>
    </div>

    {{-- Các chỉ số tổng quan --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-5">

        @php
            $statisticCards = [
                [
                    'title' => 'Yêu cầu tìm gia sư',
                    'value' => $statistics['tutor_requests'] ?? 0,
                    'description' => 'Tổng số yêu cầu',
                ],
                [
                    'title' => 'Lớp học',
                    'value' => $statistics['tutor_classes'] ?? 0,
                    'description' => 'Tổng số lớp học',
                ],
                [
                    'title' => 'Gia sư đang hoạt động',
                    'value' => $statistics['active_tutors'] ?? 0,
                    'description' => 'Tài khoản gia sư đã kích hoạt',
                ],
                [
                    'title' => 'Phí nhận lớp thành công',
                    'value' => number_format($statistics['successful_payments'] ?? 0, 0, ',', '.') . ' đ',
                    'description' => 'Tổng tiền thanh toán thành công',
                ],
                [
                    'title' => 'Tiền hoàn thành công',
                    'value' => number_format($statistics['successful_refunds'] ?? 0, 0, ',', '.') . ' đ',
                    'description' => 'Tổng tiền đã hoàn thực tế',
                ],
                [
                    'title' => 'Yêu cầu hoàn tiền',
                    'value' => $statistics['refund_requests'] ?? 0,
                    'description' => 'Tổng số yêu cầu hoàn tiền',
                ],
            ];
        @endphp

       @foreach ($statisticCards as $item)
            <div class="bg-white rounded-xl border border-gray-200 p-5">
                <p class="text-sm font-medium text-gray-500">
                    {{ $item['title'] }}
                </p>

                <p class="mt-3 text-2xl font-bold text-gray-900">
                    {{ $item['value'] }}
                </p>

                <p class="mt-2 text-xs text-gray-500">
                    {{ $item['description'] }}
                </p>
            </div>
        @endforeach

    </div>

    {{-- Truy cập các báo cáo chi tiết --}}
    <div>
        <h2 class="text-lg font-semibold text-gray-900 mb-4">
            Báo cáo chi tiết
        </h2>

        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">

            @php
                $reports = [
                    [
                        'title' => 'Báo cáo yêu cầu tìm gia sư',
                        'description' => 'Theo dõi số lượng và trạng thái yêu cầu.',
                        'url' => '#',
                    ],
                    [
                        'title' => 'Báo cáo lớp học',
                        'description' => 'Thống kê lớp học theo trạng thái, môn và khối.',
                        'url' => '#',
                    ],
                    [
                        'title' => 'Báo cáo gia sư',
                        'description' => 'Theo dõi số lượng và tình trạng tài khoản gia sư.',
                        'url' => '#',
                    ],
                    [
                        'title' => 'Báo cáo thanh toán',
                        'description' => 'Theo dõi các giao dịch thanh toán nhận lớp.',
                        'url' => '#',
                    ],
                    [
                        'title' => 'Báo cáo hoàn tiền',
                        'description' => 'Theo dõi yêu cầu và giao dịch hoàn tiền.',
                        'url' => '#',
                    ],
                ];
            @endphp

            @foreach ($reports as $report)
                <div class="bg-white rounded-xl border border-gray-200 p-5">
                    <h3 class="font-semibold text-gray-900">
                        {{ $report['title'] }}
                    </h3>

                    <p class="text-sm text-gray-500 mt-2">
                        {{ $report['description'] }}
                    </p>
                </div>
            @endforeach

        </div>
    </div>

</div>
@endsection
