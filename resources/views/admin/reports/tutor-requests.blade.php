@extends('layouts.panel')

@section('title', 'Báo cáo yêu cầu tìm gia sư')
@section('heading', 'Báo cáo yêu cầu tìm gia sư')
@section('description', 'Theo dõi số lượng và tình trạng các yêu cầu tìm gia sư')

@section('content')
<div class="space-y-6">

    {{-- Bộ lọc --}}
    <div class="bg-white rounded-xl border border-gray-200 p-5">
        <form method="GET" action="{{ route('admin.reports.tutor-requests') }}"
              class="flex flex-wrap items-end gap-4">

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">
                    Từ ngày
                </label>
                <input type="date" name="from_date"
                       value="{{ request('from_date') }}"
                       class="rounded-lg border-gray-300 text-sm">
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">
                    Đến ngày
                </label>
                <input type="date" name="to_date"
                       value="{{ request('to_date') }}"
                       class="rounded-lg border-gray-300 text-sm">
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">
                    Trạng thái
                </label>
                <select name="status"
                        class="rounded-lg border-gray-300 text-sm">
                    <option value="">Tất cả trạng thái</option>
                    <option value="pending" @selected(request('status') === 'pending')>
                        Chờ xử lý
                    </option>
                    <option value="processing" @selected(request('status') === 'processing')>
                        Đang xử lý
                    </option>
                    <option value="completed" @selected(request('status') === 'completed')>
                        Hoàn thành
                    </option>
                    <option value="cancelled" @selected(request('status') === 'cancelled')>
                        Đã hủy
                    </option>
                </select>
            </div>

            <button type="submit"
                    class="px-5 py-2 rounded-lg bg-indigo-600 text-white text-sm font-medium">
                Lọc báo cáo
            </button>

            <a href="{{ route('admin.reports.tutor-requests') }}"
               class="px-5 py-2 rounded-lg border border-gray-300 text-sm">
                Đặt lại
            </a>
        </form>
    </div>

    {{-- Thống kê --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-5">
        @foreach ([
            'Tổng yêu cầu' => $statistics['total'],
            'Chờ xử lý' => $statistics['pending'],
            'Đang xử lý' => $statistics['processing'],
            'Hoàn thành' => $statistics['completed'],
            'Đã hủy' => $statistics['cancelled'],
        ] as $title => $value)
            <div class="bg-white rounded-xl border border-gray-200 p-5">
                <p class="text-sm text-gray-500">{{ $title }}</p>
                <p class="mt-3 text-2xl font-bold text-gray-900">
                    {{ $value }}
                </p>
            </div>
        @endforeach
    </div>

    {{-- Danh sách yêu cầu --}}
    <div class="bg-white rounded-xl border border-gray-200 overflow-hidden">
       <div class="p-5 border-b border-gray-200 flex flex-wrap justify-between items-center gap-3">
    <h2 class="font-semibold text-gray-900">
        Danh sách yêu cầu tìm gia sư
    </h2>

   <a href="{{ route('admin.reports.tutor-requests.export', request()->query()) }}"
   class="px-5 py-2 rounded-lg bg-indigo-600 text-white text-sm font-medium">
    Xuất Excel
</a>
</div>

        <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead class="bg-gray-50 text-gray-600">
                    <tr>
                        <th class="px-5 py-3 text-left">Mã yêu cầu</th>
                        <th class="px-5 py-3 text-left">Môn học</th>
                        <th class="px-5 py-3 text-left">Khối lớp</th>
                        <th class="px-5 py-3 text-left">Hình thức học</th>
                        <th class="px-5 py-3 text-left">Trạng thái</th>
                        <th class="px-5 py-3 text-left">Ngày tạo</th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-gray-100">
                    @forelse ($tutorRequests as $item)
                        <tr>
                            <td class="px-5 py-3">
                                #{{ $item->tutor_request_id }}
                            </td>
                            <td class="px-5 py-3">
                                {{ $item->subject }}
                            </td>
                            <td class="px-5 py-3">
                                {{ $item->grade_level }}
                            </td>
                            <td class="px-5 py-3">
                                {{ $item->learning_format }}
                            </td>
                            <td class="px-5 py-3">
                                {{ $item->status }}
                            </td>
                            <td class="px-5 py-3">
                                {{ $item->created_at?->format('d/m/Y') }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6"
                                class="px-5 py-8 text-center text-gray-500">
                                Không có yêu cầu tìm gia sư phù hợp.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="p-5">
            {{ $tutorRequests->links() }}
        </div>
    </div>

    <div>
        <a href="{{ route('admin.reports.index') }}"
           class="text-sm text-indigo-600 hover:underline">
            ← Quay lại báo cáo tổng quan
        </a>
    </div>

</div>
@endsection