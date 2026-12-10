<?php

namespace App\Http\Controllers;

use App\Models\WeddingEvent;
use App\Models\WeddingTask;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class WeddingController extends Controller
{
    public function index(): View
    {
        $events = WeddingEvent::query()
            ->join('orders', 'orders.id', '=', 'wedding_events.order_id')
            ->select('wedding_events.*')
            ->with('order.customer')
            ->withCount('divisions')
            ->withCount([
                'tasks as incomplete_tasks_count' => fn (Builder $query): Builder => $query
                    ->where('status', '!=', WeddingTask::STATUS_COMPLETED),
            ])
            ->orderBy('orders.event_date')
            ->paginate(15);

        return view('weddings.index', [
            'events' => $events,
            'totalEvents' => WeddingEvent::count(),
            'upcomingEvents' => WeddingEvent::whereHas('order', fn (Builder $query): Builder => $query
                ->whereDate('event_date', '>=', today())
                ->whereNotIn('status', ['selesai', 'dibatalkan']))
                ->count(),
            'incompleteTasks' => WeddingTask::where('status', '!=', WeddingTask::STATUS_COMPLETED)->count(),
        ]);
    }

    public function show(WeddingEvent $weddingEvent): View
    {
        $weddingEvent->load([
            'order.customer',
            'order.items',
            'divisions' => fn ($query) => $query->orderBy('name'),
            'tasks.division',
        ]);
        $weddingEvent->order->loadSum('payments', 'amount');

        return view('weddings.show', [
            'weddingEvent' => $weddingEvent,
            'taskStatuses' => WeddingTask::STATUSES,
        ]);
    }

    public function update(Request $request, WeddingEvent $weddingEvent): RedirectResponse
    {
        $validated = $request->validate([
            'bride_name' => ['required', 'string', 'max:100'],
            'groom_name' => ['required', 'string', 'max:100'],
        ]);

        $weddingEvent->update($validated);

        return redirect()->route('weddings.show', $weddingEvent)
            ->with('success', 'Informasi pasangan berhasil diperbarui.');
    }
}
