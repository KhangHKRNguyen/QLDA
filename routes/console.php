<?php

use App\Services\AccountService;
use App\Services\RefundService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Mở khóa tài khoản định kỳ

Artisan::command('accounts:unlock-expired', function (AccountService $service) {
    $this->info('Đã mở khóa ' . $service->unlockExpired() . ' tài khoản hết hạn tạm khóa.');
})->purpose('Mở khóa các tài khoản đã hết thời hạn tạm khóa');

Schedule::command('accounts:unlock-expired')->everyFiveMinutes();

// Hoàn phí: quá 15 ngày chưa quyết định → "Quá hạn" + báo Giám đốc; hỏi lại cổng thanh toán cho giao dịch chưa có kết quả

Artisan::command('refunds:mark-overdue', function (RefundService $service) {
    $this->info('Đã chuyển ' . $service->markOverdue() . ' yêu cầu hoàn phí sang Quá hạn.');
})->purpose('Đánh dấu yêu cầu hoàn phí quá hạn xử lý 15 ngày');

Artisan::command('refunds:sync', function (RefundService $service) {
    $this->info('Đã kiểm tra lại ' . $service->syncPendingRefunds() . ' giao dịch hoàn tiền chưa có kết quả.');
})->purpose('Hỏi lại cổng thanh toán các giao dịch hoàn tiền đang chờ');

Artisan::command('refunds:late-payments', function (RefundService $service) {
    $this->info('Đã tự hoàn ' . $service->refundPendingLatePayments() . ' giao dịch thanh toán sau hạn giữ chỗ.');
})->purpose('Đối soát: tự hoàn tiền các giao dịch thanh toán đến sau khi hết thời gian giữ chỗ');

Schedule::command('refunds:mark-overdue')->hourly();
Schedule::command('refunds:late-payments')->everyMinute();
Schedule::command('refunds:sync')->everyFiveMinutes();
Schedule::command('tutor-classes:release-expired-reservations')->everyMinute();
Schedule::command('tutor:process-registrations')->daily();