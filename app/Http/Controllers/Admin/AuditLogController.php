<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\FilterAuditLogRequest;
use App\Services\Audit\AuditLogQuery;
use Inertia\Inertia;
use Inertia\Response;

class AuditLogController extends Controller
{
    public function index(FilterAuditLogRequest $request, AuditLogQuery $logs): Response
    {
        return Inertia::render('admin/audit-log/index', [
            'logs' => $logs->paginate($request->validated()),
            'filters' => [
                'event' => $request->validated('event'),
                'type' => $request->validated('type'),
            ],
            'types' => $logs->types(),
            'indexUrl' => route('admin.audit-log.index', absolute: false),
        ]);
    }
}
