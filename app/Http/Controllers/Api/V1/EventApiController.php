<?php

namespace App\Http\Controllers\Api\V1;

use App\Mail\EventRegistrationConfirmed;
use App\Models\Event;
use App\Models\EventRegistration;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

class EventApiController extends ApiController
{
    public function index(Request $request): JsonResponse
    {
        // Reuses the web EventController@apiIndex query semantics.
        $query = Event::where('start_date', '>=', now())->where('status', 'active')->orderBy('start_date');

        if ($category = $request->get('category')) {
            if ($category !== 'all') {
                $query->where('type', $category);
            }
        }
        if ($search = $request->get('search')) {
            $query->where(fn ($q) => $q->where('title', 'like', "%{$search}%")
                ->orWhere('description', 'like', "%{$search}%")
                ->orWhere('location', 'like', "%{$search}%"));
        }

        $events = $query->get()->map(fn (Event $e) => $this->payload($e));

        return $this->ok($events);
    }

    public function show(string $slug): JsonResponse
    {
        $event = Event::where('slug', $slug)->first();

        if (! $event) {
            return $this->fail('Event not found.', 404);
        }

        return $this->ok($this->payload($event));
    }

    public function register(Request $request, int $id): JsonResponse
    {
        $event = Event::find($id);

        if (! $event) {
            return $this->fail('Event not found.', 404);
        }

        $user = $request->user();

        if (! $event->isOpenForRegistration()) {
            $statusMessage = $event->status === 'closed'
                ? 'Registration for this event is currently closed.'
                : 'This event has been cancelled.';

            return $this->fail($statusMessage, 422);
        }

        $existing = EventRegistration::where('user_id', $user->id)
            ->where('event_id', $event->id)
            ->where('status', 'registered')
            ->first();

        if ($existing) {
            return $this->fail('You have already registered for this event.', 422);
        }

        if ($event->isFull()) {
            return $this->fail('Sorry, this event has reached its maximum capacity.', 422);
        }

        DB::beginTransaction();

        try {
            EventRegistration::create([
                'user_id' => $user->id,
                'event_id' => $event->id,
                'status' => 'registered',
            ]);

            $event->increment('registered_count');
            DB::commit();

            try {
                Mail::to($user->email)->send(new EventRegistrationConfirmed($event, $user));
            } catch (\Throwable $e) {
                \Log::warning('Event registration email failed: ' . $e->getMessage());
            }

            $actualCount = method_exists($event, 'getActualRegisteredCount')
                ? $event->getActualRegisteredCount()
                : (int) $event->fresh()->registered_count;

            return $this->ok([
                'event_id' => $event->id,
                'registered_count' => $actualCount,
                'is_registered' => true,
            ], 'You have successfully registered for this event!', 201);
        } catch (\Throwable $e) {
            DB::rollBack();

            return $this->fail('Registration failed. Please try again.', 500);
        }
    }

    private function payload(Event $e): array
    {
        $isRegistered = false;
        if (auth('sanctum')->check()) {
            $isRegistered = EventRegistration::where('user_id', auth('sanctum')->id())
                ->where('event_id', $e->id)
                ->where('status', 'registered')
                ->exists();
        }

        return [
            'is_registered' => $isRegistered,
            'id' => $e->id, 'title' => $e->title, 'slug' => $e->slug,
            'description' => $e->description, 'type' => $e->type, 'event_mode' => $e->event_mode,
            'location' => $e->location ?? 'Online', 'google_maps_url' => $e->google_maps_url,
            'presenter' => $e->presenter,
            'thumbnail_url' => $e->thumbnail ? (str_starts_with($e->thumbnail, 'http') ? $e->thumbnail : asset('storage/' . ltrim($e->thumbnail, '/'))) : null,
            'start_date' => $e->start_date?->format('Y-m-d'), 'end_date' => $e->end_date?->format('Y-m-d'),
            'time' => $e->start_date?->format('H:i'),
            'attendees' => (int) $e->registered_count, 'max_attendees' => $e->max_attendees,
            'status' => $e->status,
        ];
    }
}
