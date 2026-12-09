@extends('layouts.panel', ['panel' => 'admin'])

@section('title', 'Quản lý lớp học')
@section('heading', 'Quản lý danh sách lớp học')
@section('description', 'Quản lý lớp đang tuyển, ẩn/hiện lớp và khóa chỉnh sửa khi đã có gia sư giữ chỗ hoặc nhận dạy.')
@section('breadcrumb')
    <a href="{{ route('dashboard') }}">Tổng quan</a> / <span class="font-medium text-foreground">Lớp học</span>
@endsection
@section('actions')
    <button type="button" class="btn btn-primary" onclick="openDirectCreateClassDialog()">
        + Tạo lớp từ yêu cầu đã xác nhận ({{ $confirmedRequests->count() }})
    </button>
@endsection

@section('content')
@php
    $cards = [
        ['label' => 'Tổng lớp học',    'value' => $stats['all'],        'status' => null,         'color' => 'text-foreground'],
        ['label' => 'Đang tuyển',      'value' => $stats['pending'],    'status' => 'pending',    'color' => 'text-info'],
        ['label' => 'Đang ẩn',         'value' => $stats['hidden'],     'status' => 'hidden',     'color' => 'text-muted-foreground'],
        ['label' => 'Đang giữ chỗ/TT', 'value' => $stats['processing'], 'status' => 'processing', 'color' => 'text-warning'],
        ['label' => 'Đang giảng dạy',  'value' => $stats['teaching'],   'status' => 'teaching',   'color' => 'text-success'],
    ];
@endphp

