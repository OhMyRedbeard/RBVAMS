@extends('admin::layouts.app')

@section('title', 'Tours')
@section('eyebrow', 'Tours module')

@section('content')
    <div class="adm-page-head">
        <div>
            <p class="adm-breadcrumb"><a href="{{ route('admin.dashboard') }}">RBVAMS</a> <i class="bi bi-chevron-right" aria-hidden="true"></i> <a href="{{ route('admin.modules.index') }}">Modules</a> <i class="bi bi-chevron-right" aria-hidden="true"></i> Tours</p>
            <h2>Tours</h2>
            <p>Create multi-leg tours for your pilots. Each tour lists its legs in order and pilots can check their progress against their approved PIREPs.</p>
        </div>
        <div class="adm-page-actions">
            <a class="btn adm-btn-outline" href="{{ route('tours.index') }}" target="_blank" rel="noopener">
                <i class="bi bi-box-arrow-up-right" aria-hidden="true"></i> View public page
            </a>
            <a class="btn adm-btn-primary" href="{{ route('admin.tours.create') }}">
                <i class="bi bi-plus-lg" aria-hidden="true"></i> Add tour
            </a>
        </div>
    </div>

    <div class="adm-card">
        @if ($tours->isEmpty())
            <div class="adm-empty py-5">
                <div class="adm-empty-icon"><i class="bi bi-map" aria-hidden="true"></i></div>
                <h3>No tours yet</h3>
                <p>Build a tour from two or more airports and give pilots a goal to fly towards. A tour can have as few as one leg and as many as fifty.</p>
                <a class="btn adm-btn-primary" href="{{ route('admin.tours.create') }}">
                    <i class="bi bi-plus-lg" aria-hidden="true"></i> Add tour
                </a>
            </div>
        @else
            <div class="adm-card-head">
                <div>
                    <h3 class="adm-card-title">All tours</h3>
                    <p class="adm-card-sub">{{ $tours->total() }} {{ \Illuminate\Support\Str::plural('tour', $tours->total()) }}, featured first.</p>
                </div>
            </div>
            <div class="adm-card-body">
                <div class="table-responsive">
                    <table class="table adm-table">
                        <thead>
                            <tr>
                                <th scope="col">Tour</th>
                                <th scope="col">Legs</th>
                                <th scope="col">Difficulty</th>
                                <th scope="col">Status</th>
                                <th scope="col" class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($tours as $tour)
                                <tr>
                                    <td>
                                        <div class="adm-cell-title">
                                            {{ $tour->title }}
                                            @if ($tour->is_featured)
                                                <span class="adm-badge adm-badge-warning ms-1"><i class="bi bi-star-fill" aria-hidden="true"></i> Featured</span>
                                            @endif
                                        </div>
                                        <div class="adm-cell-sub">{{ \Illuminate\Support\Str::limit($tour->summary ?: 'No summary', 80) }}</div>
                                    </td>
                                    <td class="text-nowrap">{{ $tour->legs_count }} {{ \Illuminate\Support\Str::plural('leg', $tour->legs_count) }}</td>
                                    <td><span class="adm-badge adm-badge-neutral">{{ $tour->difficultyLabel() }}</span></td>
                                    <td>
                                        @if ($tour->is_active)
                                            <span class="adm-badge adm-badge-approved"><i class="bi bi-broadcast" aria-hidden="true"></i> Active</span>
                                        @else
                                            <span class="adm-badge adm-badge-neutral"><i class="bi bi-eye-slash" aria-hidden="true"></i> Hidden</span>
                                        @endif
                                    </td>
                                    <td class="text-end">
                                        <div class="adm-cell-actions justify-content-end">
                                            <a class="btn adm-btn-soft adm-btn-sm" href="{{ route('admin.tours.edit', $tour) }}"><i class="bi bi-pencil" aria-hidden="true"></i> Edit</a>
                                            <form method="POST" action="{{ route('admin.tours.destroy', $tour) }}" onsubmit="return confirm('Delete this tour and all of its legs?');">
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

            @if ($tours->hasPages())
                <div class="adm-pagination-wrap">
                    <span class="adm-pagination-info">Showing {{ $tours->firstItem() }}–{{ $tours->lastItem() }} of {{ $tours->total() }} tours</span>
                    {{ $tours->links() }}
                </div>
            @endif
        @endif
    </div>
@endsection
