<?php

namespace App\Support\MailRotation;

use Illuminate\Mail\Events\MessageSending;

/**
 * Framework notifications (e.g. Filament's login code mail) are not our Mailables, so they cannot call
 * HasMailPriority. This listener sets X-Mail-Priority from config('mail_rotation.notification_priorities')
 * (notification class => critical|normal|bulk) unless the message already carries the header.
 */
final class TagNotificationPriority
{
    public function handle(MessageSending $event): void
    {
        $class = $event->data['__laravel_notification'] ?? null;
        if (! is_string($class)) {
            return;
        }

        $map = config('mail_rotation.notification_priorities', []);
        $priority = is_array($map) && is_string($map[$class] ?? null) ? MessagePriority::tryFrom($map[$class]) : null;
        $headers = $event->message->getHeaders();
        if ($priority === null || $headers->has(MessagePriority::HEADER)) {
            return;
        }

        $headers->addTextHeader(MessagePriority::HEADER, $priority->value);
    }
}