<div class="space-y-6">
    @if (session('success'))
        <div class="notice notice-success">{{ session('success') }}</div>
    @endif
    @if (session('error'))
        <div class="notice notice-danger">{{ session('error') }}</div>
    @endif
    @if ($errors->any())
        <div class="notice notice-danger">
            <ul class="list-disc pl-5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Thống kê nhanh --}}
    <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-5">
        @foreach ($cards as $c)
            @php $current = request('status') === $c['status'] && ! request('q'); @endphp
            <a href="{{ route('admin.tutor-classes.index', array_filter(['status' => $c['status']])) }}"
               @class(['card p-4 transition-colors hover:border-primary/40', 'border-primary ring-3 ring-primary/15' => $current])>
                <p class="text-xs font-medium text-muted-foreground">{{ $c['label'] }}</p>
                <p class="mt-1 text-2xl font-bold {{ $c['color'] }}">{{ $c['value'] }}</p>
            </a>
        @endforeach
    </div>

    <section class="card">
        {{-- Bộ lọc --}}
        <form method="GET" action="{{ route('admin.tutor-classes.index') }}"
              class="grid gap-3 border-b p-4 md:grid-cols-[1fr_13rem_auto]">
            <input type="search" name="q" value="{{ request('q') }}" class="input"
                   placeholder="Tìm theo mã lớp (VD: CLS-00001), môn học, cấp lớp, khu vực...">
            <select name="status" class="input" onchange="this.form.submit()">
                <option value="">Tất cả trạng thái</option>
                <option value="pending" @selected(request('status') === 'pending')>Đang tuyển gia sư</option>
                <option value="hidden" @selected(request('status') === 'hidden')>Đang ẩn</option>
                <option value="processing" @selected(request('status') === 'processing')>Đang giữ chỗ / Chờ TT</option>
                <option value="teaching" @selected(request('status') === 'teaching')>Đang giảng dạy</option>
                <option value="canceled" @selected(request('status') === 'canceled')>Đã hủy</option>
            </select>
            <div class="flex gap-2">
                <button type="submit" class="btn btn-primary">Tìm</button>
                @if (request()->hasAny(['q', 'status']))
                    <a href="{{ route('admin.tutor-classes.index') }}" class="btn btn-ghost">Xóa lọc</a>
                @endif
            </div>
        </form>

        {{-- Bảng danh sách lớp học --}}
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Mã lớp</th>
                        <th>YC gốc</th>
                        <th>Môn / Cấp lớp</th>
                        <th>Hình thức / Khu vực</th>
                        <th>Học phí / Phí nhận</th>
                        <th>Trạng thái</th>
                        <th class="text-right">Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($tutorClasses as $cls)
                        @php
                            $canModify = $cls->canEditOrDelete();
                            $code = 'CLS-' . str_pad($cls->class_id, 5, '0', STR_PAD_LEFT);
                        @endphp
                        <tr>
                            <td class="font-medium whitespace-nowrap">{{ $code }}</td>
                            <td class="whitespace-nowrap text-muted-foreground">#{{ $cls->tutor_request_id }}</td>
                            <td>
                                <span class="block font-medium">{{ $cls->subject }} - {{ $cls->grade_level }}</span>
                                <span class="block text-xs text-muted-foreground">{{ $cls->sessions_per_week }} buổi/tuần • {{ $cls->schedule ?: 'Chưa rõ lịch' }}</span>
                            </td>
                            <td>
                                <span class="block">{{ $cls->learning_format }}</span>
                                <span class="block text-xs text-muted-foreground">{{ $cls->location ?: '—' }}</span>
                            </td>
                            <td class="whitespace-nowrap">
                                <span class="block">{{ number_format((float) $cls->fee_per_session) }} đ/buổi</span>
                                <span class="block text-xs text-muted-foreground">Phí nhận: {{ number_format((float) $cls->enrollment_fee) }} đ</span>
                            </td>
                            <td>
                                @if ($cls->status === 'pending')
                                    <x-status-badge tone="info">Đang tuyển</x-status-badge>
                                @elseif ($cls->status === 'hidden')
                                    <x-status-badge tone="neutral">Đang ẩn</x-status-badge>
                                @elseif ($cls->status === 'processing')
                                    <x-status-badge tone="warning">Đang giữ chỗ</x-status-badge>
                                @elseif ($cls->status === 'teaching')
                                    <x-status-badge tone="success">Đang dạy</x-status-badge>
                                @elseif ($cls->status === 'canceled')
                                    <x-status-badge tone="danger">Đã hủy</x-status-badge>
                                @else
                                    <x-status-badge tone="neutral">{{ $cls->status }}</x-status-badge>
                                @endif
                            </td>
                            <td>
                                <div class="flex flex-wrap justify-end gap-1.5">
                                    @if ($canModify)
                                        <button type="button" class="btn btn-outline btn-sm"
                                                data-action="{{ route('admin.tutor-classes.update', $cls->class_id) }}"
                                                data-subject="{{ $cls->subject }}"
                                                data-grade="{{ $cls->grade_level }}"
                                                data-format="{{ $cls->learning_format }}"
                                                data-sessions="{{ $cls->sessions_per_week }}"
                                                data-fee="{{ (int) $cls->fee_per_session }}"
                                                data-enrollment="{{ (int) $cls->enrollment_fee }}"
                                                data-location="{{ $cls->location }}"
                                                data-schedule="{{ $cls->schedule }}"
                                                onclick="openEditClassDialog(this)">
                                            Sửa
                                        </button>

                                        <form method="POST" action="{{ route('admin.tutor-classes.toggle-visibility', $cls->class_id) }}">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="btn btn-ghost btn-sm">
                                                {{ $cls->status === 'hidden' ? 'Hiện lớp' : 'Ẩn lớp' }}
                                            </button>
                                        </form>

                                        <form method="POST" action="{{ route('admin.tutor-classes.destroy', $cls->class_id) }}"
                                              onsubmit="return confirm('Xác nhận hủy lớp {{ $code }}?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-danger btn-sm">Xóa</button>
                                        </form>
                                    @else
                                        <span class="text-xs text-muted-foreground">Đã khóa chỉnh sửa</span>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-12 text-center text-muted-foreground">
                                Chưa có lớp học nào.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Phân trang --}}
        <div class="flex flex-wrap items-center justify-between gap-3 border-t px-4 py-3 text-sm text-muted-foreground">
            <span>
                @if ($tutorClasses->total())
                    Hiển thị <strong class="text-foreground">{{ $tutorClasses->firstItem() }}–{{ $tutorClasses->lastItem() }}</strong>
                    / {{ $tutorClasses->total() }} lớp học
                @else
                    0 lớp học
                @endif
            </span>
            @if ($tutorClasses->hasPages())
                <div class="flex gap-2">
                    <a href="{{ $tutorClasses->previousPageUrl() ?? '#' }}" @class(['btn btn-outline btn-sm', 'pointer-events-none opacity-50' => $tutorClasses->onFirstPage()])>‹ Trước</a>
                    <span class="self-center">Trang {{ $tutorClasses->currentPage() }} / {{ $tutorClasses->lastPage() }}</span>
                    <a href="{{ $tutorClasses->nextPageUrl() ?? '#' }}" @class(['btn btn-outline btn-sm', 'pointer-events-none opacity-50' => ! $tutorClasses->hasMorePages()])>Sau ›</a>
                </div>
            @endif
        </div>
    </section>
