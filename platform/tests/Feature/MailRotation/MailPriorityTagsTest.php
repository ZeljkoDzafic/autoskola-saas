<?php

declare(strict_types=1);

namespace Tests\Feature\MailRotation;

use App\Mail\AccountRequestLink;
use App\Mail\GuardianDeadlineNotice;
use App\Mail\InstructorRiskNotice;
use App\Mail\VerifyDemoEmail;
use App\Models\User;
use App\Support\MailRotation\MessagePriority;
use Filament\Auth\MultiFactor\Email\Notifications\VerifyEmailAuthentication;
use Illuminate\Mail\Mailable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Mail;
use Tests\DatabaseTestCase;

/** Existing mails carry the priority header the rotation reads (codes/links = critical, notices = normal). */
final class MailPriorityTagsTest extends DatabaseTestCase
{
    private function sentPriority(Mailable $mailable): ?string
    {
        config(['mail.mailers.array' => ['transport' => 'array']]);
        Mail::purge('array');
        Mail::mailer('array')->to('someone@example.test')->send($mailable);
        $message = Mail::mailer('array')->getSymfonyTransport()->messages()->last()->getOriginalMessage();

        return $message->getHeaders()->get(MessagePriority::HEADER)?->getBodyAsString();
    }

    public function test_account_and_demo_verification_links_are_critical(): void
    {
        $this->assertSame('critical', $this->sentPriority(new AccountRequestLink('delete', 'https://example.test/x', 24, 'sr')));
        $this->assertSame('critical', $this->sentPriority(new VerifyDemoEmail('https://example.test/y', 24, 'sr')));
    }

    public function test_notices_are_normal(): void
    {
        $this->assertSame('normal', $this->sentPriority(new GuardianDeadlineNotice('Ana', '01.01.2027.', 'sr')));
        $this->assertSame('normal', $this->sentPriority(new InstructorRiskNotice('Marko', [['name' => 'Ana', 'reason' => 'x']])));
    }

    public function test_filament_login_code_notification_is_tagged_critical_and_others_stay_untagged(): void
    {
        config(['mail.default' => 'array', 'mail.mailers.array' => ['transport' => 'array']]);
        Mail::purge('array');
        $user = User::factory()->create(['email' => 'staff@example.test']);

        $user->notifyNow(new VerifyEmailAuthentication('123456', 10));
        $user->notifyNow(new class extends Notification
        {
            public function via(object $notifiable): array
            {
                return ['mail'];
            }

            public function toMail(object $notifiable): MailMessage
            {
                return (new MailMessage)->subject('other')->line('x');
            }
        });

        $messages = Mail::mailer('array')->getSymfonyTransport()->messages();
        $this->assertCount(2, $messages);
        $this->assertSame('critical', $messages[0]->getOriginalMessage()->getHeaders()->get(MessagePriority::HEADER)?->getBodyAsString());
        $this->assertNull($messages[1]->getOriginalMessage()->getHeaders()->get(MessagePriority::HEADER));
    }
}
