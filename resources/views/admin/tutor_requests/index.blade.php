@extends('layouts.panel', ['panel' => 'admin'])

@section('title', 'Quản lý yêu cầu tìm gia sư')
@section('heading', 'Quản lý yêu cầu tìm gia sư')
@section('description', 'Tiếp nhận, xác nhận thông tin phụ huynh và khởi tạo lớp học mới.')
@section('breadcrumb')
    <a href="{{ route('dashboard') }}">Tổng quan</a> / <span class="font-medium text-foreground">Yêu cầu tìm gia sư</span>
@endsection
@section('actions')
    <button type="button" class="btn btn-primary" onclick="openDialog('modal-create-request')">
        + Tiếp nhận yêu cầu mới
    </button>
@endsection

@section('content')
@php
    $cards = [
        ['label' => 'Tổng yêu cầu', 'value' => $stats['all'],       'status' => null,        'color' => 'text-foreground'],
        ['label' => 'Chờ xử lý',    'value' => $stats['pending'],   'status' => 'pending',   'color' => 'text-warning'],
        ['label' => 'Đã xác nhận',  'value' => $stats['confirmed'], 'status' => 'confirmed', 'color' => 'text-info'],
        ['label' => 'Đã hủy',       'value' => $stats['canceled'],  'status' => 'canceled',  'color' => 'text-danger'],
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

    {{-- Thống kê nhanh (4 thẻ) --}}
    <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
        @foreach ($cards as $c)
            @php $current = request('status') === $c['status'] && ! request('q'); @endphp
            <a href="{{ route('admin.tutor-requests.index', array_filter(['status' => $c['status']])) }}"
               @class(['card p-4 transition-colors hover:border-primary/40', 'border-primary ring-3 ring-primary/15' => $current])>
                <p class="text-xs font-medium text-muted-foreground">{{ $c['label'] }}</p>
                <p class="mt-1 text-2xl font-bold {{ $c['color'] }}">{{ $c['value'] }}</p>
            </a>
        @endforeach
    </div>

    <section class="card">
        {{-- Bộ lọc --}}
        <form method="GET" action="{{ route('admin.tutor-requests.index') }}"
              class="grid gap-3 border-b p-4 md:grid-cols-[1fr_13rem_auto]">
            <input type="search" name="q" value="{{ request('q') }}" class="input"
                   placeholder="Tìm theo mã YC, tên phụ huynh, SĐT, môn học, cấp lớp...">
            <select name="status" class="input" onchange="this.form.submit()">
                <option value="">Tất cả trạng thái</option>
                <option value="pending" @selected(request('status') === 'pending')>Chờ xử lý</option>
                <option value="confirmed" @selected(request('status') === 'confirmed')>Đã xác nhận</option>
                <option value="canceled" @selected(request('status') === 'canceled')>Đã hủy</option>
            </select>
            <div class="flex gap-2">
                <button type="submit" class="btn btn-primary">Tìm</button>
                @if (request()->hasAny(['q', 'status']))
                    <a href="{{ route('admin.tutor-requests.index') }}" class="btn btn-ghost">Xóa lọc</a>
                @endif
            </div>
        </form>

        {{-- Bảng danh sách yêu cầu --}}
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Mã YC</th>
                        <th>Phụ huynh</th>
                        <th>Môn / Cấp lớp</th>
                        <th>Hình thức / Lịch học</th>
                        <th>Học phí / buổi</th>
                        <th>Trạng thái</th>
                        <th>Hạn SLA</th>
                        <th class="text-right">Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($tutorRequests as $req)
                        @php
                            $deadline = $req->effective_sla_deadline;
                            $isSlaViolated = $req->is_sla_violated;
                            $phone = $req->customer?->phone ?? $req->customer?->phone_number ?? '—';
                            $isConfirmed = $req->status === 'confirmed';
                            $isCanceled  = $req->status === 'canceled';
                            $isPending   = ! $isConfirmed && ! $isCanceled;
                        @endphp
                        <tr @class(['bg-danger-soft/40' => $isSlaViolated])>
                            <td class="font-medium whitespace-nowrap text-muted-foreground">#{{ $req->tutor_request_id }}</td>
                            <td>
                                <span class="block font-medium">{{ $req->customer?->full_name ?? 'Khách hàng #' . $req->person_id }}</span>
                                <span class="block text-xs text-muted-foreground">{{ $phone }}</span>
                            </td>
                            <td>
                                <span class="block font-medium">{{ $req->subject }}</span>
                                <span class="block text-xs text-muted-foreground">{{ $req->grade_level }}</span>
                            </td>
                            <td>
                                <span class="block">{{ $req->learning_format }} ({{ $req->sessions_per_week }} buổi/tuần)</span>
                                <span class="block text-xs text-muted-foreground">{{ $req->schedule ?: 'Chưa cố định lịch' }}</span>
                            </td>
                            <td class="whitespace-nowrap">{{ number_format((float) ($req->desired_tuition_fee ?? 0)) }} đ</td>
                            <td>
                                @if ($isConfirmed)
                                    <x-status-badge tone="info">Đã xác nhận</x-status-badge>
                                @elseif ($isCanceled)
                                    <x-status-badge tone="danger">Đã hủy</x-status-badge>
                                @else
                                    <x-status-badge tone="warning">Chờ xử lý</x-status-badge>
                                @endif
                            </td>
                            <td class="whitespace-nowrap">
                                @if ($deadline)
                                    <span @class(['font-medium text-danger' => $isSlaViolated, 'text-muted-foreground' => ! $isSlaViolated])>
                                        {{ $deadline->format('d/m/Y H:i') }}
                                    </span>
                                    @if ($isSlaViolated)
                                        <span class="block text-xs text-danger">Quá hạn SLA</span>
                                    @endif
                                @else
                                    <span class="text-muted-foreground">—</span>
                                @endif
                            </td>
                            <td>
                                <div class="flex flex-wrap justify-end gap-1.5">
                                    {{-- Nút Xác nhận nhanh khi đang Chờ xử lý --}}
                                    @if ($isPending)
                                        <form method="POST" action="{{ route('admin.tutor-requests.confirm', $req->tutor_request_id) }}">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="btn btn-primary btn-sm">Xác nhận</button>
                                        </form>
                                    @endif

                                    {{-- Nút Tạo lớp khi đã xác nhận và chưa có lớp --}}
                                    @if ($isConfirmed && ! $req->tutorClass)
                                        <button type="button" class="btn btn-primary btn-sm"
                                                data-action="{{ route('admin.tutor-classes.store-from-request', $req->tutor_request_id) }}"
                                                data-fee="{{ (int) ($req->desired_tuition_fee ?? 180000) }}"
                                                onclick="openCreateClassDialog(this)">
                                            + Tạo lớp
                                        </button>
                                    @elseif ($req->tutorClass)
                                        <a href="{{ route('admin.tutor-classes.index', ['q' => $req->tutorClass->class_id]) }}"
                                           class="btn btn-outline btn-sm">
                                            Lớp #{{ $req->tutorClass->class_id }}
                                        </a>
                                    @endif

                                    {{-- Nút Sửa --}}
                                    @if (! $isCanceled)
                                        <button type="button" class="btn btn-outline btn-sm"
                                                data-action="{{ route('admin.tutor-requests.update', $req->tutor_request_id) }}"
                                                data-subject="{{ $req->subject }}"
                                                data-grade="{{ $req->grade_level }}"
                                                data-format="{{ $req->learning_format }}"
                                                data-sessions="{{ $req->sessions_per_week }}"
                                                data-fee="{{ (int) ($req->desired_tuition_fee ?? 0) }}"
                                                data-status="{{ $req->status }}"
                                                data-schedule="{{ $req->schedule }}"
                                                data-notes="{{ $req->notes }}"
                                                onclick="openEditRequestDialog(this)">
                                            Sửa
                                        </button>
                                    @endif

                                    {{-- Nút Hủy yêu cầu (chỉ khi chưa tạo lớp) --}}
                                    @if (! $req->tutorClass && ! $isCanceled)
                                        <button type="button" class="btn btn-danger btn-sm"
                                                data-action="{{ route('admin.tutor-requests.destroy', $req->tutor_request_id) }}"
                                                data-code="#{{ $req->tutor_request_id }}"
                                                onclick="openCancelRequestDialog(this)">
                                            Hủy
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="py-12 text-center text-muted-foreground">
                                Chưa có yêu cầu tìm gia sư nào.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Phân trang --}}
        <div class="flex flex-wrap items-center justify-between gap-3 border-t px-4 py-3 text-sm text-muted-foreground">
            <span>
                @if ($tutorRequests->total())
                    Hiển thị <strong class="text-foreground">{{ $tutorRequests->firstItem() }}–{{ $tutorRequests->lastItem() }}</strong>
                    / {{ $tutorRequests->total() }} yêu cầu
                @else
                    0 yêu cầu
                @endif
            </span>
            @if ($tutorRequests->hasPages())
                <div class="flex gap-2">
                    <a href="{{ $tutorRequests->previousPageUrl() ?? '#' }}" @class(['btn btn-outline btn-sm', 'pointer-events-none opacity-50' => $tutorRequests->onFirstPage()])>‹ Trước</a>
                    <span class="self-center">Trang {{ $tutorRequests->currentPage() }} / {{ $tutorRequests->lastPage() }}</span>
                    <a href="{{ $tutorRequests->nextPageUrl() ?? '#' }}" @class(['btn btn-outline btn-sm', 'pointer-events-none opacity-50' => ! $tutorRequests->hasMorePages()])>Sau ›</a>
                </div>
            @endif
        </div>
    </section>