</div>

{{-- Dialog 1: Tạo lớp từ yêu cầu đã xác nhận --}}
<dialog id="modal-direct-create-class" class="modal">
    @if ($confirmedRequests->isNotEmpty())
        <form id="form-direct-create-class" method="POST"
              action="{{ route('admin.tutor-classes.store-from-request', $confirmedRequests->first()->tutor_request_id) }}">
            @csrf
            <div class="modal-header">
                <h2 class="modal-title">Tạo lớp từ yêu cầu đã xác nhận</h2>
                <p class="modal-desc">Chọn yêu cầu đã xác nhận chưa có lớp để thiết lập học phí và đăng tuyển gia sư.</p>
            </div>
            <div class="modal-body space-y-4">
                <div class="field">
                    <label class="field-label">Chọn yêu cầu đã xác nhận <span class="req">*</span></label>
                    <select id="select-confirmed-request" class="input" required onchange="syncSelectedRequest(this)">
                        @foreach ($confirmedRequests as $req)
                            <option value="{{ $req->tutor_request_id }}"
                                    data-action="{{ route('admin.tutor-classes.store-from-request', $req->tutor_request_id) }}"
                                    data-fee="{{ (int) ($req->desired_tuition_fee ?? 180000) }}">
                                #{{ $req->tutor_request_id }} – {{ $req->subject }} ({{ $req->grade_level }}) – {{ $req->customer?->full_name ?? 'Khách hàng #' . $req->person_id }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="field">
                    <label class="field-label">Học phí / buổi (VNĐ) <span class="req">*</span></label>
                    <input type="number" name="fee_per_session" id="direct-class-fee" class="input"
                           value="{{ (int) ($confirmedRequests->first()->desired_tuition_fee ?? 180000) }}"
                           min="0" step="10000" required>
                </div>
                <div class="field">
                    <label class="field-label">Phí nhận lớp gia sư đóng (VNĐ) <span class="req">*</span></label>
                    <input type="number" name="enrollment_fee" class="input" value="800000" min="0" step="50000" required>
                </div>
                <div class="field">
                    <label class="field-label">Địa điểm học</label>
                    <input type="text" name="location" class="input" placeholder="Quận Cầu Giấy, Hà Nội hoặc Trực tuyến">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="closeDialog('modal-direct-create-class')">Đóng</button>
                <button type="submit" class="btn btn-primary">Tạo lớp & Đăng tuyển</button>
            </div>
        </form>
    @else
        <div class="modal-header">
            <h2 class="modal-title">Chưa có yêu cầu sẵn sàng tạo lớp</h2>
            <p class="modal-desc">Tất cả yêu cầu <strong>Đã xác nhận</strong> hiện tại đều đã được tạo lớp học.</p>
        </div>
        <div class="modal-body">
            <p class="text-sm text-muted-foreground">
                Bạn hãy sang mục <strong>Yêu cầu khách hàng</strong>, bấm nút <strong>Xác nhận</strong> ở một yêu cầu đang <em>Chờ xử lý</em>, sau đó có thể tạo lớp ngay tại dòng đó hoặc quay lại đây.
            </p>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-outline" onclick="closeDialog('modal-direct-create-class')">Đóng</button>
            <a href="{{ route('admin.tutor-requests.index', ['status' => 'pending']) }}" class="btn btn-primary">
                Đi tới yêu cầu chờ xử lý
            </a>
        </div>
    @endif
</dialog>

