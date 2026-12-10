@extends('layouts.admin')

@section('title', 'Event Wedding')

@section('content')
<div class="space-y-6">
    <header class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-stone-900">Event Wedding</h1>
            <p class="mt-1 text-sm text-stone-500">Kelola order wedding, leader divisi, dan persiapan acara dalam satu tempat.</p>
        </div>
        <a href="{{ route('orders.create', ['wedding' => 1]) }}" class="rounded-lg bg-orange-600 px-4 py-2 text-sm font-semibold text-white shadow-xs transition hover:bg-orange-700">
            + Buat Order Wedding
        </a>
    </header>

    <section class="grid grid-cols-1 gap-4 sm:grid-cols-3">
        <article class="rounded-xl border border-stone-200 bg-white p-4 shadow-xs">
            <p class="text-sm text-stone-500">Total order wedding</p>
            <p class="mt-1 text-2xl font-bold text-stone-900">{{ number_format($totalEvents) }}</p>
        </article>
        <article class="rounded-xl border border-stone-200 bg-white p-4 shadow-xs">
            <p class="text-sm text-stone-500">Acara mendatang</p>
            <p class="mt-1 text-2xl font-bold text-orange-700">{{ number_format($upcomingEvents) }}</p>
        </article>
        <article class="rounded-xl border border-stone-200 bg-white p-4 shadow-xs">
            <p class="text-sm text-stone-500">Persiapan belum selesai</p>
            <p class="mt-1 text-2xl font-bold text-amber-700">{{ number_format($incompleteTasks) }}</p>
        </article>
    </section>

    <section class="overflow-hidden rounded-xl border border-stone-200 bg-white shadow-xs">
        <div class="border-b border-stone-200 px-5 py-4">
            <h2 class="font-bold text-stone-900">Daftar acara</h2>
        </div>

        @if ($events->isEmpty())
            <div class="px-5 py-12 text-center">
                <h3 class="font-semibold text-stone-800">Belum ada order wedding</h3>
                <p class="mt-1 text-sm text-stone-500">Buat order pertama untuk mulai mengatur tim dan persiapan acara.</p>
                <a href="{{ route('orders.create', ['wedding' => 1]) }}" class="mt-4 inline-flex rounded-lg bg-orange-600 px-4 py-2 text-sm font-semibold text-white hover:bg-orange-700">
                    Buat Order Wedding
                </a>
            </div>
        @else
            <div class="divide-y divide-stone-100">
                @foreach ($events as $event)
                    <a href="{{ route('weddings.show', $event) }}" class="block px-5 py-4 transition hover:bg-stone-50">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div>
                                <h3 class="font-semibold text-stone-900">{{ $event->bride_name }} &amp; {{ $event->groom_name }}</h3>
                                <p class="mt-1 text-sm text-stone-600">{{ $event->order->customer->name }} · {{ $event->order->order_number }}</p>
                            </div>
                            <span class="rounded-full bg-stone-100 px-2.5 py-1 text-xs font-semibold text-stone-700">
                                {{ \App\Models\Order::STATUSES[$event->order->status] ?? ucfirst($event->order->status) }}
                            </span>
                        </div>
                        <div class="mt-3 flex flex-wrap gap-x-5 gap-y-2 text-xs text-stone-500">
                            <span>{{ $event->order->event_date->format('d M Y') }}</span>
                            <span>{{ $event->order->event_location }}</span>
                            <span>{{ $event->divisions_count }} leader divisi</span>
                            <span>{{ $event->incomplete_tasks_count }} persiapan belum selesai</span>
                        </div>
                    </a>
                @endforeach
            </div>
            <div class="border-t border-stone-200 px-5 py-4">
                {{ $events->links() }}
            </div>
        @endif
    </section>
</div>
@endsection
