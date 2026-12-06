<?php

namespace App\Http\Controllers;

use App\Models\Notification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class NotificationController extends Controller
{
    /**
     * Display notification feed for current user
     */
    public function index()
    {
        $userId = Auth::id();
        $filter = request('filter'); // Get filter parameter

        $query = Notification::with(['actor', 'users'])
            ->withCount('reads')
            ->forUser($userId)
            ->orderBy('created_at', 'desc');

        // Apply filters
        if ($filter === 'unread') {
            $query->unreadForUser($userId);
        } elseif ($filter === 'read') {
            $query->whereHas('users', function ($q) use ($userId) {
                $q->where('user_id', $userId)->whereNotNull('read_at');
            });
        }

        $notifications = $query->paginate(20)->appends(['filter' => $filter]);

        $unreadCount = Notification::unreadForUser($userId)
            ->forUser($userId)
            ->count();

        return view('pages.notifications.index', compact('notifications', 'unreadCount'));
    }

    /**
     * Show notification details with read-gate enforcement
     * Automatically marks as read when viewed
     */
  public function show($id)
{
    $notification = Notification::with(['actor', 'users', 'reads'])
        ->findOrFail($id);

    $userId = Auth::id();

    $userPivot = $notification->users()->where('user_id', $userId)->first();
    if ($userPivot && $userPivot->pivot->deleted_at) {
        abort(404, 'Notification not found.');
    }

    $notification->markAsReadBy($userId);

    return view('pages.notifications.show', compact('notification'));
}
    /**
     * Mark as read in background (without navigation)
     */
    public function markAsRead($id)
    {
        $notification = Notification::findOrFail($id);
        $notification->markAsReadBy(Auth::id());

        return response()->json([
            'success' => true,
            'message' => 'Notification marked as read'
        ]);
    }

    /**
     * Mark all unread notifications as read for current user
     */
    public function markAllAsRead()
    {
        $userId = Auth::id();
        
        $notifications = Notification::unreadForUser($userId)
            ->forUser($userId)
            ->get();

        foreach ($notifications as $notification) {
            $notification->markAsReadBy($userId);
        }

        return redirect()->back()->with('success', 'All notifications marked as read');
    }

    /**
     * Soft delete notification for current user
     */
    public function destroy($id)
    {
        $notification = Notification::findOrFail($id);
        $notification->softDeleteForUser(Auth::id());

        return response()->json([
            'success' => true,
            'message' => 'Notification deleted successfully'
        ]);
    }

    /**
     * Get notifications list for dropdown (AJAX)
     */
    public function list()
    {
        $userId = Auth::id();

        $notifications = Notification::with('actor')
            ->forUser($userId)
            ->orderBy('created_at', 'desc')
            ->limit(10)
            ->get()
            ->map(function ($notification) use ($userId) {
                return [
                    'id' => $notification->id,
                    'title' => $notification->title,
                    'message' => $notification->message,
                    'action' => $notification->action,
                    'module' => $notification->module,
                    'actor_name' => $notification->actor_name,
                    'created_at' => $notification->created_at->diffForHumans(),
                    'is_read' => $notification->isReadBy($userId),
                    'url' => route('notifications.show', $notification->id),
                ];
            });

        $unreadCount = Notification::unreadForUser($userId)
            ->forUser($userId)
            ->count();

        return response()->json([
            'notifications' => $notifications,
            'unread_count' => $unreadCount
        ]);
    }

    /**
     * Get unread count (AJAX)
     */
    public function getUnreadCount()
    {
        $count = Notification::unreadForUser(Auth::id())
            ->forUser(Auth::id())
            ->count();

        return response()->json(['count' => $count]);
    }
}
