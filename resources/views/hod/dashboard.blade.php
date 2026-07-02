@extends('layouts.app')

@section('title', 'HOD Dashboard — SIDMS-PRO v2')

@section('content')
<div class="min-h-screen bg-gray-950 text-gray-100 p-6">

    <div class="flex items-center justify-between mb-8">
        <div>
            <h1 class="text-3xl font-bold text-white">🏛️ HOD Dashboard</h1>
            <p class="text-gray-400 mt-1">
                {{ auth()->user()->departmentModel?->name ?? 'Department' }} — Head of Department
            </p>
        </div>
        <div class="text-right text-sm text-gray-400">
            <div class="text-white font-semibold">{{ auth()->user()->full_name }}</div>
            <div>{{ now()->format('D, d M Y H:i') }}</div>
        </div>
    </div>

    {{-- Stats --}}
    <div class="grid grid-cols-2 md:grid-cols-3 gap-4 mb-8">
        @foreach([
            ['👥 Staff', $stats['staff_count']],
            ['📊 Pending Readings', $stats['pending_readings']],
            ['🚨 Open Incidents', $stats['open_incidents']],
            ['📄 Pending Docs', $stats['pending_docs']],
            ['⏳ Pending Approvals', $stats['pending_workflows']],
            ['📅 This Month Readings', $stats['this_month_readings']],
        ] as [$label, $value])
        <div class="bg-gray-800 rounded-xl p-4 border border-gray-700">
            <div class="text-2xl font-bold text-white">{{ $value }}</div>
            <div class="text-sm text-gray-400 mt-1">{{ $label }}</div>
        </div>
        @endforeach
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">

        {{-- Pending Approvals --}}
        <div class="bg-gray-800 rounded-xl p-6 border border-gray-700">
            <h2 class="text-lg font-semibold text-white mb-4">⏳ Pending Approvals</h2>
            @forelse($pendingApprovals as $wf)
            <div class="flex justify-between items-center py-2 border-b border-gray-700/50">
                <div>
                    <div class="text-sm text-white">{{ $wf->title }}</div>
                    <div class="text-xs text-gray-500">{{ $wf->submittedBy->full_name }} • {{ $wf->workflow_type }}</div>
                </div>
                <div class="flex gap-2">
                    <button onclick="approveWorkflow({{ $wf->id }}, 'approved')"
                        class="text-xs bg-green-700 hover:bg-green-600 text-white px-2 py-1 rounded">
                        ✅ Approve
                    </button>
                    <button onclick="approveWorkflow({{ $wf->id }}, 'rejected')"
                        class="text-xs bg-red-700 hover:bg-red-600 text-white px-2 py-1 rounded">
                        ❌ Reject
                    </button>
                </div>
            </div>
            @empty
            <p class="text-gray-500 text-sm">No pending approvals.</p>
            @endforelse
        </div>

        {{-- Department Staff --}}
        <div class="bg-gray-800 rounded-xl p-6 border border-gray-700">
            <h2 class="text-lg font-semibold text-white mb-4">👥 Department Staff</h2>
            <div class="space-y-2 overflow-y-auto max-h-64">
                @foreach($staff as $member)
                <div class="flex justify-between items-center py-1">
                    <div>
                        <div class="text-sm text-white">{{ $member->full_name }}</div>
                        <div class="text-xs text-gray-500">{{ $member->job_title }}</div>
                    </div>
                    <span class="text-xs px-2 py-0.5 rounded-full
                        {{ $member->is_active ? 'bg-green-900/50 text-green-400' : 'bg-red-900/50 text-red-400' }}">
                        {{ $member->is_active ? 'Active' : 'Inactive' }}
                    </span>
                </div>
                @endforeach
            </div>
        </div>

        {{-- Recent Meter Readings --}}
        @if(count($recentReadings))
        <div class="bg-gray-800 rounded-xl p-6 border border-gray-700">
            <div class="flex justify-between mb-4">
                <h2 class="text-lg font-semibold text-white">📊 Recent Meter Readings</h2>
                <a href="{{ route('meters.index') }}" class="text-sm text-blue-400">View All →</a>
            </div>
            @foreach($recentReadings->take(8) as $r)
            <div class="flex justify-between py-1.5 border-b border-gray-700/50 text-sm">
                <div class="text-gray-300">{{ $r->meter_number }}</div>
                <div class="text-gray-400">{{ $r->customer_name }}</div>
                <span class="text-xs px-2 rounded-full
                    {{ $r->status === 'approved' ? 'bg-green-900/50 text-green-400' : 'bg-yellow-900/50 text-yellow-400' }}">
                    {{ ucfirst($r->status) }}
                </span>
            </div>
            @endforeach
        </div>
        @endif

        {{-- Recent Incidents --}}
        @if(count($recentIncidents))
        <div class="bg-gray-800 rounded-xl p-6 border border-gray-700">
            <div class="flex justify-between mb-4">
                <h2 class="text-lg font-semibold text-white">🚨 Recent Incidents</h2>
                <a href="{{ route('police.index') }}" class="text-sm text-blue-400">View All →</a>
            </div>
            @foreach($recentIncidents->take(8) as $inc)
            <div class="flex justify-between py-1.5 border-b border-gray-700/50 text-sm">
                <div class="text-gray-300 truncate max-w-xs">{{ $inc->title }}</div>
                <span class="text-xs px-2 rounded-full
                    {{ $inc->priority === 'critical' ? 'bg-red-900/50 text-red-400' :
                       ($inc->priority === 'high' ? 'bg-orange-900/50 text-orange-400' : 'bg-blue-900/50 text-blue-400') }}">
                    {{ ucfirst($inc->priority) }}
                </span>
            </div>
            @endforeach
        </div>
        @endif

    </div>
</div>

<script>
function approveWorkflow(id, decision) {
    if (!confirm(`Are you sure you want to ${decision} this request?`)) return;
    fetch(`/hod/workflows/${id}/approve`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content },
        body: JSON.stringify({ decision })
    }).then(r => r.json()).then(d => { alert(d.message); location.reload(); });
}
</script>
@endsection
