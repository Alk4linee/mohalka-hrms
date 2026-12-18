<?php

namespace App\Notifications;

use App\Enums\LeaveStatus;
use App\Models\LeaveRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class LeaveRequestDecided extends Notification
{
    use Queueable;

    public function __construct(public LeaveRequest $leaveRequest) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        $leave = $this->leaveRequest;
        $approved = $leave->status === LeaveStatus::Approved;

        return [
            'icon' => $approved ? 'circle-check' : 'circle-x',
            'title' => $approved ? 'Cuti disetujui' : 'Cuti ditolak',
            'message' => "{$leave->leave_type->label()} ".$leave->start_date->translatedFormat('d M').' – '
                .$leave->end_date->translatedFormat('d M Y')
                .($leave->approval_note ? ". Catatan: {$leave->approval_note}" : '.'),
            'url' => route('leave-requests.index'),
        ];
    }
}
