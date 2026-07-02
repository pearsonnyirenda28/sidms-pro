<?php
use Illuminate\Support\Facades\Broadcast;

/**
 * SIDMS-PRO v2 – WebSocket Channel Definitions
 * Private channels enforce authentication and authorization.
 * CIA-C: users can only subscribe to their own channels.
 */

// Per-user private channel (for personal notifications)
Broadcast::channel('user.{userId}', function ($user, int $userId) {
    return (int) $user->id === $userId;
});

// Department private channel (department members + super users + exec boss)
Broadcast::channel('department.{departmentId}', function ($user, int $departmentId) {
    if ($user->isSuperUser()) return true;
    if ($user->hasRole(['executive_boss','auditor'])) return true;
    return (int) $user->department_id === $departmentId;
});

// Super user global channel
Broadcast::channel('super.global', function ($user) {
    return $user->isSuperUser();
});

// Board meeting presence channel (shows who is in the room)
Broadcast::channel('meeting.{meetingId}', function ($user, int $meetingId) {
    $meeting = \App\Models\BoardMeeting::find($meetingId);
    if (!$meeting) return false;
    if ($user->isSuperUser() || $meeting->is_global) return ['id' => $user->id, 'name' => $user->full_name ?? $user->name];
    if ($meeting->department_id && $user->department_id !== $meeting->department_id) return false;
    return ['id' => $user->id, 'name' => $user->full_name ?? $user->name, 'role' => $user->getRoleNames()->first()];
});
