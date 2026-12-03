@extends('layouts.panel')

@section('title', 'Báo cáo tổng quan')
@section('heading', 'Báo cáo tổng quan')
@section('description', 'Theo dõi tình hình hoạt động của trung tâm gia sư')

@section('content')
<div class="space-y-8">

    {{-- BỘ LỌC THỜI GIAN --}}
    <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-5">
        <div class="flex items-center gap-2 mb-4">
            <div class="p-2 bg-indigo-50 rounded-lg">
                <svg class="w-5 h-5 text-indigo-600" fill="none"
                     stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round"
                          stroke-width="2"
                          d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                </svg>
            </div>
            <h2 class="font-semibold text-gray-800">
                Bộ lọc thời gian
            </h2>
        </div>

        <form method="GET" action="{{ url('/admin/bao-cao') }}"
              class="flex flex-wrap items-end gap-4">

            <div>
                <label for="from_date"
                       class="block text-sm font-medium text-gray-700 mb-2">
                    Từ ngày
                </label>
                <input type="date"
                       id="from_date"
                       name="from_date"
                       value="{{ request('from_date') }}"
                       class="rounded-lg border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
            </div>

            <div>
                <label for="to_date"
                       class="block text-sm font-medium text-gray-700 mb-2">
                    Đến ngày
                </label>
                <input type="date"
                       id="to_date"
                       name="to_date"
                       value="{{ request('to_date') }}"
                       class="rounded-lg border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
            </div>

            <button type="submit"
                    class="px-5 py-2.5 rounded-lg bg-indigo-600 text-white text-sm font-medium hover:bg-indigo-700 transition">
                Lọc báo cáo
            </button>

            <a href="{{ url('/admin/bao-cao') }}"
               class="px-5 py-2.5 rounded-lg border border-gray-300 text-gray-700 text-sm font-medium hover:bg-gray-50 transition">
                Đặt lại
            </a>
        </form>
    </div>


    {{-- BÁO CÁO TỔNG QUAN --}}
    <section>

        <div class="flex items-center justify-between mb-5">
            <div>
                <h2 class="text-lg font-bold text-gray-900">
                    Báo cáo tổng quan
                </h2>
                <p class="text-sm text-gray-500 mt-1">
                    Các chỉ số hoạt động chính của trung tâm
                </p>
            </div>

            <span class="hidden sm:inline-flex items-center gap-2 px-3 py-1.5 rounded-full bg-indigo-50 text-indigo-700 text-xs font-medium">
                <span class="w-2 h-2 rounded-full bg-indigo-500"></span>
                Thống kê hệ thống
            </span>
        </div>

        @php
            $statisticCards = [
                [
                    'title' => 'Yêu cầu tìm gia sư',
                    'value' => $statistics['tutor_requests'] ?? 0,
                    'description' => 'Tổng số yêu cầu',
                    'color' => 'blue',
                    'icon' => 'M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z',
                ],
                [
                    'title' => 'Lớp học',
                    'value' => $statistics['tutor_classes'] ?? 0,
                    'description' => 'Tổng số lớp học',
                    'color' => 'green',
                    'icon' => 'M12 14l9-5-9-5-9 5 9 5zm0 0l6.16-3.422a12.083 12.083 0 01.665 6.254L12 20l-6.825-3.168a12.083 12.083 0 01.665-6.254L12 14z',
                ],
                [
                    'title' => 'Gia sư đang hoạt động',
                    'value' => $statistics['active_tutors'] ?? 0,
                    'description' => 'Tài khoản gia sư đã kích hoạt',
                    'color' => 'purple',
                    'icon' => 'M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z',
                ],
                [
                    'title' => 'Phí nhận lớp thành công',
                    'value' => number_format($statistics['successful_payments'] ?? 0, 0, ',', '.') . ' đ',
                    'description' => 'Tổng tiền thanh toán thành công',
                    'color' => 'orange',
                    'icon' => 'M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z',
                ],
                [
                    'title' => 'Tiền hoàn thành công',
                    'value' => number_format($statistics['successful_refunds'] ?? 0, 0, ',', '.') . ' đ',
                    'description' => 'Tổng tiền đã hoàn thực tế',
                    'color' => 'pink',
                    'icon' => 'M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15',
                ],
                [
                    'title' => 'Yêu cầu hoàn tiền',
                    'value' => $statistics['refund_requests'] ?? 0,
                    'description' => 'Tổng số yêu cầu hoàn tiền',
                    'color' => 'red',
                    'icon' => 'M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z',
                ],
            ];
        @endphp

        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 2xl:grid-cols-4 gap-5">

            @foreach ($statisticCards as $item)

                @php
                    $colors = [
                        'blue' => [
                            'bg' => 'bg-blue-50',
                            'text' => 'text-blue-600',
                            'border' => 'border-l-blue-500',
                        ],
                        'green' => [
                            'bg' => 'bg-green-50',
                            'text' => 'text-green-600',
                            'border' => 'border-l-green-500',
                        ],
                        'purple' => [
                            'bg' => 'bg-purple-50',
                            'text' => 'text-purple-600',
                            'border' => 'border-l-purple-500',
                        ],
                        'orange' => [
                            'bg' => 'bg-orange-50',
                            'text' => 'text-orange-600',
                            'border' => 'border-l-orange-500',
                        ],
                        'pink' => [
                            'bg' => 'bg-pink-50',
                            'text' => 'text-pink-600',
                            'border' => 'border-l-pink-500',
                        ],
                        'red' => [
                            'bg' => 'bg-red-50',
                            'text' => 'text-red-600',
                            'border' => 'border-l-red-500',
                        ],
                    ];

                    $color = $colors[$item['color']];
                @endphp

                <div class="bg-white rounded-xl border border-gray-200 border-l-4 {{ $color['border'] }} p-5 shadow-sm hover:shadow-md transition-shadow duration-200">

                    <div class="flex items-start justify-between gap-3">

                        <div class="min-w-0">
                            <p class="text-sm font-medium text-gray-500">
                                {{ $item['title'] }}
                            </p>

                            <p class="mt-3 text-2xl font-bold text-gray-900 break-words">
                                {{ $item['value'] }}
                            </p>
                        </div>

                        <div class="shrink-0 w-11 h-11 rounded-xl {{ $color['bg'] }} flex items-center justify-center">
                            <svg class="w-6 h-6 {{ $color['text'] }}"
                                 fill="none"
                                 stroke="currentColor"
                                 viewBox="0 0 24 24">
                                <path stroke-linecap="round"
                                      stroke-linejoin="round"
                                      stroke-width="1.8"
                                      d="{{ $item['icon'] }}"/>
                            </svg>
                        </div>

                    </div>

                    <p class="mt-3 text-xs text-gray-500">
                        {{ $item['description'] }}
                    </p>

                </div>

            @endforeach

        </div>
    </section>


    {{-- BÁO CÁO CHI TIẾT --}}
    <section>

        <div class="flex items-center justify-between mb-5">
            <div>
                <h2 class="text-lg font-bold text-gray-900">
                    Báo cáo chi tiết
                </h2>
                <p class="text-sm text-gray-500 mt-1">
                    Xem và phân tích dữ liệu theo từng nghiệp vụ
                </p>
            </div>

            <span class="hidden sm:inline-flex items-center px-3 py-1.5 rounded-full bg-gray-100 text-gray-600 text-xs font-medium">
                05 báo cáo
            </span>
        </div>

