<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ActiveSession;
use App\Models\User;
use App\Services\SessionRecorder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SessionController extends Controller
{
    /**
     * GET /api/v1/auth/sessions — Sanctum (user token).
     * Live sessions only, current session first, then most recent
     * last_active_at first.
     */
    public function index(Request $request): JsonResponse
    {
        $user = $this->requireUser($request);
        if ($user instanceof JsonResponse) {
            return $user;
        }

        $current = SessionRecorder::findForRequest($request);

        $sessions = ActiveSession::live()
            ->where('sessionable_type', User::class)
            ->where('sessionable_id', $user->id)
            ->orderByDesc('last_active_at')
            ->get()
            ->sortByDesc(fn (ActiveSession $s) => $current && $s->id === $current->id ? 1 : 0)
            ->values()
            ->map(fn (ActiveSession $s) => $s->toUserArray($current !== null && $s->id === $current->id))
            ->all();

        return response()->json(['ok' => true, 'data' => ['sessions' => $sessions]]);
    }

    /**
     * DELETE /api/v1/auth/sessions/{id} — Sanctum (user token).
     * Terminating the CURRENT session is allowed (the frontend then
     * logs out locally); the token is deleted so it 401s on next use.
     */
    public function destroy(Request $request, int $id): JsonResponse
    {
        $user = $this->requireUser($request);
        if ($user instanceof JsonResponse) {
            return $user;
        }

        $session = ActiveSession::live()
            ->where('sessionable_type', User::class)
            ->where('sessionable_id', $user->id)
            ->find($id);

        if (! $session) {
            return $this->error('SESSION_NOT_FOUND', 'نشست یافت نشد.', 404);
        }

        SessionRecorder::terminate($session);

        return response()->json([
            'ok' => true,
            'data' => ['message' => 'نشست پایان یافت.'],
        ]);
    }

    /**
     * POST /api/v1/auth/sessions/terminate-others — Sanctum.
     * Terminates all the caller's live sessions except the current one.
     */
    public function terminateOthers(Request $request): JsonResponse
    {
        $user = $this->requireUser($request);
        if ($user instanceof JsonResponse) {
            return $user;
        }

        $current = SessionRecorder::findForRequest($request);

        $count = SessionRecorder::terminateAllExcept($user, $current?->id);

        return response()->json([
            'ok' => true,
            'data' => ['terminated_count' => $count],
        ]);
    }

    /**
     * Same inline pattern as AuthController::requireUser (the routes
     * deliberately skip `auth:sanctum` middleware — see
     * routes/api/auth.php).
     */
    protected function requireUser(Request $request): User|JsonResponse
    {
        $user = auth('sanctum')->user();

        if (! $user instanceof User) {
            return $this->error('UNAUTHENTICATED', 'برای دسترسی به این بخش وارد شوید.', 401);
        }

        $request->setUserResolver(fn () => $user);

        return $user;
    }

    protected function error(string $code, string $message, int $status): JsonResponse
    {
        return response()->json([
            'ok' => false,
            'error' => ['code' => $code, 'message' => $message],
        ], $status);
    }
}
