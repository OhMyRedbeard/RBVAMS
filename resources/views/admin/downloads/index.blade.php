@extends('admin::layouts.app')

@section('title', 'Downloads')
@section('eyebrow', 'Content')

@section('content')
    <div class="adm-page-head">
        <div>
            <p class="adm-breadcrumb"><a href="{{ route('admin.dashboard') }}">RBVAMS</a> <i class="bi bi-chevron-right" aria-hidden="true"></i> Downloads</p>
            <h2>Downloads</h2>
            <p>Manage the livery links shown on the public downloads page. The custom ACARS client is deferred: the public page shows it as “In development” and no ACARS link is managed yet.</p>
        </div>
        <div class="adm-page-actions">
            <a class="btn adm-btn-outline" href="{{ route('downloads.index') }}" target="_blank" rel="noopener">
                <i class="bi bi-box-arrow-up-right" aria-hidden="true"></i> View public page
            </a>
            <a class="btn adm-btn-primary" href="{{ route('admin.downloads.create') }}">
                <i class="bi bi-plus-lg" aria-hidden="true"></i> Add livery link
            </a>
        </div>
    </div>

    @if ($liveries->isEmpty())
        <div class="adm-card">
            <div class="adm-empty py-5">
                <div class="adm-empty-icon"><i class="bi bi-palette" aria-hidden="true"></i></div>
                <h3>No livery links yet</h3>
                <p>Add a link to a livery file or download page. It will appear on the public downloads page for the whole crew.</p>
                <a class="btn adm-btn-primary adm-btn-sm" href="{{ route('admin.downloads.create') }}"><i class="bi bi-plus-lg" aria-hidden="true"></i> Add the first livery link</a>
            </div>
        </div>
    @else
        <div class="adm-card">
            <div class="adm-card-head">
                <div>
                    <h3 class="adm-card-title">Livery links</h3>
                    <p class="adm-card-sub">{{ $liveries->total() }} {{ \Illuminate\Support\Str::plural('link', $liveries->total()) }} on the public downloads page.</p>
                </div>
            </div>
            <div class="adm-card-body">
                <div class="table-responsive">
                    <table class="table adm-table">
                        <thead>
                            <tr>
                                <th scope="col">Livery</th>
                                <th scope="col">Airframe</th>
                                <th scope="col">Version</th>
                                <th scope="col">Download link</th>
                                <th scope="col" class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($liveries as $livery)
                                <tr>
                                    <td>
                                        <div class="adm-entity">
                                            <span class="adm-entity-icon adm-entity-icon-accent"><i class="bi bi-palette-fill" aria-hidden="true"></i></span>
                                            <div>
                                                <div class="adm-cell-title">{{ $livery->title }}</div>
                                                @if ($livery->description)
                                                    <div class="adm-cell-sub">{{ \Illuminate\Support\Str::limit($livery->description, 90) }}</div>
                                                @endif
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        @if ($livery->airframeType)
                                            <div class="adm-cell-title">{{ $livery->airframeType->icao_code }}</div>
                                            <div class="adm-cell-sub">{{ $livery->airframeType->manufacturer }} {{ $livery->airframeType->name }}</div>
                                        @else
                                            <span class="adm-badge adm-badge-neutral">All airframes</span>
                                        @endif
                                    </td>
                                    <td class="text-nowrap">{{ $livery->version ? 'v'.$livery->version : '—' }}</td>
                                    <td>
                                        <a class="adm-card-link" href="{{ $livery->url }}" target="_blank" rel="noopener noreferrer">
                                            {{ \Illuminate\Support\Str::limit(preg_replace('#^https?://(www\.)?#', '', $livery->url), 40) }} <i class="bi bi-box-arrow-up-right" aria-hidden="true"></i>
                                        </a>
                                    </td>
                                    <td>
                                        <div class="adm-cell-actions">
                                            <a class="btn adm-btn-soft adm-btn-sm" href="{{ route('admin.downloads.edit', $livery) }}"><i class="bi bi-pencil" aria-hidden="true"></i> Edit</a>
                                            <form method="POST" action="{{ route('admin.downloads.destroy', $livery) }}" onsubmit="return confirm('Remove this livery link from the downloads page?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn adm-btn-danger adm-btn-sm"><i class="bi bi-trash3" aria-hidden="true"></i> Remove</button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="adm-pagination-wrap">
                <span class="adm-pagination-info">Showing {{ $liveries->firstItem() }}–{{ $liveries->lastItem() }} of {{ $liveries->total() }}</span>
                @if ($liveries->hasPages())
                    {{ $liveries->links() }}
                @endif
            </div>
        </div>
    @endif

    <div class="adm-decision-box mt-3">
        <i class="bi bi-hourglass-split me-1" aria-hidden="true"></i>
        <strong>ACARS client:</strong> deferred by request. The public downloads page shows a clearly marked “In development” panel with no link.
    </div>
@endsection
