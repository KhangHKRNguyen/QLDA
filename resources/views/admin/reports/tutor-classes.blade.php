@extends('layouts.panel')

@section('title', 'Báo cáo lớp học')
@section('heading', 'Báo cáo lớp học')
@section('description', 'Thống kê tình hình lớp học theo trạng thái, môn học và khối lớp')

@section('content')
<div class="space-y-6">

    {{-- Bộ lọc --}}
    <div class="bg-white rounded-xl border border-gray-200 p-5">
        <form method="GET" action="{{ route('admin.reports.tutor-classes') }}"
              class="flex flex-wrap items-end gap-4">

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Từ ngày</label>
                <input type="date" name="from_date"
                       value="{{ request('from_date') }}"
                       class="rounded-lg border-gray-300 text-sm">
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Đến ngày</label>
                <input type="date" name="to_date"
                       value="{{ request('to_date') }}"
                       class="rounded-lg border-gray-300 text-sm">
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Trạng thái</label>
                <select name="status" class="rounded-lg border-gray-300 text-sm">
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
                    class="px-5 py-2 rounded-lg bg-indigo-600 text-white text-sm font-medium">
                Lọc báo cáo
            </button>

            <a href="{{ route('admin.reports.tutor-classes') }}"
               class="px-5 py-2 rounded-lg border border-gray-300 text-sm">
                Đặt lại
            </a>
        </form>
    </div>

    {{-- Tổng số lớp --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-5">
        <div class="bg-white rounded-xl border border-gray-200 p-5">
            <p class="text-sm text-gray-500">Tổng số lớp học</p>
            <p class="mt-3 text-2xl font-bold text-gray-900">
                {{ $totalClasses }}
            </p>
        </div>
    </div>

    {{-- Thống kê theo trạng thái --}}
    <div class="bg-white rounded-xl border border-gray-200 p-5">
        <h2 class="font-semibold text-gray-900 mb-4">
            Thống kê theo trạng thái
        </h2>

        @forelse ($statusStatistics as $item)
            <div class="flex justify-between py-3 border-b border-gray-100">
                <span class="text-gray-600">{{ $item->status }}</span>
                <span class="font-semibold text-gray-900">{{ $item->total }}</span>
            </div>
        @empty
            <p class="text-sm text-gray-500">Chưa có dữ liệu lớp học.</p>
        @endforelse
    </div>

    {{-- Thống kê theo môn học --}}
    <div class="bg-white rounded-xl border border-gray-200 p-5">
        <h2 class="font-semibold text-gray-900 mb-4">
            Thống kê theo môn học
        </h2>

        @forelse ($subjectStatistics as $item)
            <div class="flex justify-between py-3 border-b border-gray-100">
                <span class="text-gray-600">{{ $item->subject }}</span>
                <span class="font-semibold text-gray-900">{{ $item->total }}</span>
            </div>
        @empty
            <p class="text-sm text-gray-500">Chưa có dữ liệu môn học.</p>
        @endforelse
    </div>

    {{-- Thống kê theo khối lớp --}}
    <div class="bg-white rounded-xl border border-gray-200 p-5">
        <h2 class="font-semibold text-gray-900 mb-4">
            Thống kê theo khối lớp
        </h2>

        @forelse ($gradeStatistics as $item)
            <div class="flex justify-between py-3 border-b border-gray-100">
                <span class="text-gray-600">{{ $item->grade_level }}</span>
                <span class="font-semibold text-gray-900">{{ $item->total }}</span>
            </div>
        @empty
            <p class="text-sm text-gray-500">Chưa có dữ liệu khối lớp.</p>
        @endforelse
    </div>

    {{-- Danh sách lớp học --}}
    <div class="bg-white rounded-xl border border-gray-200 overflow-hidden">
        <div class="p-5 border-b border-gray-200 flex flex-wrap justify-between items-center gap-3">
            <h2 class="font-semibold text-gray-900">
                Danh sách lớp học
            </h2>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('admin.reports.tutor-classes.export', request()->query()) }}"
                   class="px-5 py-2 rounded-lg bg-indigo-600 text-white text-sm font-medium">
                    Xuất Excel
                </a>
                <a href="{{ route('admin.reports.tutor-classes.export-pdf', request()->query()) }}"
                   class="px-5 py-2 rounded-lg bg-gray-700 text-white text-sm font-medium">
                    Xuất PDF
                </a>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead class="bg-gray-50 text-gray-600">
                    <tr>
                        <th class="px-5 py-3 text-left">Mã lớp</th>
                        <th class="px-5 py-3 text-left">Môn học</th>
                        <th class="px-5 py-3 text-left">Khối lớp</th>
                        <th class="px-5 py-3 text-left">Trạng thái</th>
                        <th class="px-5 py-3 text-left">Ngày tạo</th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-gray-100">
                    @forelse ($tutorClasses as $item)
                        <tr>
                            <td class="px-5 py-3">#{{ $item->class_id }}</td>
                            <td class="px-5 py-3">{{ $item->subject }}</td>
                            <td class="px-5 py-3">{{ $item->grade_level }}</td>
                            <td class="px-5 py-3">{{ $item->status }}</td>
                            <td class="px-5 py-3">
                                {{ $item->created_at?->format('d/m/Y') }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-8 text-center text-gray-500">
                                Không có lớp học phù hợp.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="p-5">
            {{ $tutorClasses->links() }}
        </div>
    </div>

    <a href="{{ route('admin.reports.index') }}"
       class="text-sm text-indigo-600 hover:underline">
        ← Quay lại báo cáo tổng quan
    </a>

</div>
@endsection