@php
    $reports = [
        [
            'title' => 'Báo cáo yêu cầu tìm gia sư',
            'description' => 'Theo dõi số lượng và trạng thái yêu cầu.',
            'color' => 'blue',
            'url' => route('admin.reports.tutor-requests'),
            'icon' => 'M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z',
        ],
        [
            'title' => 'Báo cáo lớp học',
            'description' => 'Thống kê lớp học theo trạng thái, môn và khối.',
            'color' => 'green',
            'url' => route('admin.reports.tutor-classes'),
            'icon' => 'M12 14l9-5-9-5-9 5 9 5zm0 0l6.16-3.422a12.083 12.083 0 01.665 6.254L12 20l-6.825-3.168a12.083 12.083 0 01.665-6.254L12 14z',
        ],
        [
            'title' => 'Báo cáo gia sư',
            'description' => 'Theo dõi số lượng và tình trạng tài khoản gia sư.',
            'color' => 'purple',
            'url' => route('admin.reports.tutors'),
            'icon' => 'M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0z',
        ],
        [
            'title' => 'Báo cáo thanh toán',
            'description' => 'Theo dõi các giao dịch thanh toán nhận lớp.',
            'color' => 'orange',
            'url' => route('admin.reports.payments'),
            'icon' => 'M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z',
        ],
        [
            'title' => 'Báo cáo hoàn tiền',
            'description' => 'Theo dõi yêu cầu và giao dịch hoàn tiền.',
            'color' => 'pink',
            'url' => route('admin.reports.refunds'),
            'icon' => 'M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15',
        ],
    ];

    $reportColors = [
        'blue' => [
            'bg' => 'bg-blue-50',
            'text' => 'text-blue-600',
            'hover' => 'group-hover:text-blue-600',
        ],
        'green' => [
            'bg' => 'bg-green-50',
            'text' => 'text-green-600',
            'hover' => 'group-hover:text-green-600',
        ],
        'purple' => [
            'bg' => 'bg-purple-50',
            'text' => 'text-purple-600',
            'hover' => 'group-hover:text-purple-600',
        ],
        'orange' => [
            'bg' => 'bg-orange-50',
            'text' => 'text-orange-600',
            'hover' => 'group-hover:text-orange-600',
        ],
        'pink' => [
            'bg' => 'bg-pink-50',
            'text' => 'text-pink-600',
            'hover' => 'group-hover:text-pink-600',
        ],
    ];