{{-- Dialog 2: Sửa thông tin lớp học --}}
<dialog id="modal-edit-class" class="modal">
    <form id="form-edit-class" method="POST">
        @csrf
        @method('PUT')
        <div class="modal-header">
            <h2 class="modal-title">Chỉnh sửa thông tin lớp học</h2>
            <p class="modal-desc">Chỉ áp dụng cho lớp chưa có gia sư giữ chỗ hoặc nhận dạy.</p>
        </div>
        <div class="modal-body space-y-4">
            <div class="grid gap-4 md:grid-cols-2">
                <div class="field">
                    <label class="field-label">Môn học <span class="req">*</span></label>
                    <input type="text" name="subject" id="edit-cls-subject" class="input" required>
                </div>
                <div class="field">
                    <label class="field-label">Cấp lớp <span class="req">*</span></label>
                    <input type="text" name="grade_level" id="edit-cls-grade" class="input" required>
                </div>
            </div>
            <div class="grid gap-4 md:grid-cols-2">
                <div class="field">
                    <label class="field-label">Hình thức học <span class="req">*</span></label>
                    <select name="learning_format" id="edit-cls-format" class="input" required>
                        <option value="Trực tiếp">Trực tiếp</option>
                        <option value="Online">Online</option>
                        <option value="Kết hợp">Kết hợp</option>
                    </select>
                </div>
                <div class="field">
                    <label class="field-label">Số buổi / tuần <span class="req">*</span></label>
                    <input type="number" name="sessions_per_week" id="edit-cls-sessions" class="input" min="1" max="14" required>
                </div>
            </div>
            <div class="grid gap-4 md:grid-cols-2">
                <div class="field">
                    <label class="field-label">Học phí / buổi (VNĐ) <span class="req">*</span></label>
                    <input type="number" name="fee_per_session" id="edit-cls-fee" class="input" min="0" step="10000" required>
                </div>
                <div class="field">
                    <label class="field-label">Phí nhận lớp (VNĐ) <span class="req">*</span></label>
                    <input type="number" name="enrollment_fee" id="edit-cls-enrollment" class="input" min="0" step="50000" required>
                </div>
            </div>
            <div class="field">
                <label class="field-label">Địa điểm học</label>
                <input type="text" name="location" id="edit-cls-location" class="input">
            </div>
            <div class="field">
                <label class="field-label">Lịch học</label>
                <input type="text" name="schedule" id="edit-cls-schedule" class="input">
            </div>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-outline" onclick="closeDialog('modal-edit-class')">Đóng</button>
            <button type="submit" class="btn btn-primary">Lưu thay đổi</button>
        </div>
    </form>
</dialog>

<script>
    function openDialog(id) {
        const dlg = document.getElementById(id);
        if (dlg && typeof dlg.showModal === 'function') {
            dlg.showModal();
        }
    }

    function closeDialog(id) {
        const dlg = document.getElementById(id);
        if (dlg && typeof dlg.close === 'function') {
            dlg.close();
        }
    }

    function openDirectCreateClassDialog() {
        const sel = document.getElementById('select-confirmed-request');
        if (sel) {
            syncSelectedRequest(sel);
        }
        openDialog('modal-direct-create-class');
    }

    function syncSelectedRequest(selectEl) {
        const opt = selectEl.options[selectEl.selectedIndex];
        if (!opt) return;
        document.getElementById('form-direct-create-class').action = opt.dataset.action;
        document.getElementById('direct-class-fee').value = opt.dataset.fee || 180000;
    }

    function openEditClassDialog(btn) {
        document.getElementById('form-edit-class').action = btn.dataset.action;
        document.getElementById('edit-cls-subject').value = btn.dataset.subject || '';
        document.getElementById('edit-cls-grade').value = btn.dataset.grade || '';
        document.getElementById('edit-cls-format').value = btn.dataset.format || 'Trực tiếp';
        document.getElementById('edit-cls-sessions').value = btn.dataset.sessions || 2;
        document.getElementById('edit-cls-fee').value = btn.dataset.fee || 0;
        document.getElementById('edit-cls-enrollment').value = btn.dataset.enrollment || 0;
        document.getElementById('edit-cls-location').value = btn.dataset.location || '';
        document.getElementById('edit-cls-schedule').value = btn.dataset.schedule || '';
        openDialog('modal-edit-class');
    }
</script>
@endsection