{{-- GIAO DIỆN ĐĂNG NHẬP RỒI: admin (nhân sự Trung tâm) và tutor (gia sư).
     Dùng: @extends('layouts.panel', ['panel' => 'admin'])   (hoặc 'tutor')
     Các section: title, heading, description (tuỳ chọn), actions (tuỳ chọn), breadcrumb (tuỳ chọn), content --}}
@extends('layouts.base')

@section('body')
@php
    $panel = $panel ?? 'admin';
    $user  = auth()->user();
$role  = $user?->role?->role_name;
    $items = collect(config("site.menu.$panel"))
        ->filter(fn ($i) => empty($i['roles']) || ! $role || in_array($role, $i['roles'], true));
@endphp

<aside class="sidebar" aria-label="Thanh điều hướng">
    <div class="flex h-16 items-center border-b px-4">
      <x-logo :href="route($panel === 'tutor' ? 'tutor.dashboard' : 'dashboard')" :subtitle="config('site.panel_names.' . $panel)" />
    </div>
    <nav class="flex-1 space-y-1 overflow-y-auto p-3" aria-label="Menu chức năng">
       @php
    // Chỉ sáng MỘT mục: mục có đường dẫn khớp dài nhất
    $current = null;
    $best = -1;
    foreach ($items as $i => $item) {
        foreach (array_merge([$item['path']], $item['active'] ?? []) as $p) {
            $p = ltrim($p, '/');
            if ((request()->is($p) || request()->is($p . '/*')) && strlen($p) > $best) {
                $best = strlen($p);
                $current = $i;
            }
        }
    }
@endphp
@foreach ($items as $i => $item)
    <a href="{{ url($item['path']) }}" class="nav-link" @if($i === $current) aria-current="page" @endif>{{ $item['label'] }}</a>
@endforeach
    </nav>
</aside>
<div id="sidebar-backdrop" class="sidebar-backdrop" hidden></div>

<div class="flex min-h-dvh flex-col lg:pl-64">
    <header class="sticky top-0 z-20 flex h-16 items-center justify-between gap-3 border-b bg-card/95 px-4 backdrop-blur sm:px-6">
        <button type="button" class="btn btn-ghost btn-icon lg:hidden" data-sidebar-toggle aria-label="Mở menu">
            <x-icon name="menu" class="size-5" />
        </button>
        <div class="flex-1"></div>
        <div class="flex items-center gap-1">
@php
    $bellRole = $user?->role?->role_name;
    $bellUrl = $panel === 'tutor'
        ? route('tutor.notifications')
        : ($bellRole === 'Nhân viên Quản lý Gia sư' ? route('admin.tutor-profiles.notifications')
            : (Route::has('admin.notifications.index') && $user ? route('admin.notifications.index') : null)); // Quản lý, NV QLKH, Giám đốc, Marketing
    $unreadCount = $user ? \App\Models\Notification::where('account_id', $user->account_id)->where('is_read', false)->count() : 0;
@endphp
<a href="{{ $bellUrl ?? '#' }}" class="btn btn-ghost btn-icon relative" aria-label="Thông báo">
    <x-icon name="bell" class="size-5" />
    @if ($unreadCount > 0)<span class="absolute top-2 right-2 size-2 rounded-full bg-danger"></span>@endif
</a>           
                {{-- chấm đỏ khi có thông báo chưa đọc: bỏ comment dòng dưới --}}
                {{-- <span class="absolute top-2 right-2 size-2 rounded-full bg-danger"></span> --}}
            </button>
            <span class="hidden px-2 text-sm font-medium sm:inline">{{ $user->name ?? 'Tài khoản' }}</span>
            @if (Route::has('logout'))
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="btn btn-ghost btn-sm"><x-icon name="logout" /> Đăng xuất</button>
                </form>
            @endif
        </div>
    </header>

    <main class="container-page flex-1 py-6">
        {{-- Trang tự có tiêu đề riêng thì đặt @section('hide-heading', '1') để không hiện 2 tiêu đề --}}
        @unless (View::hasSection('hide-heading'))
        <div class="mb-6 flex flex-col gap-3">
            @hasSection('breadcrumb')
                <nav aria-label="Đường dẫn" class="breadcrumb">@yield('breadcrumb')</nav>
            @endif
            <div class="flex flex-wrap items-end justify-between gap-4">
                <div class="min-w-0">
                    <h1 class="page-title">@yield('heading', 'Tổng quan')</h1>
                    @hasSection('description')<p class="page-desc">@yield('description')</p>@endif
                </div>
                @hasSection('actions')<div class="flex flex-wrap items-center gap-2">@yield('actions')</div>@endif
            </div>
        </div>
        @endunless

        @yield('content')
    </main>
</div>
@endsection
