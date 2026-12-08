<?php

namespace App\Notifications;

use App\Models\GuidanceAppointment;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class AdviserExcusePassNotification extends Notification
{
    use Queueable;

    public function __construct(
        public readonly GuidanceAppointment $appointment,
    ) {}

    /**
     * Get the notification's delivery channels.
     *
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * Strictly non-confidential excuse pass notice for the learner's Class Adviser (RA 12080).
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        $learner = $this->appointment->learner;
        $date = $this->appointment->starts_at->format('M j, Y');
        $timeWindow = $this->appointment->starts_at->format('g:i A').'–'.$this->appointment->ends_at->format('g:i A');

        return [
            'category' => 'excuse_pass',
            'title' => 'Approved Guidance Office Excuse Pass',
            'message' => "{$learner->name} ({$learner->grade_level} · {$learner->section}) has an approved Guidance Office appointment on {$date} ({$timeWindow}). Pass: {$this->appointment->excuse_pass_code}.",
            'excuse_pass_code' => $this->appointment->excuse_pass_code,
            'appointment_id' => $this->appointment->id,
            'starts_at' => $this->appointment->starts_at->toIso8601String(),
            'ends_at' => $this->appointment->ends_at->toIso8601String(),
        ];
    }
}
