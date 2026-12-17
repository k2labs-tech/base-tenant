<?php

namespace Base\Tenant\Http\Controllers;

use Base\Tenant\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class NotificationController extends Controller
{
    /**
     * Mark notification as read.
     *
     * An id the user cannot see (someone else's, or another account's) is a
     * 404, the same answer as an id that does not exist.
     */
    public function markAsRead(Request $request, string $id)
    {
        abort_unless(NotificationService::markAsRead(auth()->user(), $id), 404);

        return response()->json(['success' => true]);
    }

    /**
     * Mark all notifications as read
     */
    public function markAllAsRead(Request $request)
    {
        NotificationService::markAllAsRead(auth()->user());

        return response()->json(['success' => true]);
    }
}
