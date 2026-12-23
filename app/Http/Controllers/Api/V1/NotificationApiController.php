<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\Notification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NotificationApiController extends ApiController
{
    public function index(Request $request): JsonResponse
    {
        $query = Notification::where('user_id', $request->user()->id)->latest();

        if ($request->boolean('unread_only')) {
            $query->unread();
        }
        if ($type = $request->get('type')) {
            $query->where('type', $type);
        }

        $notifications = $query->paginate(min(max((int) $request->get('per_page', 20), 1), 100));

        return response()->json([
            'success' => true, 'message' => 'OK',
            'data' => $notifications->getCollection()->map(fn (Notification $n) => $this->payload($n))->values(),
            'links' => $notifications->linkCollection()->toArray(),
            'meta' => ['current_page' => $notifications->currentPage(), 'last_page' => $notifications->lastPage(),
                       'per_page' => $notifications->perPage(), 'total' => $notifications->total(),
                       'unread_count' => Notification::where('user_id', $request->user()->id)->unread()->count()],
        ]);
    }

    public function unreadCount(Request $request): JsonResponse
    {
        return $this->ok(['count' => Notification::where('user_id', $request->user()->id)->unread()->count()]);
    }

    public function markAsRead(Request $request, int $id): JsonResponse
    {
        $notification = Notification::where('user_id', $request->user()->id)->find($id);

        if (! $notification) {
            return $this->fail('Notification not found.', 404);
        }

        $notification->markAsRead();

        return $this->ok($this->payload($notification->fresh()), 'Notification marked as read.');
    }

    public function markAllAsRead(Request $request): JsonResponse
    {
        Notification::where('user_id', $request->user()->id)->unread()
            ->update(['is_read' => true, 'read_at' => now()]);

        return $this->ok(null, 'All notifications marked as read.');
    }

    public function destroyAll(Request $request): JsonResponse
    {
        Notification::where('user_id', $request->user()->id)->delete();

        return $this->ok(null, 'All notifications deleted.');
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        $notification = Notification::where('user_id', $request->user()->id)->find($id);

        if (! $notification) {
            return $this->fail('Notification not found.', 404);
        }

        $notification->delete();

        return $this->ok(null, 'Notification deleted.');
    }

    private function payload(Notification $n): array
    {
        return [
            'id' => $n->id, 'type' => $n->type, 'title' => $n->title, 'message' => $n->message,
            'data' => $n->data, 'is_read' => (bool) $n->is_read,
            'read_at' => $n->read_at?->toISOString(), 'created_at' => $n->created_at?->toISOString(),
            'time_ago' => $n->created_at?->diffForHumans(),
        ];
    }
}
