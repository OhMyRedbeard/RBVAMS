@extends('admin::layouts.app')

@section('title', 'Administrators')
@section('eyebrow', 'System')

@section('content')
    <div class="adm-page-head">
        <div>
            <p class="adm-breadcrumb"><a href="{{ route('admin.dashboard') }}">RBVAMS</a> <i class="bi bi-chevron-right" aria-hidden="true"></i> Administrators</p>
            <h2>Administrators</h2>
            <p>Administrator accounts are pilot accounts with admin access. Each administrator signs in once and uses the same email and password for the admin panel, flight bookings, PIREPs and WingACARS.</p>
        </div>
        <div class="adm-page-actions">
            <a class="btn adm-btn-primary" href="{{ route('admin.admins.create') }}">
                <i class="bi bi-plus-lg" aria-hidden="true"></i> Add administrator
            </a>
        </div>
    </div>

    <div class="adm-card">
        <div class="adm-card-head">
            <div>
                <h3 class="adm-card-title">Admin accounts</h3>
                <p class="adm-card-sub">{{ $admins->count() }} {{ \Illuminate\Support\Str::plural('administrator', $admins->count()) }} can sign in.</p>
            </div>
        </div>
        <div class="adm-card-body">
            <div class="table-responsive">
                <table class="table adm-table">
                    <thead>
                        <tr>
                            <th scope="col">Name</th>
                            <th scope="col">Email</th>
                            <th scope="col">Added</th>
                            <th scope="col" class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($admins as $admin)
                            <tr>
                                <td>
                                    <div class="adm-entity">
                                        <span class="adm-avatar-sm">{{ mb_strtoupper(mb_substr($admin->name, 0, 1)) }}</span>
                                        <div>
                                            <div class="adm-cell-title">{{ $admin->name }}</div>
                                            @if ($admin->is(auth()->user()))
                                                <div class="adm-cell-sub">That is you</div>
                                            @endif
                                        </div>
                                    </div>
                                </td>
                                <td>{{ $admin->email }}</td>
                                <td class="text-nowrap">{{ $admin->created_at->format('M j, Y') }}</td>
                                <td>
                                    <div class="adm-cell-actions">
                                        <a class="btn adm-btn-soft adm-btn-sm" href="{{ route('admin.admins.edit', $admin) }}"><i class="bi bi-pencil" aria-hidden="true"></i> Edit</a>
                                        @if ($admin->is(auth()->user()))
                                            <span class="adm-badge adm-badge-neutral">Current account</span>
                                        @else
                                            <form method="POST" action="{{ route('admin.admins.destroy', $admin) }}" onsubmit="return confirm('Remove administrator access from {{ $admin->name }}? The account stays active as a pilot account.');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn adm-btn-danger adm-btn-sm"><i class="bi bi-person-dash" aria-hidden="true"></i> Remove admin access</button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
