@extends('admin::layouts.app')

@section('title', 'Destination of the Month')
@section('eyebrow', 'Destinations module')

@section('content')
    <div class="adm-page-head">
        <div>
            <p class="adm-breadcrumb"><a href="{{ route('admin.dashboard') }}">RBVAMS</a> <i class="bi bi-chevron-right" aria-hidden="true"></i> <a href="{{ route('admin.modules.index') }}">Modules</a> <i class="bi bi-chevron-right" aria-hidden="true"></i> Destination of the Month</p>
            <h2>Destination of the Month</h2>
            <p>Choose one destination for each month. Pilots complete a month by landing there with an approved PIREP during that month, and landing at every destination in a calendar year earns the annual award.</p>
        </div>
        <div class="adm-page-actions">
            <a class="btn adm-btn-outline" href="{{ route('destinations.index') }}" target="_blank" rel="noopener">
                <i class="bi bi-box-arrow-up-right" aria-hidden="true"></i> View public page
            </a>
            <a class="btn adm-btn-primary" href="{{ route('admin.destinations.create') }}">
                <i class="bi bi-plus-lg" aria-hidden="true"></i> Add destination
            </a>
        </div>
    </div>

    <div class="adm-card">
        @if ($destinations->isEmpty())
            <div class="adm-empty py-5">
                <div class="adm-empty-icon"><i class="bi bi-geo-alt" aria-hidden="true"></i></div>
                <h3>No destinations yet</h3>
                <p>Choose an airport and a month to publish your first destination of the month. Pilots can then see that month on the public destinations page and track their landings toward the annual award.</p>
                <a class="btn adm-btn-primary" href="{{ route('admin.destinations.create') }}">
                    <i class="bi bi-plus-lg" aria-hidden="true"></i> Add destination
                </a>
            </div>
        @else
            <div class="adm-card-head">
                <div>
                    <h3 class="adm-card-title">Monthly destinations</h3>
                    <p class="adm-card-sub">{{ $destinations->total() }} {{ \Illuminate\Support\Str::plural('destination', $destinations->total()) }}, newest year first. Each calendar month can hold one destination.</p>
                </div>
            </div>
            <div class="adm-card-body">
                <div class="table-responsive">
                    <table class="table adm-table">
                        <thead>
                            <tr>
                                <th scope="col">Month</th>
                                <th scope="col">Destination</th>
                                <th scope="col">Note</th>
                                <th scope="col">Status</th>
                                <th scope="col" class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($destinations as $destination)
                                <tr>
                                    <td class="text-nowrap">
                                        <div class="adm-cell-title">{{ $destination->monthLabel() }}</div>
                                    </td>
                                    <td>
                                        <div class="d-flex align-items-center gap-2">
                                            <span class="adm-award-icon" aria-hidden="true"><i class="bi bi-geo-alt-fill"></i></span>
                                            <div>
                                                <div class="adm-cell-title">{{ $destination->airport?->icao ?? '—' }}</div>
                                                <div class="adm-cell-sub">{{ $destination->airport?->name }}</div>
                                            </div>
                                        </div>
                                    </td>
                                    <td>{{ \Illuminate\Support\Str::limit($destination->note ?: '—', 70) }}</td>
                                    <td class="text-nowrap">
                                        @if ($destination->isCurrentMonth())
                                            <span class="adm-badge adm-badge-approved"><i class="bi bi-broadcast" aria-hidden="true"></i> This month</span>
                                        @elseif ($destination->isPast())
                                            <span class="adm-badge adm-badge-neutral"><i class="bi bi-clock-history" aria-hidden="true"></i> Past</span>
                                        @else
                                            <span class="adm-badge adm-badge-warning"><i class="bi bi-calendar-event" aria-hidden="true"></i> Upcoming</span>
                                        @endif
                                    </td>
                                    <td class="text-end">
                                        <div class="adm-cell-actions justify-content-end">
                                            <a class="btn adm-btn-soft adm-btn-sm" href="{{ route('admin.destinations.edit', $destination) }}"><i class="bi bi-pencil" aria-hidden="true"></i> Edit</a>
                                            <form method="POST" action="{{ route('admin.destinations.destroy', $destination) }}" onsubmit="return confirm('Delete the {{ $destination->monthLabel() }} destination? Pilots will no longer see it.');">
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

            @if ($destinations->hasPages())
                <div class="adm-pagination-wrap">
                    <span class="adm-pagination-info">Showing {{ $destinations->firstItem() }}–{{ $destinations->lastItem() }} of {{ $destinations->total() }} destinations</span>
                    {{ $destinations->links() }}
                </div>
            @endif
        @endif
    </div>
@endsection
