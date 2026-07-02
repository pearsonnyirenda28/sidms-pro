@extends('layouts.app')

@section('title', 'Super User Dashboard — SIDMS-PRO v2')

@section('content')
<div class="min-h-screen bg-gray-950 text-gray-100 p-6">

    {{-- Header --}}
    <div class="flex items-center justify-between mb-8">
        <div>
            <h1 class="text-3xl font-bold text-white">⚙️ Super User Dashboard</h1>
            <p class="text-gray-400 mt-1">Global system governance — full authority</p>
        </div>
        <div class="text-right text-sm text-gray-400">
            <div class="text-white font-semibold">{{ auth()->user()->full_name }}</div>
            <div>{{ now()->format('D, d M Y H:i') }}</div>
        </div>
    </div>

    {{-- System Stats Grid --}}
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-8">
        @php
        $cards = [
            ['label' => 'Total Users',       'value' => $stats['total_users'],        'icon' => '👥', 'color' => 'blue'],
            ['label' => 'Active Users',      'value' => $stats['active_users'],       'icon' => '✅', 'color' => 'green'],
            ['label' => 'Departments',        'value' => $stats['total_departments'],  'icon' => '🏛️', 'color' => 'purple'],
            ['label' => 'Open Incidents',    'value' => $stats['open_incidents'],     'icon' => '🚨', 'color' => 'red'],
            ['label' => 'Meter Readings',    'value' => $stats['total_readings'],     'icon' => '📊', 'color' => 'teal'],
            ['label' => 'Pending Approvals', 'value' => $stats['pending_approvals'],  'icon' => '⏳', 'color' => 'yellow'],
            ['label' => 'OCR Documents',     'value' => $stats['total_documents'],    'icon' => '📄', 'color' => 'indigo'],
            ['label' => 'Unread Alerts',     'value' => $stats['unread_alerts'],      'icon' => '🔔', 'color' => 'orange'],
        ];
        @endphp

        @foreach($cards as $card)
        <div class="bg-gray-800 rounded-xl p-4 border border-gray-700">
            <div class="flex items-center justify-between">
                <span class="text-2xl">{{ $card['icon'] }}</span>
                <span class="text-2xl font-bold text-white">{{ number_format($card['value']) }}</span>
            </div>
            <div class="mt-2 text-sm text-gray-400">{{ $card['label'] }}</div>
        </div>
        @endforeach
    </div>

    {{-- Department Overview --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">
        <div class="bg-gray-800 rounded-xl p-6 border border-gray-700">
            <h2 class="text-lg font-semibold text-white mb-4">🏛️ Department Overview</h2>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="text-gray-400 border-b border-gray-700">
                            <th class="pb-2 text-left">Department</th>
                            <th class="pb-2 text-right">Users</th>
                            <th class="pb-2 text-right">HOD</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($departmentStats as $dept)
                        <tr class="border-b border-gray-700/50 hover:bg-gray-700/30">
                            <td class="py-2 text-white">
                                <a href="{{ route('departments.show', $dept['id']) }}" class="hover:text-blue-400">
                                    {{ $dept['name'] }}
                                </a>
                            </td>
                            <td class="py-2 text-right text-gray-300">{{ $dept['active_users'] }}/{{ $dept['user_count'] }}</td>
                            <td class="py-2 text-right text-gray-400 text-xs">{{ $dept['hod'] ?? '—' }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Recent Login Activity --}}
        <div class="bg-gray-800 rounded-xl p-6 border border-gray-700">
            <h2 class="text-lg font-semibold text-white mb-4">🔐 Recent Login Activity</h2>
            <div class="space-y-2 overflow-y-auto max-h-64">
                @foreach($loginActivity as $u)
                <div class="flex justify-between items-center text-sm py-1 border-b border-gray-700/40">
                    <div>
                        <div class="text-gray-200">{{ $u->full_name ?? $u->email }}</div>
                        <div class="text-gray-500 text-xs">{{ $u->last_login_ip }}</div>
                    </div>
                    <div class="text-gray-400 text-xs">{{ $u->last_login_at?->diffForHumans() }}</div>
                </div>
                @endforeach
            </div>
        </div>
    </div>

    {{-- Emergency Controls --}}
    <div class="bg-red-900/20 border border-red-700/50 rounded-xl p-6 mb-8">
        <h2 class="text-lg font-semibold text-red-400 mb-4">🚨 Emergency Controls</h2>
        <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
            <a href="{{ route('super.users.index') }}" class="bg-red-800/40 hover:bg-red-800/60 border border-red-700 rounded-lg p-3 text-center text-sm text-white transition">
                🚫 Force Logout Users
            </a>
            <a href="{{ route('super.users.index') }}" class="bg-yellow-800/40 hover:bg-yellow-800/60 border border-yellow-700 rounded-lg p-3 text-center text-sm text-white transition">
                🔒 Disable Accounts
            </a>
            <a href="{{ route('super.departments.toggle-status', 0) }}" class="bg-orange-800/40 hover:bg-orange-800/60 border border-orange-700 rounded-lg p-3 text-center text-sm text-white transition">
                ❄️ Freeze Department
            </a>
            <a href="{{ route('super.system-health') }}" class="bg-blue-800/40 hover:bg-blue-800/60 border border-blue-700 rounded-lg p-3 text-center text-sm text-white transition">
                💾 System Health
            </a>
        </div>
    </div>

    {{-- Recent Activity Log --}}
    <div class="bg-gray-800 rounded-xl p-6 border border-gray-700">
        <div class="flex items-center justify-between mb-4">
            <h2 class="text-lg font-semibold text-white">📋 Recent System Activity</h2>
            <a href="{{ route('super.audit-logs') }}" class="text-sm text-blue-400 hover:text-blue-300">View All →</a>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="text-gray-400 border-b border-gray-700">
                        <th class="pb-2 text-left">User</th>
                        <th class="pb-2 text-left">Action</th>
                        <th class="pb-2 text-right">Time</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($recentActivity->take(15) as $log)
                    <tr class="border-b border-gray-700/40 hover:bg-gray-700/30">
                        <td class="py-1.5 text-gray-300">{{ $log->causer?->full_name ?? 'System' }}</td>
                        <td class="py-1.5 text-gray-400 max-w-xs truncate">{{ $log->description }}</td>
                        <td class="py-1.5 text-right text-gray-500 text-xs">{{ $log->created_at->diffForHumans() }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

</div>
@endsection
