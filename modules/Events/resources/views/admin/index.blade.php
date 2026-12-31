@extends('admin::layouts.app')

@section('title', 'Events')
@section('eyebrow', 'Events module')

@section('content')
    <div class="adm-page-head">
        <div>
            <p class="adm-breadcrumb"><a href="{{ route('admin.dashboard') }}">RBVAMS</a> <i class="bi bi-chevron-right" aria-hidden="true"></i> <a href="{{ route('admin.modules.index') }}">Modules</a> <i class="bi bi-chevron-right" aria-hidden="true"></i> Events</p>
            <h2>Events</h2>
            <p>Create fly-ins, group flights and community nights for your pilots. Published events appear on the public events page and in the navigation bar.</p>
        </div>
        <div class="adm-page-actions">
            <a class="btn adm-btn-outline" href="{{ route('events.index') }}" target="_blank" rel="noopener">
                <i class="bi bi-box-arrow-up-right" aria-hidden="true"></i> View public page
            </a>
            <a class="btn adm-btn-primary" href="{{ route('admin.events.create') }}">
                <i class="bi bi-plus-lg" aria-hidden="true"></i> Add event
            </a>
        </div>
    </div>

    <div class="adm-card">
        @if ($events->isEmpty())
            <div class="adm-empty py-5">
                <div class="adm-empty-icon"><i class="bi bi-calendar-event" aria-hidden="true"></i></div>
                <h3>No events yet</h3>
                <p>Create the first event so pilots have something to look forward to. You can save it as a draft until the details are final.</p>
                <a class="btn adm-btn-primary" href="{{ route('admin.events.create') }}">
                    <i class="bi bi-plus-lg" aria-hidden="true"></i> Add event
                </a>
            </div>
        @else
            <div class="adm-card-head">
                <div>
                    <h3 class="adm-card-title">All events</h3>
                    <p class="adm-card-sub">{{ $events->total() }} {{ \Illuminate\Support\Str::plural('event', $events->total()) }}, newest first.</p>
                </div>
            </div>
            <div class="adm-card-body">
                <div class="table-responsive">
                    <table class="table adm-table">
                        <thead>
                            <tr>
                                <th scope="col">Event</th>
                                <th scope="col">When (UTC)</th>
                                <th scope="col">Route / place</th>
                                <th scope="col">RSVPs</th>
                                <th scope="col">Status</th>
                                <th scope="col" class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($events as $event)
                                <tr>
                                    <td>
                                        <div class="adm-cell-title">{{ $event->title }}</div>
                                        <div class="adm-cell-sub">{{ \Illuminate\Support\Str::limit($event->summary ?: 'No summary', 70) }}</div>
                                    </td>
                                    <td class="text-nowrap">
                                        {{ $event->starts_at->format('M j, Y · H:i') }}
                                        @if ($event->ends_at)
                                            <div class="adm-cell-sub">Ends {{ $event->ends_at->format('M j, Y · H:i') }}</div>
                                        @endif
                                    </td>
                                    <td>
                                        @if ($event->hasRoute())
                                            <span class="adm-route">{{ $event->departureAirport?->icao }} <i class="bi bi-arrow-right" aria-hidden="true"></i> {{ $event->arrivalAirport?->icao }}</span>
                                        @endif
                                        @if ($event->airframeType)
                                            <div class="adm-cell-sub"><i class="bi bi-airplane-engines" aria-hidden="true"></i> {{ $event->airframeType->full_name }}</div>
                                        @endif
                                        <div class="adm-cell-sub">{{ $event->location ?: ($event->hasRoute() ? 'Route event' : 'No location set') }}</div>
                                    </td>
                                    <td class="text-nowrap">{{ $event->rsvps_count }} {{ \Illuminate\Support\Str::plural('pilot', $event->rsvps_count) }}</td>
                                    <td>
                                        @if ($event->is_published)
                                            <span class="adm-badge adm-badge-approved"><i class="bi bi-broadcast" aria-hidden="true"></i> Published</span>
                                        @else
                                            <span class="adm-badge adm-badge-neutral"><i class="bi bi-eye-slash" aria-hidden="true"></i> Draft</span>
                                        @endif
                                        @unless ($event->isUpcoming())
                                            <div class="adm-cell-sub mt-1">Finished</div>
                                        @endunless
                                    </td>
                                    <td class="text-end">
                                        <div class="adm-cell-actions justify-content-end">
                                            <a class="btn adm-btn-soft adm-btn-sm" href="{{ route('admin.events.edit', $event) }}"><i class="bi bi-pencil" aria-hidden="true"></i> Edit</a>
                                            <form method="POST" action="{{ route('admin.events.destroy', $event) }}" onsubmit="return confirm('Delete this event? RSVPs for it are removed too.');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn adm-btn-danger adm-btn-sm"><i class="bi bi-trash3" aria-hidden="true"></i> Delete</button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            @if ($events->hasPages())
                <div class="adm-pagination-wrap">
                    <span class="adm-pagination-info">Showing {{ $events->firstItem() }}–{{ $events->lastItem() }} of {{ $events->total() }} events</span>
                    {{ $events->links() }}
                </div>
            @endif
        @endif
    </div>
@endsection
