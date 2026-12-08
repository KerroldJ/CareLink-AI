<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    /**
     * Mark a single notification as read for the signed-in user.
     */
    public function markRead(Request $request, string $notification): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        $record = $actor->notifications()->whereKey($notification)->first();

        if ($record !== null && $record->read_at === null) {
            $record->markAsRead();
        }

        return back();
    }

    /**
     * Mark all unread notifications as read for the signed-in user.
     */
    public function markAllRead(Request $request): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $actor->unreadNotifications()->update(['read_at' => now()]);

        return back();
    }
}
