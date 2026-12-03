{{-- Layout của trang Yêu cầu khách hàng và Lớp học (NV QLKH).
     Trước đây là layout Bootstrap riêng: không có menu đầy đủ, không đăng xuất, và không nạp Tailwind
     nên các popup (class "hidden") không ẩn được. Nay dùng lại layout chung để đồng bộ với cả hệ thống.
     Các trang con giữ nguyên: @section('content') và @push('scripts') vẫn dùng được như cũ. --}}
@extends('layouts.panel', ['panel' => 'admin'])

@section('title', request()->is('admin/lop-hoc*') ? 'Quản lý lớp học' : 'Quản lý yêu cầu khách hàng')
@section('hide-heading', '1') {{-- trang con đã có tiêu đề riêng --}}

@push('styles')
    <style>
        .sla-violated { background-color: #ffe6e6 !important; border-left: 4px solid red; }
    </style>
@endpush
