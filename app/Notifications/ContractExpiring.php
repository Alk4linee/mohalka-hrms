<?php

namespace App\Notifications;

use App\Models\Contract;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class ContractExpiring extends Notification
{
    use Queueable;

    public function __construct(public Contract $contract, public int $daysLeft) {}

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
        return [
            'icon' => 'file-warning',
            'title' => "Kontrak berakhir {$this->daysLeft} hari lagi",
            'message' => "Kontrak {$this->contract->contract_number} milik {$this->contract->employee->full_name} berakhir "
                .$this->contract->end_date->translatedFormat('d F Y').'.',
            'url' => route('contracts.index', ['ending' => '30']),
            'contract_id' => $this->contract->id,
        ];
    }
}
