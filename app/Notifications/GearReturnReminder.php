<?php

namespace App\Notifications;

use App\Enums\MailChannel;
use App\Models\EquipmentLoan;
use App\Notifications\Messages\ConsoleMail;
use App\Services\AccountSettings;
use App\Support\MailText;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** An admin's nudge to bring borrowed gear back. Always in-app; email only if the member has not turned it off. */
class GearReturnReminder extends Notification implements ShouldQueue
{
    use Queueable;

    public $deleteWhenMissingModels = true;

    /** Whether the loan is still open, checked once per notification (not once per channel). */
    private ?bool $stillOpen = null;

    public function __construct(public EquipmentLoan $loan)
    {
        $this->afterCommit();
    }

    /** Stop quietly if the gear came back before the queue ran. */
    public function shouldSend(object $notifiable, string $channel): bool
    {
        return $this->stillOpen ??= $this->loan->fresh()?->returned_at === null;
    }

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return app(AccountSettings::class)->wantsEmail($notifiable, AccountSettings::EMAIL_REMINDERS) ? ['database', 'mail'] : ['database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return ConsoleMail::on(MailChannel::Gear)
            ->subject(__('mail_text.gear.subject', ['item' => $this->itemName()]))
            ->greeting(__('mail_text.hello', ['name' => $notifiable->name]))
            ->line($this->message(app()->getLocale(), forMail: true))
            ->action(__('mail_text.gear.action'), $this->url());
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'gear-reminder',
            'loan_id' => $this->loan->id,
            'item_name' => $this->itemName(),
            'url' => $this->url(),
            'message' => $this->message(),
        ];
    }

    private function itemName(): string
    {
        return (string) $this->loan->loadMissing('item')->item?->name;
    }

    /** In-app messages are stored in English; the email passes the recipient's language. */
    private function message(string $locale = 'en', bool $forMail = false): string
    {
        // The email line is Markdown, so the item name is escaped there; the in-app text stays plain.
        $item = $forMail ? MailText::escape($this->itemName()) : $this->itemName();

        return __('mail_text.gear.message', ['item' => $item], $locale);
    }

    /** The dashboard, never the item's QR scan link: the QR token works like a key and stays out of email. */
    private function url(): string
    {
        return route('dashboard');
    }
}
