<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\ContactReplyMail;
use App\Models\ContactMessage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Inertia\Inertia;
use Inertia\Response;

class AdminContactMessageController extends Controller
{
    private const STATUSES = ['new', 'read', 'replied'];

    private const CATEGORIES = [
        'bug_report' => 'گزارش باگ',
        'system_issue' => 'مشکل سیستم',
        'partnership' => 'همکاری',
        'course_inquiry' => 'سوال درباره دوره',
        'account_help' => 'کمک حساب کاربری',
        'billing' => 'مالی و پرداخت',
        'general' => 'عمومی',
        'other' => 'سایر',
    ];

    /**
     * Display the contact messages inbox.
     */
    public function index(Request $request): Response
    {
        $query = ContactMessage::query();

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('company_name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('subject', 'like', "%{$search}%")
                    ->orWhere('message', 'like', "%{$search}%");
            });
        }

        if ($request->input('status') === 'new') {
            $query->where(fn ($q) => $q->where('status', 'new')->orWhereNull('status'));
        } elseif (in_array($request->input('status'), self::STATUSES, true)) {
            $query->where('status', $request->input('status'));
        }

        if (array_key_exists((string) $request->input('category'), self::CATEGORIES)) {
            $query->where('category', $request->input('category'));
        }

        if (in_array($request->input('priority'), ['normal', 'high'], true)) {
            $query->where('priority', $request->input('priority'));
        }

        $messages = $query->latest()->paginate(15)->withQueryString()->through(fn (ContactMessage $message) => [
            'id' => $message->id,
            'name' => $message->name,
            'company_name' => $message->company_name,
            'email' => $message->email,
            'phone' => $message->phone,
            'category' => $message->category,
            'category_label' => self::CATEGORIES[$message->category] ?? $message->category,
            'priority' => $message->priority,
            'subject' => $message->subject,
            'message' => $message->message,
            'status' => $message->status ?? 'new',
            'admin_reply' => $message->admin_reply,
            'replied_at' => $message->replied_at?->format('Y-m-d H:i'),
            'created_at' => $message->created_at?->format('Y-m-d H:i'),
        ]);

        return Inertia::render('Admin/Communications/ContactMessages', [
            'messages' => $messages,
            'categories' => collect(self::CATEGORIES)->map(fn ($label, $value) => [
                'value' => $value,
                'label' => $label,
            ])->values(),
            'summary' => [
                'total' => ContactMessage::count(),
                'new' => ContactMessage::where('status', 'new')->orWhereNull('status')->count(),
                'replied' => ContactMessage::where('status', 'replied')->count(),
                'high_priority' => ContactMessage::where('priority', 'high')->count(),
            ],
            'filters' => $request->only(['search', 'status', 'category', 'priority']),
        ]);
    }

    /**
     * Mark a message as read when the admin opens it.
     */
    public function markRead(ContactMessage $contactMessage)
    {
        if (($contactMessage->status ?? 'new') === 'new') {
            $contactMessage->update(['status' => 'read']);
        }

        return back();
    }

    /**
     * Store the admin reply and email it to the sender.
     */
    public function reply(Request $request, ContactMessage $contactMessage)
    {
        $validated = $request->validate([
            'admin_reply' => 'required|string|max:10000',
        ]);

        $contactMessage->update([
            'admin_reply' => $validated['admin_reply'],
            'replied_at' => now(),
            'status' => 'replied',
        ]);

        try {
            Mail::to($contactMessage->email)->send(new ContactReplyMail($contactMessage));
        } catch (\Throwable $exception) {
            report($exception);

            return back()->with('info', 'پاسخ در سیستم ذخیره شد، اما ارسال ایمیل با خطا مواجه شد.');
        }

        return back()->with('success', "پاسخ شما برای «{$contactMessage->name}» ارسال شد.");
    }

    /**
     * Delete a contact message.
     */
    public function destroy(ContactMessage $contactMessage)
    {
        $subject = $contactMessage->subject;
        $contactMessage->delete();

        return back()->with('success', "پیام «{$subject}» حذف شد.");
    }
}