</div>

{{-- Dialog 1: Tiếp nhận yêu cầu mới --}}
<dialog id="modal-create-request" class="modal">
    <form method="POST" action="{{ route('admin.tutor-requests.store') }}">
        @csrf
        <div class="modal-header">
            <h2 class="modal-title">Tiếp nhận yêu cầu tìm gia sư</h2>
            <p class="modal-desc">Chọn phụ huynh có sẵn hoặc nhập thông tin phụ huynh mới gọi qua tổng đài.</p>
        </div>
        <div class="modal-body space-y-4">
            <div class="field">
                <label class="field-label">Phụ huynh có sẵn</label>
                <select name="person_id" class="input">
                    <option value="">-- Nhập thông tin phụ huynh mới bên dưới --</option>
                    @foreach ($people as $p)
                        <option value="{{ $p->person_id }}">
                            #{{ $p->person_id }} - {{ $p->full_name ?? $p->email }} ({{ $p->phone ?? $p->phone_number ?? 'Chưa có SĐT' }})
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="grid gap-4 md:grid-cols-2">
                <div class="field">
                    <label class="field-label">Họ tên phụ huynh mới</label>
                    <input type="text" name="full_name" class="input" placeholder="Nguyễn Văn A">
                </div>
                <div class="field">
                    <label class="field-label">Số điện thoại</label>
                    <input type="text" name="phone" class="input" placeholder="09xxxxxxxx">
                </div>
            </div>
            <div class="grid gap-4 md:grid-cols-2">
                <div class="field">
                    <label class="field-label">Môn học <span class="req">*</span></label>
                    <input type="text" name="subject" class="input" required placeholder="Toán, Tiếng Anh...">
                </div>
                <div class="field">
                    <label class="field-label">Cấp lớp <span class="req">*</span></label>
                    <input type="text" name="grade_level" class="input" required placeholder="Lớp 9, Lớp 12...">
                </div>
            </div>
            <div class="grid gap-4 md:grid-cols-2">
                <div class="field">
                    <label class="field-label">Hình thức học <span class="req">*</span></label>
                    <select name="learning_format" class="input" required>
                        <option value="Trực tiếp">Trực tiếp</option>
                        <option value="Online">Online</option>
                        <option value="Kết hợp">Kết hợp</option>
                    </select>
                </div>
                <div class="field">
                    <label class="field-label">Số buổi / tuần <span class="req">*</span></label>
                    <input type="number" name="sessions_per_week" class="input" value="2" min="1" max="14" required>
                </div>
            </div>
            <div class="field">
                <label class="field-label">Học phí mong muốn / buổi (VNĐ)</label>
                <input type="number" name="desired_tuition_fee" class="input" value="180000" min="0" step="10000">
            </div>
            <div class="field">
                <label class="field-label">Lịch học dự kiến</label>
                <input type="text" name="schedule" class="input" placeholder="Thứ 2, 4, 6 – 18:00 đến 19:30">
            </div>
            <div class="field">
                <label class="field-label">Ghi chú yêu cầu</label>
                <textarea name="notes" class="input" rows="2" placeholder="Yêu cầu thêm về gia sư..."></textarea>
            </div>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-outline" onclick="closeDialog('modal-create-request')">Đóng</button>
            <button type="submit" class="btn btn-primary">Lưu yêu cầu</button>
        </div>
    </form>
