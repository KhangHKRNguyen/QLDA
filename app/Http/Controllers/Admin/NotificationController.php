<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Notification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * Thông báo trên hệ thống cho các vai trò nội bộ chưa có trang riêng
 * (Quản lý, NV Quản lý khách hàng, Giám đốc, NV Marketing). NV Quản lý Gia sư dùng trang của TutorProfileController.
 */
class NotificationController extends Controller
{
    public function index(): View
    {
        return view('admin.notifications.index', [
            'items'  => Notification::where('account_id', Auth::id())->orderByDesc('notification_id')->paginate(15),
            'unread' => Notification::where('account_id', Auth::id())->where('is_read', false)->count(),
        ]);
    }

    public function readAll(): RedirectResponse
    {
        Notification::where('account_id', Auth::id())->where('is_read', false)->update(['is_read' => true]);

        return back()->with('success', 'Đã đánh dấu tất cả là đã đọc.');
    }
}
