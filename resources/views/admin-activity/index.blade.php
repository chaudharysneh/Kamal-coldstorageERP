@extends('layout.app')

@section('title', 'Track Activity')

@push('css')
    <style>
        .activity-filter-actions .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 65px;
            min-width: 0;
            height: 38px;
            min-height: 0;
            padding: 0;
        }
    </style>
@endpush

@section('content')
    <div class="content">
        <div class="page-header">
            <div class="page-title"><h4>Track Activity</h4></div>
        </div>

        @if ($errors->any())
            <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
        @endif

        <div class="card">
            <div class="card-body">
                <span class="text-muted">Current session</span>
                <strong class="ms-2">{{ session('admin_activity_session_name') }}</strong>
            </div>
        </div>

        <div class="card">
            <div class="card-body">
                <form method="get" action="{{ route('activity-log.index') }}" class="row g-2 align-items-end mb-3">
                    <div class="col-6 col-md">
                        <label class="form-label" for="activityBranch">Branch</label>
                        <select id="activityBranch" class="form-select" name="branch">
                            <option value="">All branches</option>
                            @foreach ($branches as $branch)
                                <option value="{{ $branch->branch_id }}" @selected(($filters['branch'] ?? null) == $branch->branch_id)>
                                    {{ $branch->name ?? 'Branch #' . $branch->branch_id }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-6 col-md">
                        <label class="form-label" for="activitySessionFilter">Session</label>
                        <select id="activitySessionFilter" class="form-select" name="session">
                            <option value="">All sessions</option>
                            @foreach ($sessions as $name)
                                <option @selected(($filters['session'] ?? null) === $name)>{{ $name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-6 col-md">
                        <label class="form-label" for="activityFrom">From</label>
                        <input type="date" id="activityFrom" class="form-control" name="from" value="{{ $filters['from'] ?? '' }}">
                    </div>
                    <div class="col-6 col-md">
                        <label class="form-label" for="activityTo">To</label>
                        <input type="date" id="activityTo" class="form-control" name="to" value="{{ $filters['to'] ?? '' }}">
                    </div>
                    <div class="col-auto d-flex align-items-center gap-1 activity-filter-actions">
                        <button class="btn btn-submit" type="submit">Filter</button>
                        <a href="{{ route('activity-log.index') }}" class="btn btn-outline-secondary">Clear</a>
                    </div>
                </form>

                <div class="table-responsive">
                    <table class="table align-middle">
                        <thead>
                            <tr><th>Time</th><th>Session</th><th>Device</th><th>IP Address</th><th>Branch</th><th>Action</th><th>Record</th><th>Changes</th></tr>
                        </thead>
                        <tbody>
                            @forelse ($activities as $activity)
                                <tr>
                                    <td class="text-nowrap">{{ \Illuminate\Support\Carbon::parse($activity->created_at)->format('d M Y, g:i:s a') }}</td>
                                    <td>{{ $activity->session_name }}</td>
                                    <td>{{ $activity->device_label ?? '—' }}</td>
                                    <td class="text-nowrap">{{ $activity->ip_address ?? '—' }}</td>
                                    <td>{{ $activity->branch_name ?? 'Branch #' . $activity->branch_id }}</td>
                                    <td>{{ $activity->action }}</td>
                                    <td>{{ $activity->record_type }} · {{ $activity->reference ?? '#' . $activity->record_id }}</td>
                                    <td>
                                        @forelse (json_decode($activity->changes ?? '{}', true) ?? [] as $field => $change)
                                            <div class="small">
                                                {{ ucfirst(str_replace('_', ' ', $field)) }}
                                                @if ($activity->action !== 'Added')
                                                    {{ $change['from'] ?? '—' }} →
                                                @endif
                                                {{ $change['to'] ?? '—' }}
                                            </div>
                                        @empty
                                            <span class="text-muted">—</span>
                                        @endforelse
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="8" class="text-center text-muted">No activity found.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                {{ $activities->links() }}
            </div>
        </div>
    </div>
@endsection