</dialog>

{{-- Dialog 2: Sửa & Xác nhận yêu cầu --}}
<dialog id="modal-edit-request" class="modal">
    <form id="form-edit-request" method="POST">
        @csrf
        @method('PUT')
        <div class="modal-header">
            <h2 class="modal-title">Cập nhật yêu cầu tìm gia sư</h2>
            <p class="modal-desc">Chỉnh sửa thông tin học tập hoặc chuyển trạng thái xác nhận.</p>
        </div>
        <div class="modal-body space-y-4">
            <div class="grid gap-4 md:grid-cols-2">
                <div class="field">
                    <label class="field-label">Môn học <span class="req">*</span></label>
                    <input type="text" name="subject" id="edit-req-subject" class="input" required>
                </div>
                <div class="field">
                    <label class="field-label">Cấp lớp <span class="req">*</span></label>
                    <input type="text" name="grade_level" id="edit-req-grade" class="input" required>
                </div>
            </div>
            <div class="grid gap-4 md:grid-cols-2">
                <div class="field">
                    <label class="field-label">Hình thức học <span class="req">*</span></label>
                    <select name="learning_format" id="edit-req-format" class="input" required>
                        <option value="Trực tiếp">Trực tiếp</option>
                        <option value="Online">Online</option>
                        <option value="Kết hợp">Kết hợp</option>
                    </select>
                </div>
                <div class="field">
                    <label class="field-label">Số buổi / tuần <span class="req">*</span></label>
                    <input type="number" name="sessions_per_week" id="edit-req-sessions" class="input" min="1" max="14" required>
                </div>
            </div>
            <div class="grid gap-4 md:grid-cols-2">
                <div class="field">
                    <label class="field-label">Học phí / buổi (VNĐ)</label>
                    <input type="number" name="desired_tuition_fee" id="edit-req-fee" class="input" min="0" step="10000">
                </div>
                <div class="field">
                    <label class="field-label">Trạng thái <span class="req">*</span></label>
                    <select name="status" id="edit-req-status" class="input">
                        <option value="pending">Chờ xử lý</option>
                        <option value="confirmed">Đã xác nhận</option>
                        <option value="canceled">Đã hủy</option>
                    </select>
                </div>
            </div>
            <div class="field">
                <label class="field-label">Lịch học</label>
                <input type="text" name="schedule" id="edit-req-schedule" class="input">
            </div>
            <div class="field">
                <label class="field-label">Ghi chú</label>
                <textarea name="notes" id="edit-req-notes" class="input" rows="2"></textarea>
            </div>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-outline" onclick="closeDialog('modal-edit-request')">Đóng</button>
            <button type="submit" class="btn btn-primary">Lưu thay đổi</button>
        </div>
    </form>