@endphp

        
             
           

        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-5">

            @foreach ($reports as $report)

                @php
                    $reportColor = $reportColors[$report['color']];
                @endphp

               <a href="{{ $report['url'] }}"
   class="group block bg-white rounded-xl border border-gray-200 p-5 shadow-sm hover:shadow-md hover:border-indigo-200 transition-all duration-200">
                    <div class="flex items-start gap-4">

                        <div class="shrink-0 w-12 h-12 rounded-xl {{ $reportColor['bg'] }} flex items-center justify-center">
                            <svg class="w-6 h-6 {{ $reportColor['text'] }}"
                                 fill="none"
                                 stroke="currentColor"
                                 viewBox="0 0 24 24">
                                <path stroke-linecap="round"
                                      stroke-linejoin="round"
                                      stroke-width="1.8"
                                      d="{{ $report['icon'] }}"/>
                            </svg>
                        </div>

                        <div class="min-w-0 flex-1">

                            <h3 class="font-semibold text-gray-900 {{ $reportColor['hover'] }} transition-colors">
                                {{ $report['title'] }}
                            </h3>

                            <p class="text-sm text-gray-500 mt-2 leading-relaxed">
                                {{ $report['description'] }}
                            </p>

                            <div class="mt-4 flex items-center gap-1 text-sm font-medium text-indigo-600">
                                <span>Chức năng báo cáo</span>
                                <svg class="w-4 h-4"
                                     fill="none"
                                     stroke="currentColor"
                                     viewBox="0 0 24 24">
                                    <path stroke-linecap="round"
                                          stroke-linejoin="round"
                                          stroke-width="2"
                                          d="M9 5l7 7-7 7"/>
                                </svg>
                            </div>

                        </div>

                    </div>

                </a>

            @endforeach

        </div>
    </section>

</div>
@endsection
