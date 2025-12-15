<?php

namespace App\Http\Controllers;

use App\Models\Notification;
use App\Models\User;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    /**
     * Display a listing of notifications for current user
     */
    public function index()
    {
        $notifications = auth()->user()->notifications()
            ->latest()
            ->paginate(15);

        return response()->json([
            'success' => true,
            'data' => $notifications,
        ]);
    }

    /**
     * Display the specified notification
     */
    public function show(Notification $notification)
    {
        if (auth()->id() !== $notification->user_id) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized',
            ], 403);
        }

        if (!$notification->isRead()) {
            $notification->markAsRead();
        }

        return response()->json([
            'success' => true,
            'data' => $notification,
        ]);
    }

    /**
     * Get notifications for a specific user (admin)
     */
    public function getUserNotifications(User $user)
    {
        if (!auth()->user()->isAdmin() && auth()->id() !== $user->id) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized',
            ], 403);
        }

        $notifications = $user->notifications()->latest()->paginate(15);

        return response()->json([
            'success' => true,
            'data' => $notifications,
        ]);
    }
}
