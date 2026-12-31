<?php

namespace App\Http\Controllers;

use App\Support\NotificationText;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NotificationApiController extends Controller
{
    private const PER_PAGE = 20;

    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $page = $user->notifications()->paginate(self::PER_PAGE);

        return response()->json([
            'data' => $page->getCollection()->map(fn ($notification) => [
                'id' => $notification->id,
                'type' => $notification->data['type'] ?? null,
                'message' => NotificationText::message($notification),
                'read' => $notification->read_at !== null,
                'created_at' => $notification->created_at->toIso8601String(),
            ])->values(),
            'unread_count' => $user->unreadNotifications()->count(),
            'current_page' => $page->currentPage(),
            'last_page' => $page->lastPage(),
        ]);
    }

    public function read(Request $request, string $id): JsonResponse
    {
        $user = $request->user();
        $notification = $user->notifications()->where('id', $id)->first();

        if (! $notification) {
            return response()->json(['message' => __('api.notification_not_found')], 404);
        }

        $notification->markAsRead();

        return response()->json(['unread_count' => $user->unreadNotifications()->count()]);
    }

    public function readAll(Request $request): JsonResponse
    {
        $user = $request->user();
        $user->unreadNotifications()->update(['read_at' => now()]);

        return response()->json(['unread_count' => 0]);
    }
}
