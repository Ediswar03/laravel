<?php

namespace App\Http\Controllers;

use App\Models\LogAudit;

class AuditLogController extends Controller
{
    public function index()
    {
        $logs = LogAudit::orderBy('waktu', 'desc')->get();

        return response()->json($logs);
    }
}
