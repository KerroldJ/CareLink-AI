<?php

namespace App\Notifications;

use App\Models\GuidanceAppointment;
use App\Notifications\Channels\SmsChannel;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class AppointmentAssignedNotification extends Notification
{
    use Queueable;

    public function __construct(
        public readonly GuidanceAppointment $appointment,
        public readonly bool $isRescheduled = false,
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
            'category' => 'appointment',
            'title' => $this->isRescheduled
                ? 'Guidance Appointment Rescheduled'
                : 'Guidance Appointment Scheduled',
            'message' => "Your {$this->appointment->appointment_type->label()} is set for {$when} at {$this->appointment->location} (Pass: {$this->appointment->excuse_pass_code}).",
            'appointment_id' => $this->appointment->id,
            'excuse_pass_code' => $this->appointment->excuse_pass_code,
            'starts_at' => $this->appointment->starts_at->toIso8601String(),
        ];
    }

    /**
     * Simulated SMS payload (strictly non-clinical).
     *
     * @return array{to: string|null, message: string}
     */
    public function toSms(object $notifiable): array
    {
        $when = $this->appointment->starts_at->format('M j, g:i A');
        $phone = $notifiable->learnerProfile->guardian_phone ?? null;

        return [
            'to' => is_string($phone) ? $phone : null,
            'message' => "CareLink-AI: Guidance Office session scheduled on {$when} ({$this->appointment->location}). Excuse Pass: {$this->appointment->excuse_pass_code}.",
        ];
    }
}
