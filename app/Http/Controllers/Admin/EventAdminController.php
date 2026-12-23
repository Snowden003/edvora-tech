<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\InstructorEventAssigned;
use App\Models\Event;
use App\Models\Teacher;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class EventAdminController extends Controller
{
    public function index(): Response
    {
        $events = Event::withCount([
                'registrations as actual_registered_count' => fn ($query) => $query->where('status', 'registered'),
            ])
            ->orderBy('start_date', 'desc')
            ->paginate(10)
            ->through(fn (Event $event) => [
                'id' => $event->id,
                'title' => $event->title,
                'description' => Str::limit((string) $event->description, 90),
                'thumbnail_url' => $event->thumbnail ? asset('storage/' . $event->thumbnail) : null,
                'type' => $event->type,
                'event_mode' => $event->event_mode,
                'presenter' => $event->presenter,
                'start_date' => $event->start_date?->toIso8601String(),
                'end_date' => $event->end_date?->toIso8601String(),
                'duration' => $event->duration,
                'location' => $event->location,
                'has_maps' => (bool) $event->google_maps_url,
                'registered_count' => (int) $event->actual_registered_count,
                'max_attendees' => $event->max_attendees,
                'status' => $event->status,
                'is_full' => $event->max_attendees !== null && $event->actual_registered_count >= $event->max_attendees,
            ]);

        return Inertia::render('Admin/Events/Index', [
            'events' => $events,
            'stats' => [
                'total' => Event::count(),
                'upcoming' => Event::where('start_date', '>=', now())->count(),
                'past' => Event::where('start_date', '<', now())->count(),
            ],
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Admin/Events/Form', [
            'event' => null,
            'teachers' => $this->teachersPayload(),
            'isEdit' => false,
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'required|string',
            'event_topic' => 'nullable|string|max:255',
            'thumbnail' => 'nullable|image|max:2048',
            'location' => 'nullable|string|max:255',
            'google_maps_url' => ['nullable', 'string', 'max:2000', 'regex:/^https:\/\/www\.google\.com\/maps\/embed/i'],
            'type' => 'required|in:workshop,webinar,conference,meetup,seminar',
            'event_mode' => 'required|in:online,in-person',
            'start_date' => 'required|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'duration' => 'nullable|string|max:50',
            'presenter' => 'nullable|string|max:255',
            'max_attendees' => 'nullable|integer|min:1',
            'invitation_card_type' => 'nullable|in:text,image,pdf',
            'invitation_card_content' => 'nullable|string',
            'invitation_card_file' => 'nullable|file|max:5120',
            'workshop_details' => 'nullable|array',
            'workshop_details.instructor_type' => 'nullable|in:existing,custom',
            'workshop_details.instructor_id' => 'nullable|integer',
            'workshop_details.instructor_name' => 'nullable|string|max:255',
            'workshop_details.instructor_bio' => 'nullable|string',
            'workshop_details.completion_outcome' => 'nullable|string',
            'workshop_schedules' => 'nullable|array',
            'workshop_schedules.*.day' => 'required_with:workshop_schedules|string|max:50',
            'workshop_schedules.*.topics' => 'nullable|string',
            'workshop_schedules.*.description' => 'nullable|string',
        ]);

        // Validation: if in-person, google_maps_url is required
        if ($validated['event_mode'] === 'in-person' && empty($validated['google_maps_url'])) {
            return redirect()->back()->withErrors(['google_maps_url' => 'Google Maps URL is required for in-person events.'])->withInput();
        }

        $validated['slug'] = Str::slug($validated['title']);

        // Handle thumbnail upload (16:9 cover)
        if ($request->hasFile('thumbnail')) {
            $validated['thumbnail'] = $this->storeThumbnail($request->file('thumbnail'));
        }

        // Handle invitation card file upload
        if ($request->hasFile('invitation_card_file')) {
            $validated['invitation_card_file'] = $request->file('invitation_card_file')->store('invitations', 'public');
        }

        // Set default values
        $validated['registered_count'] = 0;

        // Process multiple presenters
        $allPresenters = [];

        // Existing teachers
        if ($request->has('presenters.existing')) {
            foreach ($request->presenters['existing'] as $teacherId) {
                $teacher = Teacher::with('user')->find($teacherId);
                if ($teacher && $teacher->user) {
                    $allPresenters[] = [
                        'type' => 'existing',
                        'id' => $teacher->id,
                        'name' => $teacher->user->name,
                        'email' => $teacher->user->email,
                        'specialization' => $teacher->specialization,
                    ];
                }
            }
        }

        // Custom presenters
        if ($request->has('presenters.custom')) {
            foreach ($request->presenters['custom'] as $index => $customPresenter) {
                if (!empty($customPresenter['name']) && !empty($customPresenter['email'])) {
                    $photoPath = null;
                    if ($request->hasFile("presenters.custom.{$index}.photo")) {
                        $photoPath = $request->file("presenters.custom.{$index}.photo")->store('instructors', 'public');
                    }

                    $allPresenters[] = [
                        'type' => 'custom',
                        'name' => $customPresenter['name'],
                        'email' => $customPresenter['email'],
                        'expertise' => $customPresenter['expertise'] ?? null,
                        'experience' => $customPresenter['experience'] ?? null,
                        'bio' => $customPresenter['bio'] ?? null,
                        'photo' => $photoPath,
                    ];
                }
            }
        }

        // Store presenters in workshop_details
        $validated['workshop_details'] = array_merge($validated['workshop_details'] ?? [], [
            'presenters' => $allPresenters,
        ]);

        // Store workshop time in workshop_details
        if ($request->filled('workshop_start_time') || $request->filled('workshop_end_time')) {
            $validated['workshop_details'] = array_merge($validated['workshop_details'] ?? [], [
                'workshop_time' => [
                    'start_time' => $request->workshop_start_time,
                    'end_time' => $request->workshop_end_time,
                ],
            ]);
        }

        // Store event time for ALL event types (workshop, webinar, conference, meetup)
        if ($request->filled('event_start_time') || $request->filled('event_end_time')) {
            $validated['workshop_details'] = array_merge($validated['workshop_details'] ?? [], [
                'event_time' => [
                    'start_time' => $request->event_start_time,
                    'end_time' => $request->event_end_time,
                ],
            ]);
        }

        // Store seminar details
        if ($request->filled('seminar_details')) {
            $validated['workshop_details'] = array_merge($validated['workshop_details'] ?? [], [
                'seminar_details' => $request->seminar_details,
            ]);
        }

        // Store what you will learn (array of items)
        if ($request->has('what_you_will_learn')) {
            $learningItems = array_filter($request->what_you_will_learn, function($item) {
                return !empty(trim($item));
            });
            if (!empty($learningItems)) {
                $validated['workshop_details'] = array_merge($validated['workshop_details'] ?? [], [
                    'what_you_will_learn' => array_values($learningItems),
                ]);
            }
        }

        // Store completion outcome
        if ($request->filled('workshop_completion_outcome')) {
            $validated['workshop_details'] = array_merge($validated['workshop_details'] ?? [], [
                'completion_outcome' => $request->workshop_completion_outcome,
            ]);
        }

        // Store event features in workshop_details
        if ($request->has('event_features')) {
            $validated['workshop_details'] = array_merge($validated['workshop_details'] ?? [], [
                'event_features' => $request->event_features,
            ]);
        }

        $event = Event::create($validated);

        // Handle workshop schedules
        if ($request->has('workshop_schedules') && $event->type === 'workshop') {
            foreach ($request->workshop_schedules as $schedule) {
                $event->workshopSchedules()->create($schedule);
            }
        }

        // Send email notification to instructor if enabled
        if ($request->boolean('notify_instructor')) {
            $this->sendInstructorNotification($event, $request);
        }

        return redirect()->route('admin.events.index')->with('success', 'رویداد با موفقیت ایجاد شد.');
    }

    /**
     * Store an uploaded image as a 16:9 cover (1280x720).
     * The image is center-cropped and resized using GD via Intervention Image,
     * then saved to the public disk under "covers".
     */
    private function storeThumbnail(\Illuminate\Http\UploadedFile $file): string
    {
        $image = \Intervention\Image\ImageManager::usingDriver(
            \Intervention\Image\Drivers\Gd\Driver::class
        )->decodePath($file->getRealPath());

        $image->cover(1280, 720);

        $filename = 'event-' . Str::uuid() . '.jpg';
        $path = 'covers/' . $filename;

        $directory = storage_path('app/public/covers');
        if (!is_dir($directory)) {
            mkdir($directory, 0755, true);
        }

        $image->save(storage_path('app/public/' . $path), quality: 85);

        return $path;
    }

    public function edit(Event $event): Response
    {
        $event->load('workshopSchedules');
        $event->loadCount([
            'registrations as actual_registered_count' => fn ($query) => $query->where('status', 'registered'),
        ]);

        return Inertia::render('Admin/Events/Form', [
            'event' => $this->eventPayload($event),
            'teachers' => $this->teachersPayload(),
            'isEdit' => true,
        ]);
    }

    private function teachersPayload()
    {
        return Teacher::with('user')->get()->map(fn (Teacher $teacher) => [
            'id' => $teacher->id,
            'name' => $teacher->user->name ?? 'Unknown',
            'email' => $teacher->user->email ?? '',
            'specialization' => $teacher->specialization,
        ])->values();
    }

    private function eventPayload(Event $event): array
    {
        $details = $event->workshop_details ?? [];
        $learningItems = $details['what_you_will_learn'] ?? [];

        if (!is_array($learningItems)) {
            $learningItems = filled($learningItems) ? [$learningItems] : [];
        }

        $presenters = collect($details['presenters'] ?? [])->map(function ($presenter) {
            if (($presenter['photo'] ?? null) && ($presenter['type'] ?? null) === 'custom') {
                $presenter['photo_url'] = asset('storage/' . $presenter['photo']);
            }

            return $presenter;
        })->values();

        return [
            'id' => $event->id,
            'title' => $event->title,
            'type' => $event->type,
            'event_mode' => $event->event_mode,
            'description' => $event->description,
            'event_topic' => $event->event_topic,
            'start_date_input' => $event->start_date?->format('Y-m-d\TH:i'),
            'end_date_input' => $event->end_date?->format('Y-m-d\TH:i'),
            'start_date' => $event->start_date?->toIso8601String(),
            'end_date' => $event->end_date?->toIso8601String(),
            'event_time' => $details['event_time'] ?? null,
            'duration' => $event->duration,
            'presenter' => $event->presenter,
            'location' => $event->location,
            'max_attendees' => $event->max_attendees,
            'google_maps_url' => $event->google_maps_url,
            'thumbnail_url' => $event->thumbnail ? asset('storage/' . $event->thumbnail) : null,
            'invitation_card_type' => $event->invitation_card_type,
            'invitation_card_content' => $event->invitation_card_content,
            'invitation_card_file_url' => $event->invitation_card_file ? asset('storage/' . $event->invitation_card_file) : null,
            'workshop_time' => $details['workshop_time'] ?? null,
            'completion_outcome' => $details['completion_outcome'] ?? '',
            'what_you_will_learn' => array_values($learningItems),
            'presenters' => $presenters,
            'event_features' => $details['event_features'] ?? [],
            'schedules' => $event->workshopSchedules->map(fn ($schedule) => [
                'day' => $schedule->day,
                'topics' => $schedule->topics,
                'description' => $schedule->description,
            ])->values(),
            'registered_count' => (int) $event->actual_registered_count,
            'status' => $event->status,
        ];
    }

    public function update(Request $request, Event $event)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'required|string',
            'event_topic' => 'nullable|string|max:255',
            'thumbnail' => 'nullable|image|max:2048',
            'location' => 'nullable|string|max:255',
            'google_maps_url' => ['nullable', 'string', 'max:2000', 'regex:/^https:\/\/www\.google\.com\/maps\/embed/i'],
            'type' => 'required|in:workshop,webinar,conference,meetup,seminar',
            'event_mode' => 'required|in:online,in-person',
            'start_date' => 'required|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'duration' => 'nullable|string|max:50',
            'presenter' => 'nullable|string|max:255',
            'max_attendees' => 'nullable|integer|min:1',
            'registered_count' => 'nullable|integer|min:0',
            'status' => 'required|in:active,closed,cancelled',
            'invitation_card_type' => 'nullable|in:text,image,pdf',
            'invitation_card_content' => 'nullable|string',
            'invitation_card_file' => 'nullable|file|max:5120',
            'workshop_details' => 'nullable|array',
            'workshop_details.instructor_type' => 'nullable|in:existing,custom',
            'workshop_details.instructor_id' => 'nullable|integer',
            'workshop_details.instructor_name' => 'nullable|string|max:255',
            'workshop_details.instructor_bio' => 'nullable|string',
            'workshop_details.completion_outcome' => 'nullable|string',
            'workshop_schedules' => 'nullable|array',
            'workshop_schedules.*.day' => 'required_with:workshop_schedules|string|max:50',
            'workshop_schedules.*.topics' => 'nullable|string',
            'workshop_schedules.*.description' => 'nullable|string',
            'workshop_start_time' => 'nullable',
            'workshop_end_time' => 'nullable',
            'workshop_completion_outcome' => 'nullable|string',
            'event_start_time' => 'nullable',
            'event_end_time' => 'nullable',
            'seminar_start_time' => 'nullable',
            'seminar_end_time' => 'nullable',
            'seminar_details' => 'nullable|string',
        ]);

        // Validation: if in-person, google_maps_url is required
        if ($validated['event_mode'] === 'in-person' && empty($validated['google_maps_url'])) {
            return redirect()->back()->withErrors(['google_maps_url' => 'Google Maps URL is required for in-person events.'])->withInput();
        }

        // Update slug if title changed
        if ($event->title !== $validated['title']) {
            $validated['slug'] = Str::slug($validated['title']);
        }

        // Handle thumbnail upload (16:9 cover). Only touch the column when a new
        // file actually arrives, otherwise the existing thumbnail is preserved.
        if ($request->hasFile('thumbnail')) {
            $newThumbnail = $this->storeThumbnail($request->file('thumbnail'));

            if ($event->thumbnail) {
                Storage::disk('public')->delete($event->thumbnail);
            }

            $validated['thumbnail'] = $newThumbnail;
        } else {
            unset($validated['thumbnail']);
        }

        // Handle invitation card file upload
        if ($request->hasFile('invitation_card_file')) {
            $validated['invitation_card_file'] = $request->file('invitation_card_file')->store('invitations', 'public');
        }

        // Handle custom presenter photo upload
        if ($request->hasFile('custom_presenter.photo')) {
            $validated['custom_presenter']['photo'] = $request->file('custom_presenter.photo')->store('instructors', 'public');
        }

        // Store event time in workshop_details
        if ($request->filled('event_start_time') || $request->filled('event_end_time')) {
            $validated['workshop_details'] = array_merge($validated['workshop_details'] ?? [], [
                'event_time' => [
                    'start_time' => $request->event_start_time,
                    'end_time' => $request->event_end_time,
                ],
            ]);
        }

        // Store presenter info in workshop_details
        if ($request->filled('presenter_id')) {
            $teacher = Teacher::find($request->presenter_id);
            $validated['workshop_details'] = array_merge($validated['workshop_details'] ?? [], [
                'presenter_type' => 'existing',
                'presenter_id' => $request->presenter_id,
                'presenter_name' => $teacher->name,
                'presenter_specialization' => $teacher->specialization,
            ]);
        } elseif ($request->filled('custom_presenter.name')) {
            $validated['workshop_details'] = array_merge($validated['workshop_details'] ?? [], [
                'presenter_type' => 'custom',
                'custom_presenter' => $validated['custom_presenter'] ?? [],
            ]);
        }

        // Store what you will learn (array of items)
        if ($request->has('what_you_will_learn')) {
            $learningItems = array_filter($request->what_you_will_learn, function($item) {
                return !empty(trim($item));
            });
            if (!empty($learningItems)) {
                $validated['workshop_details'] = array_merge($validated['workshop_details'] ?? [], [
                    'what_you_will_learn' => array_values($learningItems),
                ]);
            }
        }

        // Store completion outcome
        if ($request->filled('workshop_completion_outcome')) {
            $validated['workshop_details'] = array_merge($validated['workshop_details'] ?? [], [
                'completion_outcome' => $request->workshop_completion_outcome,
            ]);
        }

        $event->update($validated);

        // Handle workshop schedules - delete old and create new
        if ($request->has('workshop_schedules') && $event->type === 'workshop') {
            $event->workshopSchedules()->delete();
            foreach ($request->workshop_schedules as $schedule) {
                $event->workshopSchedules()->create($schedule);
            }
        }

        return redirect()->route('admin.events.index')->with('success', 'رویداد با موفقیت به‌روزرسانی شد.');
    }

    private function sendInstructorNotification(Event $event, Request $request)
    {
        // Get event features
        $eventFeatures = [];
        $featureLabels = [
            'certificate' => 'Certificate of Completion',
            'recording' => 'Recorded Sessions',
            'materials' => 'Digital Materials',
            'networking' => 'Networking Opportunity',
            'live' => 'Live Streaming',
            'qa' => 'Q&A Session',
        ];

        if ($request->has('event_features')) {
            foreach ($request->event_features as $feature) {
                if (isset($featureLabels[$feature])) {
                    $eventFeatures[] = $featureLabels[$feature];
                }
            }
        }

        // Send to existing teachers
        if ($request->has('presenters.existing')) {
            foreach ($request->presenters['existing'] as $teacherId) {
                $teacher = Teacher::with('user')->find($teacherId);
                if ($teacher && $teacher->user) {
                    $instructorEmail = $teacher->user->email;
                    $instructorName = $teacher->user->name;
                    $instructorType = 'existing';

                    Mail::to($instructorEmail)->send(new InstructorEventAssigned($event, $instructorName, $instructorType, $eventFeatures));
                }
            }
        }

        // Send to custom presenters
        if ($request->has('presenters.custom')) {
            foreach ($request->presenters['custom'] as $customPresenter) {
                if (!empty($customPresenter['email']) && !empty($customPresenter['name'])) {
                    $instructorEmail = $customPresenter['email'];
                    $instructorName = $customPresenter['name'];
                    $instructorType = 'custom';

                    Mail::to($instructorEmail)->send(new InstructorEventAssigned($event, $instructorName, $instructorType, $eventFeatures));
                }
            }
        }
    }

    public function destroy(Event $event)
    {
        // Delete thumbnail file if exists
        if ($event->thumbnail) {
            Storage::disk('public')->delete($event->thumbnail);
        }

        // Delete invitation card file if exists
        if ($event->invitation_card_file) {
            Storage::disk('public')->delete($event->invitation_card_file);
        }

        // Delete presenter photos from workshop_details
        if (isset($event->workshop_details['presenters'])) {
            foreach ($event->workshop_details['presenters'] as $presenter) {
                if (isset($presenter['photo']) && $presenter['photo']) {
                    Storage::disk('public')->delete($presenter['photo']);
                }
            }
        }

        // Delete related registrations
        $event->registrations()->delete();

        // Delete workshop schedules
        $event->workshopSchedules()->delete();

        // Delete the event
        $event->delete();

        return redirect()->route('admin.events.index')->with('success', 'رویداد و تمام اطلاعات مرتبط با آن حذف شد.');
    }

    /**
     * Download event registrations as PDF
     */
    public function downloadRegistrationsPdf(Event $event)
    {
        // Load registrations with user details
        $registrations = $event->registrations()
            ->with('user')
            ->where('status', 'registered')
            ->orderBy('created_at', 'desc')
            ->get();

        // Generate PDF
        $pdf = \PDF::loadView('admin.events.registrations-pdf', [
            'event' => $event,
            'registrations' => $registrations,
            'actualCount' => $registrations->count(),
            'generatedAt' => now()->format('F d, Y H:i:s'),
        ]);

        // Set PDF options
        $pdf->setPaper('A4', 'portrait');
        $pdf->setOptions([
            'defaultFont' => 'DejaVu Sans',
            'isHtml5ParserEnabled' => true,
            'isRemoteEnabled' => true,
        ]);

        $filename = 'event-registrations-' . $event->slug . '-' . now()->format('Y-m-d') . '.pdf';

        return $pdf->download($filename);
    }
}
