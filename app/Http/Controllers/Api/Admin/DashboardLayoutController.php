<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Requests\Api\Admin\UpdateDashboardLayoutRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Per-admin dashboard layout (customizable widgets: show/hide, S/M/L).
 * All authenticated admin roles — but only the admin's OWN layout.
 * Stored on the Admin model (dashboard_layout JSON cast, per BE-AUTH
 * contract); null/empty layout reads back as an empty widget list.
 */
class DashboardLayoutController extends AdminBaseController
{
    // ------------------------------------------------------------------
    // GET /dashboard-layout — current admin's layout
    // ------------------------------------------------------------------

    public function show(Request $request): JsonResponse
    {
        $admin = $this->requireAdmin($request);

        return $this->ok(['widgets' => $admin->dashboard_layout ?? []]);
    }

    // ------------------------------------------------------------------
    // PUT /dashboard-layout — replace own layout
    // ------------------------------------------------------------------

    public function update(UpdateDashboardLayoutRequest $request): JsonResponse
    {
        $admin = $this->requireAdmin($request);

        $admin->dashboard_layout = $request->validated()['widgets'];
        $admin->save();

        return $this->ok(['widgets' => $admin->fresh()->dashboard_layout ?? []]);
    }
}
