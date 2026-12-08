<?php

namespace App\Notifications\Channels;

use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Log;

class SmsChannel
{
    /**
     * Send the given notification over the simulated/pluggable SMS gateway (ready for Semaphore PH / Twilio).
     */
    public function send(object $notifiable, Notification $notification): void
    {
        if (! method_exists($notification, 'toSms')) {
            return;
        }

        /** @var array{to: string|null, message: string}|null $payload */
        $payload = $notification->toSms($notifiable);

        if ($payload === null || empty($payload['message'])) {
            return;
        }

        Log::info('CareLink-AI SMS Dispatch (Simulated Gateway)', [
            'driver' => config('services.sms.driver', 'log'),
            'to' => $payload['to'] ?? 'unregistered-phone',
            'message' => $payload['message'],
            'notifiable_id' => method_exists($notifiable, 'getKey') ? $notifiable->getKey() : null,
        ]);
    }
}
