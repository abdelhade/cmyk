<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PortalNotification;
use App\Services\AdminNotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class NotificationController extends Controller
{
    public function feed(AdminNotificationService $notifications): JsonResponse
    {
        $user = Auth::user();
        $items = $notifications->unreadForUser($user, 10);
        $unreadCount = $notifications->unreadCountForUser($user);

        return response()->json([
            'unread_count' => $unreadCount,
            'notifications' => $items->map(function (PortalNotification $note): array {
                return [
                    'id' => $note->id,
                    'order_id' => $note->order_id,
                    'order_number' => $note->order?->order_number,
                    'title' => $note->title,
                    'message' => $note->message,
                    'url' => $note->order_id ? route('admin.orders.show', $note->order_id) : route('admin.portal-orders.index'),
                    'read_url' => route('admin.notifications.read', $note),
                    'created_at_human' => $note->created_at?->diffForHumans() ?? '',
                ];
            })->values(),
        ]);
    }

    public function markRead(Request $request, PortalNotification $notification): JsonResponse|RedirectResponse
    {
        abort_unless((int) $notification->user_id === (int) Auth::id(), 403);

        if (! $notification->is_read) {
            $notification->update(['is_read' => true]);
        }

        $redirectUrl = $notification->order_id
            ? route('admin.orders.show', $notification->order_id)
            : route('admin.portal-orders.index');

        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'url' => $redirectUrl]);
        }

        return redirect($redirectUrl);
    }

    public function markAllRead(Request $request, AdminNotificationService $notifications): JsonResponse|RedirectResponse
    {
        $notifications->markAllReadForUser(Auth::user());

        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'unread_count' => 0]);
        }

        return back()->with('success', 'تم تحديد جميع الإشعارات كمقروءة.');
    }
}
