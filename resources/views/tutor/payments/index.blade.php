{{-- Gia sư — "Lịch sử thanh toán": phí nhận lớp đã trả + tiền được hoàn --}}
@php use App\Services\RefundService; @endphp
@extends('layouts.panel', ['panel' => 'tutor'])
@section('title', 'Lịch sử thanh toán')
@section('heading', 'Lịch sử thanh toán')
@section('description', 'Phí nhận lớp bạn đã thanh toán và các khoản Trung tâm đã hoàn lại.')

@section('content')
<div class="space-y-6">
    <div class="grid gap-3 sm:grid-cols-3">
        @foreach ([
            ['Đã thanh toán phí nhận lớp', RefundService::money($stats['paid']), 'text-foreground'],
            ['Đã được hoàn lại', RefundService::money($stats['refunded']), 'text-success'],
            ['Giao dịch đang chờ xử lý', $stats['pending'], $stats['pending'] ? 'text-warning' : 'text-muted-foreground'],
        ] as [$label, $value, $color])
            <div class="card p-5">
                <p class="text-sm text-muted-foreground">{{ $label }}</p>
                <p class="mt-1 text-2xl font-bold {{ $color }}">{{ $value }}</p>
            </div>
        @endforeach
    </div>

    <section class="card">
        <nav class="flex flex-wrap gap-2 border-b p-4" aria-label="Lọc giao dịch">
            @foreach (['' => 'Tất cả', 'thanh-toan' => 'Thanh toán', 'hoan-tien' => 'Hoàn tiền'] as $key => $label)
                <a href="{{ route('tutor.payments.index', array_filter(['loai' => $key])) }}"
                   @class(['btn btn-sm', 'btn-primary' => $type === $key, 'btn-outline' => $type !== $key])>{{ $label }}</a>
            @endforeach
        </nav>
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr><th>Thời gian</th><th>Loại</th><th>Lớp</th><th class="text-right">Số tiền</th><th>Trạng thái</th><th>Tham chiếu</th><th></th></tr>
                </thead>
                <tbody>
                    @forelse ($rows as $r)
                        <tr>
                            <td class="whitespace-nowrap text-muted-foreground">{{ $r->at ? \Illuminate\Support\Carbon::parse($r->at)->format('d/m/Y H:i') : '—' }}</td>
                            <td class="whitespace-nowrap">
                                @if ($r->kind === 'payment')
                                    <span class="font-medium">Phí nhận lớp</span>
                                @else
                                    <span class="font-medium text-success">Hoàn phí</span>
                                @endif
                            </td>
                            <td class="whitespace-nowrap">
                                @if ($r->class)
                                    <span class="block">{{ $r->class->subject }} – {{ $r->class->grade_level }}</span>
                                    <span class="block text-xs text-muted-foreground">Lớp #{{ $r->class->class_id }}</span>
                                @else
                                    —
                                @endif
                            </td>
                            <td @class(['text-right font-semibold whitespace-nowrap', 'text-success' => $r->kind === 'refund'])>
                                {{ $r->kind === 'payment' ? '−' : '+' }}{{ RefundService::money($r->amount) }}
                            </td>
                            <td><x-status-badge :tone="$r->status[1]">{{ $r->status[0] }}</x-status-badge></td>
                            <td class="text-sm whitespace-nowrap text-muted-foreground">{{ $r->reference ?: '—' }}</td>
                            <td class="text-right">
                                @if ($r->link)
                                    <a href="{{ $r->link }}" class="btn btn-outline btn-sm whitespace-nowrap">{{ $r->linkLabel }}</a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="py-12 text-center text-muted-foreground">Chưa có giao dịch nào.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>
@endsection
