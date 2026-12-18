<?php

namespace App\Notifications;

use App\Models\LeaveRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class LeaveRequestSubmitted extends Notification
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

        return [
            'icon' => 'plane',
            'title' => 'Pengajuan cuti baru',
            'message' => "{$leave->employee->full_name} mengajukan {$leave->leave_type->label()} {$leave->days} hari ("
                .$leave->start_date->translatedFormat('d M').' – '.$leave->end_date->translatedFormat('d M Y').').',
            'url' => route('leave-requests.index', ['status' => 'menunggu']),
        ];
    }
}
