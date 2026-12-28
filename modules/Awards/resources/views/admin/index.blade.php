@extends('admin::layouts.app')

@section('title', 'Awards')
@section('eyebrow', 'Awards module')

@section('content')
    <div class="adm-page-head">
        <div>
            <p class="adm-breadcrumb"><a href="{{ route('admin.dashboard') }}">RBVAMS</a> <i class="bi bi-chevron-right" aria-hidden="true"></i> <a href="{{ route('admin.modules.index') }}">Modules</a> <i class="bi bi-chevron-right" aria-hidden="true"></i> Awards</p>
            <h2>Awards</h2>
            <p>Create milestones that pilots earn automatically from approved PIREPs. Choose how many flights, hours or nautical miles unlock each award.</p>
        </div>
        <div class="adm-page-actions">
            <a class="btn adm-btn-outline" href="{{ route('awards.index') }}" target="_blank" rel="noopener">
                <i class="bi bi-box-arrow-up-right" aria-hidden="true"></i> View public page
            </a>
            <a class="btn adm-btn-primary" href="{{ route('admin.awards.create') }}">
                <i class="bi bi-plus-lg" aria-hidden="true"></i> Add award
            </a>
        </div>
    </div>

    <div class="adm-card">
        @if ($awards->isEmpty())
            <div class="adm-empty py-5">
                <div class="adm-empty-icon"><i class="bi bi-trophy" aria-hidden="true"></i></div>
                <h3>No awards yet</h3>
                <p>Create your first award, such as a badge for a pilot's first approved flight or for reaching 100 hours. Pilots can then check their progress on the public awards page.</p>
                <a class="btn adm-btn-primary" href="{{ route('admin.awards.create') }}">
                    <i class="bi bi-plus-lg" aria-hidden="true"></i> Add award
                </a>
            </div>
        @else
            <div class="adm-card-head">
                <div>
                    <h3 class="adm-card-title">All awards</h3>
                    <p class="adm-card-sub">{{ $awards->total() }} {{ \Illuminate\Support\Str::plural('award', $awards->total()) }}, in display order.</p>
                </div>
            </div>
            <div class="adm-card-body">
                <div class="table-responsive">
                    <table class="table adm-table">
                        <thead>
                            <tr>
                                <th scope="col">Award</th>
                                <th scope="col">Criteria</th>
                                <th scope="col">Threshold</th>
                                <th scope="col">Order</th>
                                <th scope="col">Status</th>
                                <th scope="col" class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($awards as $award)
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center gap-2">
                                            <span class="adm-award-icon" aria-hidden="true"><i class="bi {{ $award->iconClass() }}"></i></span>
                                            <div>
                                                <div class="adm-cell-title">{{ $award->title }}</div>
                                                <div class="adm-cell-sub">{{ \Illuminate\Support\Str::limit($award->description ?: 'No description', 70) }}</div>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="text-nowrap">{{ $award->criteriaLabel() }}</td>
                                    <td class="text-nowrap"><strong>{{ number_format((int) $award->threshold) }}</strong></td>
                                    <td>{{ $award->sort_order }}</td>
                                    <td>
                                        @if ($award->is_active)
                                            <span class="adm-badge adm-badge-approved"><i class="bi bi-broadcast" aria-hidden="true"></i> Active</span>
                                        @else
                                            <span class="adm-badge adm-badge-neutral"><i class="bi bi-eye-slash" aria-hidden="true"></i> Hidden</span>
                                        @endif
                                    </td>
                                    <td class="text-end">
                                        <div class="adm-cell-actions justify-content-end">
                                            <a class="btn adm-btn-soft adm-btn-sm" href="{{ route('admin.awards.edit', $award) }}"><i class="bi bi-pencil" aria-hidden="true"></i> Edit</a>
                                            <form method="POST" action="{{ route('admin.awards.destroy', $award) }}" onsubmit="return confirm('Delete this award? Pilots will no longer see it.');">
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

            @if ($awards->hasPages())
                <div class="adm-pagination-wrap">
                    <span class="adm-pagination-info">Showing {{ $awards->firstItem() }}–{{ $awards->lastItem() }} of {{ $awards->total() }} awards</span>
                    {{ $awards->links() }}
                </div>
            @endif
        @endif
    </div>
@endsection
