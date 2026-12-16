<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Traits\ApiResponseTrait;
use App\Models\Notification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    use ApiResponseTrait;

    // index() — real DB query, filtered by authenticated user
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $query = Notification::where("user_id", $user->id);
        if ($request->boolean("unread")) $query->unread();
        if ($request->has("type")) $query->byType($request->query("type"));
        $notifications = $query->orderBy("is_read")
            ->orderByDesc("created_at")->get();
        $unreadCount = Notification::where("user_id", $user->id)->unread()->count();
        return $this->successResponse(
            ["unread_count" => $unreadCount, "notifications" => $notifications],
            "Notifications retrieved."
        );
    }

    // show() — security: always filter by user_id
    public function show(Request $request, string $id): JsonResponse
    {
        $notif = Notification::where("user_id", $request->user()->id)->find($id);
        if (!$notif) return $this->notFoundResponse("Notification");
        return $this->successResponse($notif, "Notification retrieved.");
    }

    // markAsRead() — uses model method
    public function markAsRead(Request $request, string $id): JsonResponse
    {
        $notif = Notification::where("user_id", $request->user()->id)->find($id);
        if (!$notif) return $this->notFoundResponse("Notification");
        $notif->markAsRead(); // sets is_read=true, read_at=now()
        return $this->successResponse($notif->fresh(), "Notification marked as read.");
    }

    // destroy() — real deletion
    public function destroy(Request $request, string $id): JsonResponse
    {
        $notif = Notification::where("user_id", $request->user()->id)->find($id);
        if (!$notif) return $this->notFoundResponse("Notification");
        $notif->delete();
        return $this->successResponse(null, "Notification deleted.");
    }
}
