<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\WeddingEvent;
use App\Models\WeddingInventoryItem;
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
            'divisions' => fn ($query) => $query->with('user:id,name,division_name,email')->orderBy('name'),
            'tasks.division',
            'inventoryItems.division',
        ]);
        $weddingEvent->order->loadSum('payments', 'amount');

        $divisionAccounts = User::query()
            ->where('role', User::ROLE_DIVISION)
            ->where('is_active', true)
            ->orderBy('division_name')
            ->orderBy('name')
            ->get(['id', 'name', 'division_name', 'email']);

        return view('weddings.show', [
            'weddingEvent' => $weddingEvent,
            'taskStatuses' => WeddingTask::STATUSES,
            'inventoryReturnStatuses' => WeddingInventoryItem::RETURN_STATUSES,
            'divisionAccounts' => $divisionAccounts,
        ]);
    }

    public function update(Request $request, WeddingEvent $weddingEvent): RedirectResponse
    {
        $validated = $request->validate([
            'bride_name' => ['required', 'string', 'max:100'],
            'groom_name' => ['required', 'string', 'max:100'],
            'loading_schedule' => ['nullable', 'string', 'max:100'],
        ]);

        $weddingEvent->update($validated);

        return redirect()->route('weddings.show', $weddingEvent)
            ->with('success', 'Informasi pasangan berhasil diperbarui.');
    }
}
