<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Requests\Api\Admin\VerifyTotpRequest;
use App\Models\AdminAuditLog;
use App\Services\TotpService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Admin security: TOTP two-factor setup/verify/disable for the
 * authenticated admin's own account, plus the admin audit-log list.
 *
 * Flow: setup generates a fresh secret (stored immediately, NOT yet
 * enabled) and returns the otpauth:// URL for the QR code; verify
 * checks a 6-digit code and marks 2FA enabled; disable clears both.
 * Enforcing TOTP at login is a later integration step (BE-AUTH owns
 * the login flow) — this controller only manages the secret.
 */
class AdminSecurityController extends AdminBaseController
{
    public function totpSetup(Request $request): JsonResponse
    {
        $admin = $this->requireAdmin($request);

        $secret = TotpService::generateSecret();
        $admin->forceFill([
            'totp_secret' => $secret,
            'totp_enabled_at' => null,
        ])->save();

        return $this->ok([
            'secret' => $secret,
            'otpauth_url' => TotpService::otpauthUrl($secret, $admin->email),
            'message' => 'کد QR را با برنامه احراز هویت اسکن کنید، سپس کد ۶ رقمی را تایید کنید.',
        ]);
    }

    public function totpVerify(VerifyTotpRequest $request): JsonResponse
    {
        $admin = $this->requireAdmin($request);

        if (! $admin->totp_secret) {
            return $this->fail('VALIDATION_ERROR', 'ابتدا احراز هویت دو مرحله‌ای را راه‌اندازی کنید.', 400, [
                'code' => ['ابتدا احراز هویت دو مرحله‌ای را راه‌اندازی کنید.'],
            ]);
        }

        if (! TotpService::verify($admin->totp_secret, $request->validated()['code'])) {
            return $this->fail('VALIDATION_ERROR', 'کد وارد شده صحیح نیست.', 400, [
                'code' => ['کد وارد شده صحیح نیست.'],
            ]);
        }

        $admin->forceFill(['totp_enabled_at' => now()])->save();

        return $this->ok(['message' => 'احراز هویت دو مرحله‌ای فعال شد.']);
    }

    public function totpDisable(Request $request): JsonResponse
    {
        $admin = $this->requireAdmin($request);

        $admin->forceFill([
            'totp_secret' => null,
            'totp_enabled_at' => null,
        ])->save();

        return $this->ok(['message' => 'احراز هویت دو مرحله‌ای غیرفعال شد.']);
    }

    public function auditLogs(Request $request): JsonResponse
    {
        $query = AdminAuditLog::query()->with('admin:id,name,email')->orderBy('id', 'desc');

        if ($request->filled('admin_id')) {
            $query->where('admin_id', (int) $request->query('admin_id'));
        }

        if ($request->filled('method')) {
            $query->where('method', strtoupper(trim((string) $request->query('method'))));
        }

        if ($request->filled('status')) {
            $query->where('status', (int) $request->query('status'));
        }

        if ($request->filled('q')) {
            $query->where('path', 'like', '%'.trim((string) $request->query('q')).'%');
        }

        $logs = $query->paginate($this->perPage($request));
        $items = $logs->getCollection()->map(fn (AdminAuditLog $log) => [
            'id' => $log->id,
            'admin_id' => $log->admin_id,
            'admin' => $log->admin ? [
                'id' => $log->admin->id,
                'name' => $log->admin->name,
                'email' => $log->admin->email,
            ] : null,
            'method' => $log->method,
            'path' => $log->path,
            'status' => $log->status,
            'ip' => $log->ip,
            'user_agent' => $log->user_agent,
            'created_at' => $log->created_at,
        ])->all();

        return $this->ok($this->paginatorArray($logs, $items));
    }
}