</dialog>

{{-- Dialog 3: Tạo lớp học từ yêu cầu đã xác nhận --}}
<dialog id="modal-create-class" class="modal">
    <form id="form-create-class" method="POST">
        @csrf
        <div class="modal-header">
            <h2 class="modal-title">Khởi tạo lớp học từ yêu cầu</h2>
            <p class="modal-desc">Xác định mức học phí, phí nhận lớp và địa điểm để đăng tuyển gia sư.</p>
        </div>
        <div class="modal-body space-y-4">
            <div class="field">
                <label class="field-label">Học phí / buổi (VNĐ) <span class="req">*</span></label>
                <input type="number" name="fee_per_session" id="create-class-fee" class="input" min="0" step="10000" required>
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
            <button type="button" class="btn btn-outline" onclick="closeDialog('modal-create-class')">Hủy</button>
            <button type="submit" class="btn btn-primary">Tạo lớp & Đăng tuyển</button>
        </div>
    </form>
</dialog>

{{-- Dialog 4: Hủy yêu cầu (bắt buộc lý do) --}}
<dialog id="modal-cancel-request" class="modal">
    <form id="form-cancel-request" method="POST">
        @csrf
        @method('DELETE')
        <div class="modal-header">
            <h2 class="modal-title">Hủy yêu cầu <span id="cancel-req-code"></span></h2>
            <p class="modal-desc">Chỉ được hủy khi yêu cầu chưa được tạo lớp học.</p>
        </div>
        <div class="modal-body">
            <div class="field">
                <label class="field-label">Lý do hủy yêu cầu <span class="req">*</span></label>
                <textarea name="cancellation_reason" class="input" rows="3" required minlength="5"
                          placeholder="Nhập lý do phụ huynh hủy hoặc không liên hệ được..."></textarea>
            </div>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-outline" onclick="closeDialog('modal-cancel-request')">Đóng</button>
            <button type="submit" class="btn btn-danger">Xác nhận hủy</button>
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

    function openEditRequestDialog(btn) {
        const rawStatus = btn.dataset.status || 'pending';
        const normalizedStatus = (rawStatus === 'confirmed' || rawStatus === 'canceled') ? rawStatus : 'pending';

        document.getElementById('form-edit-request').action = btn.dataset.action;
        document.getElementById('edit-req-subject').value = btn.dataset.subject || '';
        document.getElementById('edit-req-grade').value = btn.dataset.grade || '';
        document.getElementById('edit-req-format').value = btn.dataset.format || 'Trực tiếp';
        document.getElementById('edit-req-sessions').value = btn.dataset.sessions || 2;
        document.getElementById('edit-req-fee').value = btn.dataset.fee || 0;
        document.getElementById('edit-req-status').value = normalizedStatus;
        document.getElementById('edit-req-schedule').value = btn.dataset.schedule || '';
        document.getElementById('edit-req-notes').value = btn.dataset.notes || '';
        openDialog('modal-edit-request');
    }

    function openCreateClassDialog(btn) {
        document.getElementById('form-create-class').action = btn.dataset.action;
        document.getElementById('create-class-fee').value = btn.dataset.fee || 180000;
        openDialog('modal-create-class');
    }

    function openCancelRequestDialog(btn) {
        document.getElementById('form-cancel-request').action = btn.dataset.action;
        document.getElementById('cancel-req-code').textContent = btn.dataset.code || '';
        openDialog('modal-cancel-request');
    }
</script>
@endsection