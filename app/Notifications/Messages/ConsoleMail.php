<?php

namespace App\Notifications\Messages;

use App\Enums\MailChannel;
use Illuminate\Notifications\Messages\MailMessage;

/**
 * An email in the ministry's "Console" look (brain/Features/email-console-design.md): channel label, title, fact rows.
 * The greeting, title and facts are plain text and are escaped here. line() is still Markdown:
 * names and other typed text go through MailText::escape() first.
 */
final class ConsoleMail extends MailMessage
{
    public $markdown = 'mail.console';

    /** The big heading. The subject is used when it is not set. */
    public ?string $title = null;

    /** @var list<array{label: string, value: string}> */
    public array $facts = [];

    private function __construct(public readonly MailChannel $channel) {}

    public static function on(MailChannel $channel): self
    {
        return new self($channel);
    }

    public function title(string $text): self
    {
        $this->title = $text;

        return $this;
    }

    /** One "Duty / Event / When" row. An empty value is skipped. */
    public function fact(string $label, ?string $value): self
    {
        if (filled($value)) {
            $this->facts[] = ['label' => self::oneLine($label), 'value' => self::oneLine($value)];
        }

        return $this;
    }

    public function data(): array
    {
        return array_merge(parent::data(), [
            'channel' => $this->channel->label(),
            'greeting' => self::oneLine((string) $this->greeting),
            'title' => self::oneLine((string) ($this->title ?? $this->subject)),
            'facts' => $this->facts,
            // Account emails carry a one-time link that cannot be typed; the rest are reached by logging in.
            'secretLink' => $this->channel === MailChannel::Account,
            'site' => (string) parse_url((string) config('app.url'), PHP_URL_HOST),
        ]);
    }

    /** A blank line would end the HTML block and let the rest be read as Markdown. */
    private static function oneLine(string $text): string
    {
        return trim(preg_replace('/\s+/u', ' ', $text) ?? '');
    }
}
