<?php

namespace App\Notifications;

use App\Models\GuidanceAppointment;
use App\Notifications\Channels\SmsChannel;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class AppointmentReminderNotification extends Notification
{
    use Queueable;

    public function __construct(
        public readonly GuidanceAppointment $appointment,
        public readonly string $windowLabel,
    ) {}

    /**
     * Get the notification's delivery channels.
     *
     * @return list<class-string|string>
     */
    public function via(object $notifiable): array
    {
        return ['database', SmsChannel::class];
    }

    /**
     * In-app database payload.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        $when = $this->appointment->starts_at->format('M j, Y g:i A');

        return [
            'category' => 'reminder',
            'title' => "Reminder: Guidance Session ({$this->windowLabel})",
            'message' => "Reminder for your upcoming Guidance Office session on {$when} at {$this->appointment->location}.",
            'appointment_id' => $this->appointment->id,
            'excuse_pass_code' => $this->appointment->excuse_pass_code,
        ];
    }

    /**
     * Simulated SMS reminder payload (strictly non-clinical).
     *
     * @return array{to: string|null, message: string}
     */
    public function toSms(object $notifiable): array
    {
        $when = $this->appointment->starts_at->format('M j, g:i A');
        $phone = $notifiable->learnerProfile->guardian_phone ?? null;

        return [
            'to' => is_string($phone) ? $phone : null,
            'message' => "CareLink-AI Reminder ({$this->windowLabel}): Guidance Office appointment on {$when}. Pass: {$this->appointment->excuse_pass_code}.",
        ];
    }
}
