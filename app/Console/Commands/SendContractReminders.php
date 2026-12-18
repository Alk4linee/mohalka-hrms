<?php

namespace App\Console\Commands;

use App\Enums\Role;
use App\Models\Contract;
use App\Models\User;
use App\Notifications\ContractExpiring;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Notification;

class SendContractReminders extends Command
{
    /**
     * @var string
     */
    protected $signature = 'hrms:contract-reminders';

    /**
     * @var string
     */
    protected $description = 'Kirim notifikasi ke HRD & Admin untuk kontrak yang berakhir 30, 14, 7, 3, dan 1 hari lagi';

    /**
     * Hari-hari sebelum kontrak berakhir saat pengingat dikirim.
     *
     * @var array<int, int>
     */
    private const REMIND_AT_DAYS = [30, 14, 7, 3, 1];

    public function handle(): int
    {
        $recipients = User::query()
            ->whereIn('role', [Role::Hrd, Role::Admin])
            ->where('is_active', true)
            ->get();

        $sent = 0;

        foreach (Contract::with('employee')->endingWithin(30)->get() as $contract) {
            $daysLeft = (int) today()->diffInDays($contract->end_date);

            if (! in_array($daysLeft, self::REMIND_AT_DAYS, true)) {
                continue;
            }

            Notification::send($recipients, new ContractExpiring($contract, $daysLeft));
            $sent++;
            $this->line("• {$contract->contract_number} ({$contract->employee->full_name}) – {$daysLeft} hari lagi");
        }

        $this->info("{$sent} pengingat kontrak dikirim ke {$recipients->count()} penerima.");

        return self::SUCCESS;
    }
}
