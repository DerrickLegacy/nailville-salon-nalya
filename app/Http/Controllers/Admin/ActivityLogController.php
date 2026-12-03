<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ActivityLogController extends Controller
{
    /**
     * Ensure only admins can access these methods
     */
    public function __construct()
    {
        $this->middleware(function ($request, $next) {
            /** @var User|null $user */
            $user = Auth::user();
            if (!$user || !$user->isAdmin()) {
                abort(403, "Unauthorized action. You need admin rights.");
            }
            return $next($request);
        });
    }

    /**
     * Display activity logs page
     */
    public function index()
    {
        return view('pages.admin.activity-logs');
    }

    /**
     * Get activity logs for DataTables
     */
    public function list(Request $request)
    {
        $query = ActivityLog::with('user:id,name')
            ->orderBy('created_at', 'desc');

        // Apply filters
        if ($request->filled('action')) {
            $query->where('action', $request->action);
        }

        if ($request->filled('model_type')) {
            $query->where('model_type', 'like', '%' . $request->model_type . '%');
        }

        if ($request->filled('user_id')) {
            $query->where('user_id', $request->user_id);
        }

        if ($request->filled('from_date')) {
            $query->whereDate('created_at', '>=', $request->from_date);
        }

        if ($request->filled('to_date')) {
            $query->whereDate('created_at', '<=', $request->to_date);
        }

        // DataTables pagination
        $recordsTotal = ActivityLog::count();
        $recordsFiltered = $query->count();

        $start = $request->get('start', 0);
        $length = $request->get('length', 25);

        $logs = $query->skip($start)->take($length)->get();

        // Format the data
        $data = $logs->map(function ($log) {
            return [
                'id' => $log->id,
                'user_name' => $log->user ? $log->user->name : 'System',
                'action' => $log->action,
                'model_type' => class_basename($log->model_type),
                'model_id' => $log->model_id,
                'changes' => $log->changes,
                'ip_address' => $log->ip_address,
                'created_at' => $log->created_at->format('Y-m-d H:i:s'),
            ];
        });

        return response()->json([
            'draw' => intval($request->get('draw')),
            'recordsTotal' => $recordsTotal,
            'recordsFiltered' => $recordsFiltered,
            'data' => $data,
        ]);
    }

    /**
     * Show details of a specific activity log
     */
    public function show($id)
    {
        $log = ActivityLog::with('user')->findOrFail($id);
        
        return response()->json([
            'success' => true,
            'log' => [
                'id' => $log->id,
                'user_name' => $log->user ? $log->user->name : 'System',
                'user_id' => $log->user_id,
                'action' => $log->action,
                'model_type' => $log->model_type,
                'model_id' => $log->model_id,
                'old_values' => $log->old_values,
                'new_values' => $log->new_values,
                'changes' => $log->changes,
                'ip_address' => $log->ip_address,
                'user_agent' => $log->user_agent,
                'created_at' => $log->created_at->format('Y-m-d H:i:s'),
            ]
        ]);
    }
}
