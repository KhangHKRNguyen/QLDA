@extends('layouts.panel')

@section('title', 'Báo cáo gia sư')
@section('heading', 'Báo cáo gia sư')
@section('description', 'Theo dõi số lượng và tình trạng tài khoản gia sư')

@section('content')
<div class="space-y-6">

    {{-- Bộ lọc trạng thái --}}
    <div class="bg-white rounded-xl border border-gray-200 p-5">
        <form method="GET" action="{{ route('admin.reports.tutors') }}"
              class="flex flex-wrap items-end gap-4">

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">
                    Trạng thái tài khoản
                </label>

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

            <a href="{{ route('admin.reports.tutors') }}"
               class="px-5 py-2 rounded-lg border border-gray-300 text-sm">
                Đặt lại
            </a>
        </form>
    </div>

    {{-- Thống kê tổng quan --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-5">

        <div class="bg-white rounded-xl border border-gray-200 p-5">
            <p class="text-sm text-gray-500">Tổng số gia sư</p>
            <p class="mt-3 text-2xl font-bold text-gray-900">
                {{ $totalTutors }}
            </p>
        </div>

        <div class="bg-white rounded-xl border border-gray-200 p-5">
            <p class="text-sm text-gray-500">Đang hoạt động</p>
            <p class="mt-3 text-2xl font-bold text-gray-900">
                {{ $activeTutors }}
            </p>
        </div>

        <div class="bg-white rounded-xl border border-gray-200 p-5">
            <p class="text-sm text-gray-500">Chờ xác minh</p>
            <p class="mt-3 text-2xl font-bold text-gray-900">
                {{ $pendingTutors }}
            </p>
        </div>

        <div class="bg-white rounded-xl border border-gray-200 p-5">
            <p class="text-sm text-gray-500">Đang bị khóa</p>
            <p class="mt-3 text-2xl font-bold text-gray-900">
                {{ $lockedTutors }}
            </p>
        </div>

    </div>

    {{-- Thống kê theo trạng thái --}}
    <div class="bg-white rounded-xl border border-gray-200 p-5">
        <h2 class="font-semibold text-gray-900 mb-4">
            Thống kê gia sư theo trạng thái
        </h2>

        @forelse ($statusStatistics as $item)
            <div class="flex justify-between py-3 border-b border-gray-100">
                <span class="text-gray-600">{{ $item->status }}</span>
                <span class="font-semibold text-gray-900">
                    {{ $item->total }}
                </span>
            </div>
        @empty
            <p class="text-sm text-gray-500">Chưa có dữ liệu gia sư.</p>
        @endforelse
    </div>

    {{-- Danh sách gia sư --}}
    <div class="bg-white rounded-xl border border-gray-200 overflow-hidden">
        <div class="p-5 border-b border-gray-200 flex flex-wrap justify-between items-center gap-3">
            <h2 class="font-semibold text-gray-900">
                Danh sách tài khoản gia sư
            </h2>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('admin.reports.tutors.export', request()->query()) }}"
                   class="px-5 py-2 rounded-lg bg-indigo-600 text-white text-sm font-medium">
                    Xuất Excel
                </a>
                <a href="{{ route('admin.reports.tutors.export-pdf', request()->query()) }}"
                   class="px-5 py-2 rounded-lg bg-gray-700 text-white text-sm font-medium">
                    Xuất PDF
                </a>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead class="bg-gray-50 text-gray-600">
                    <tr>
                        <th class="px-5 py-3 text-left">Mã tài khoản</th>
                        <th class="px-5 py-3 text-left">Tên đăng nhập</th>
                        <th class="px-5 py-3 text-left">Họ và tên</th>
                        <th class="px-5 py-3 text-left">Email</th>
                        <th class="px-5 py-3 text-left">Số điện thoại</th>
                        <th class="px-5 py-3 text-left">Trạng thái</th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-gray-100">
                    @forelse ($tutors as $item)
                        <tr>
                            <td class="px-5 py-3">
                                #{{ $item->account_id }}
                            </td>

                            <td class="px-5 py-3">
                                {{ $item->username }}
                            </td>

                            <td class="px-5 py-3">
                                {{ $item->person?->full_name ?? 'Chưa cập nhật' }}
                            </td>

                            <td class="px-5 py-3">
                                {{ $item->person?->email ?? 'Chưa cập nhật' }}
                            </td>

                            <td class="px-5 py-3">
                                {{ $item->person?->phone_number ?? 'Chưa cập nhật' }}
                            </td>

                            <td class="px-5 py-3">
                                {{ $item->status }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6"
                                class="px-5 py-8 text-center text-gray-500">
                                Không có gia sư phù hợp.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="p-5">
            {{ $tutors->links() }}
        </div>
    </div>

    <a href="{{ route('admin.reports.index') }}"
       class="text-sm text-indigo-600 hover:underline">
        ← Quay lại báo cáo tổng quan
    </a>

</div>
@endsection