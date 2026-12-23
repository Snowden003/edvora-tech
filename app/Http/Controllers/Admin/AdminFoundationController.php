<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Donation;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AdminFoundationController extends Controller
{
    private const STATUSES = ['completed', 'pending', 'failed'];

    /**
     * Display the foundation / donations management page.
     */
    public function index(Request $request): Response
    {
        $query = Donation::query();

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhere('message', 'like', "%{$search}%");
            });
        }

        if (in_array($request->input('status'), self::STATUSES, true)) {
            $query->where('status', $request->input('status'));
        }

        if ($from = $request->input('from')) {
            $query->whereDate('donated_at', '>=', $from);
        }

        if ($to = $request->input('to')) {
            $query->whereDate('donated_at', '<=', $to);
        }

        $donations = $query->orderByDesc('donated_at')->paginate(15)->withQueryString()->through(fn (Donation $donation) => [
            'id' => $donation->id,
            'name' => $donation->name,
            'email' => $donation->email,
            'phone' => $donation->phone,
            'amount' => (float) $donation->amount,
            'message' => $donation->message,
            'show_name' => (bool) $donation->show_name,
            'status' => $donation->status,
            'donated_at' => $donation->donated_at?->format('Y-m-d H:i'),
        ]);

        $completed = Donation::where('status', 'completed');

        $summary = [
            'total_raised' => (float) (clone $completed)->sum('amount'),
            'total_donations' => Donation::count(),
            'supporters' => (clone $completed)->distinct('email')->count('email'),
            'pending' => Donation::where('status', 'pending')->count(),
            'this_month' => (float) Donation::where('status', 'completed')
                ->where('donated_at', '>=', now()->startOfMonth())
                ->sum('amount'),
        ];

        // Monthly chart for the last 6 months.
        $monthlyDonations = Donation::where('status', 'completed')
            ->where('donated_at', '>=', now()->subMonths(5)->startOfMonth())
            ->selectRaw('DATE_FORMAT(donated_at, "%Y-%m") as month, SUM(amount) as total')
            ->groupBy('month')
            ->orderBy('month')
            ->get();

        $chart = [];
        for ($i = 5; $i >= 0; $i--) {
            $month = now()->subMonths($i);
            $monthKey = $month->format('Y-m');
            $monthTotal = $monthlyDonations->firstWhere('month', $monthKey);
            $chart[] = [
                'label' => $month->format('M Y'),
                'total' => $monthTotal ? (float) $monthTotal->total : 0,
            ];
        }

        return Inertia::render('Admin/Resources/Foundation', [
            'donations' => $donations,
            'summary' => $summary,
            'chart' => $chart,
            'filters' => $request->only(['search', 'status', 'from', 'to']),
        ]);
    }

    /**
     * Record a manual donation (bank transfer, cash, etc.).
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255',
            'phone' => 'nullable|string|max:50',
            'amount' => 'required|numeric|min:1',
            'message' => 'nullable|string|max:2000',
            'show_name' => 'boolean',
            'status' => 'required|in:'.implode(',', self::STATUSES),
            'donated_at' => 'nullable|date',
        ]);

        $validated['show_name'] = $request->boolean('show_name', true);
        $validated['donated_at'] = $validated['donated_at'] ?? now();

        $donation = Donation::create($validated);

        return back()->with('success', "کمک مالی «{$donation->name}» با موفقیت ثبت شد.");
    }

    /**
     * Change the payment status of a donation.
     */
    public function updateStatus(Request $request, Donation $donation)
    {
        $validated = $request->validate([
            'status' => 'required|in:'.implode(',', self::STATUSES),
        ]);

        $donation->update(['status' => $validated['status']]);

        return back()->with('success', "وضعیت کمک مالی «{$donation->name}» به‌روزرسانی شد.");
    }

    /**
     * Delete a donation record.
     */
    public function destroy(Donation $donation)
    {
        $name = $donation->name;
        $donation->delete();

        return back()->with('success', "رکورد کمک مالی «{$name}» حذف شد.");
    }
}
