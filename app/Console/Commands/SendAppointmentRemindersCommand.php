<?php

namespace App\Console\Commands;

use App\Enums\AppointmentStatus;
use App\Models\GuidanceAppointment;
use App\Notifications\AppointmentReminderNotification;
use Illuminate\Console\Command;

class SendAppointmentRemindersCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'carelink:send-appointment-reminders';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Dispatch automated 24-hour and 1-hour reminders for upcoming guidance appointments';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $now = now();
        $sent24h = 0;
        $sent1h = 0;

        GuidanceAppointment::query()
            ->whereIn('status', [AppointmentStatus::Scheduled->value, AppointmentStatus::Confirmed->value])
            ->whereNull('reminder_24h_sent_at')
            ->whereBetween('starts_at', [$now->copy()->addHours(2), $now->copy()->addHours(24)])
            ->with(['learner.learnerProfile', 'counselor'])
            ->chunkById(50, function ($appointments) use (&$sent24h): void {
                foreach ($appointments as $appointment) {
                    $appointment->learner->notify(new AppointmentReminderNotification($appointment, 'Tomorrow / Within 24 Hours'));
                    $appointment->forceFill(['reminder_24h_sent_at' => now()])->save();
                    $sent24h++;
                }
            });

        GuidanceAppointment::query()
            ->whereIn('status', [AppointmentStatus::Scheduled->value, AppointmentStatus::Confirmed->value])
            ->whereNull('reminder_1h_sent_at')
            ->whereBetween('starts_at', [$now, $now->copy()->addHour()])
            ->with(['learner.learnerProfile', 'counselor'])
            ->chunkById(50, function ($appointments) use (&$sent1h): void {
                foreach ($appointments as $appointment) {
                    $appointment->learner->notify(new AppointmentReminderNotification($appointment, 'In Less Than 1 Hour'));
                    $appointment->forceFill(['reminder_1h_sent_at' => now()])->save();
                    $sent1h++;
                }
            });

        $this->info("Dispatched {$sent24h} 24-hour reminders and {$sent1h} 1-hour reminders.");

        return self::SUCCESS;
    }
}
