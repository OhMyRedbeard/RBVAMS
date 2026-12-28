<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Pirep;
use App\Services\PirepReviewer;
use DomainException;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class PirepController extends Controller
{
    public function index(Request $request): View
    {
        $status = (string) $request->query('status', 'all');

        $allowed = [
            'all',
            Pirep::STATUS_PENDING,
            Pirep::STATUS_APPROVED,
            Pirep::STATUS_REJECTED,
            Pirep::STATUS_IN_PROGRESS,
            Pirep::STATUS_CANCELLED,
        ];

        if (! in_array($status, $allowed, true)) {
            $status = 'all';
        }

        $grouped = Pirep::query()
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $counts = [
            'all' => (int) $grouped->sum(),
            Pirep::STATUS_PENDING => (int) ($grouped[Pirep::STATUS_PENDING] ?? 0),
            Pirep::STATUS_APPROVED => (int) ($grouped[Pirep::STATUS_APPROVED] ?? 0),
            Pirep::STATUS_REJECTED => (int) ($grouped[Pirep::STATUS_REJECTED] ?? 0),
            Pirep::STATUS_IN_PROGRESS => (int) ($grouped[Pirep::STATUS_IN_PROGRESS] ?? 0),
            Pirep::STATUS_CANCELLED => (int) ($grouped[Pirep::STATUS_CANCELLED] ?? 0),
        ];

        $pireps = Pirep::query()
            ->with(['departureAirport', 'arrivalAirport', 'airframeType', 'pilot'])
            ->when($status !== 'all', fn ($query) => $query->where('status', $status))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('admin::pireps.index', compact('pireps', 'counts', 'status'));
    }

    public function show(Pirep $pirep, PirepReviewer $reviewer): View
    {
        $pirep->load([
            'departureAirport',
            'arrivalAirport',
            'airframeType',
            'reviewer',
            'financeEntry',
            'pilot',
            'scheduleFare',
        ]);
        $pirep->loadCount('positions');

        $preview = $reviewer->preview($pirep);

        return view('admin::pireps.show', compact('pirep', 'preview'));
    }

    public function approve(Request $request, Pirep $pirep, PirepReviewer $reviewer): RedirectResponse
    {
        try {
            $result = $reviewer->approve($pirep, $request->user());
        } catch (DomainException $exception) {
            return redirect()->route('admin.pireps.show', $pirep)->with('error', $exception->getMessage());
        }

        $message = "PIREP {$pirep->reference} approved. "
            .($result['created'] ? 'Its city pair was added to the schedules. ' : 'Its city pair already had a schedule, so no duplicate was added. ')
            ."Fare class: {$result['fare_name']}. "
            .'Revenue recorded: '.money($result['revenue']).' ('.$result['category'].').';

        return redirect()->route('admin.pireps.show', $pirep)->with('success', $message);
    }

    public function reject(Request $request, Pirep $pirep, PirepReviewer $reviewer): RedirectResponse
    {
        $data = $request->validate([
            'admin_note' => ['nullable', 'string', 'max:1000'],
        ], [], [
            'admin_note' => 'review note',
        ]);

        try {
            $reviewer->reject($pirep, $request->user(), $data['admin_note'] ?? null);
        } catch (DomainException $exception) {
            return redirect()->route('admin.pireps.show', $pirep)->with('error', $exception->getMessage());
        }

        return redirect()->route('admin.pireps.show', $pirep)->with('success', "PIREP {$pirep->reference} was rejected. It did not change schedules or finances.");
    }
}
