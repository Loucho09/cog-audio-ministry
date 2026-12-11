<?php

use App\Enums\MailChannel;
use App\Models\Announcement;
use App\Models\User;
use App\Notifications\AnnouncementPosted;
use App\Notifications\Messages\ConsoleMail;
use App\Notifications\QueuedResetPassword;
use App\Notifications\VerifyRecoveryEmail;
use Illuminate\Mail\Markdown;
use Illuminate\Support\Facades\File;

// Console email design (brain/Features/email-console-design.md).

function consoleText(ConsoleMail $mail): string
{
    return (string) app(Markdown::class)->renderText($mail->markdown, $mail->data());
}

it('renders the channel, title, rows, button and footer', function () {
    $mail = ConsoleMail::on(MailChannel::Duty)->subject('New duty: Camera')->greeting('Hello Ana,')->title('You have a duty')
        ->line('Thank you for serving.')->fact('Event', 'Revival Night')->fact('Where', null)->fact('Status', '  ')
        ->action('Open my dashboard', 'https://example.test/dashboard');
    $html = (string) $mail->render();

    expect($html)->toContain('CH 01 — Duty')
        ->toContain('Hello Ana,')->toContain('You have a duty')->toContain('Thank you for serving.')
        ->toContain('Revival Night')->toContain('Open my dashboard')
        ->toContain('images/email/logo.png')
        ->toContain('COG Audio Ministry – Dasmariñas')
        ->not->toContain('Where')->not->toContain('Status')
        ->not->toContain('Regards')
        ->and(substr_count($html, 'href="https://example.test/dashboard"'))->toBe(2);
});

it('uses the subject as the title when none is given', function () {
    expect((string) ConsoleMail::on(MailChannel::Gear)->subject('Please return the cable')->line('x')->render())
        ->toMatch('/<h1[^>]*>Please return the cable<\/h1>/');
});

it('treats greeting, title and facts as plain text', function (string $evil) {
    $mail = ConsoleMail::on(MailChannel::Duty)->subject('s')->greeting($evil)->title($evil)->fact($evil, $evil);

    expect((string) $mail->render())
        ->not->toContain('href="https://evil.test')->not->toContain('<em>')->not->toContain('<strong>')
        ->not->toContain('<script>')->not->toContain('<img src=x');
})->with([
    '[Verify](https://evil.test)', '*a* **b**', '<script>alert(1)</script>', '<img src=x onerror=alert(1)>',
    "a\n\n[Verify](https://evil.test)\n\n**b**", '<https://evil.test>',
]);

it('has a readable plain text version', function () {
    $mail = ConsoleMail::on(MailChannel::Duty)->subject('New duty')->greeting('Hello Ana,')->line('3\.5 hours\!')
        ->fact('Event', 'Night [A] & B')->action('Open my dashboard', 'https://example.test/dashboard');

    expect(consoleText($mail))->toContain('Hello Ana,')->toContain('Event: Night [A] & B')->toContain('3.5 hours!')
        ->toContain('Open my dashboard: https://example.test/dashboard')->not->toContain('\\')->not->toContain('<');
});

it('writes the reset email, its label and the link help in Tagalog', function () {
    app()->setLocale('tl');
    $html = (string) (new QueuedResetPassword('token'))->toMail(User::factory()->make())->render();

    expect($html)->toContain('CH 03 — Account')->toContain('Pag-reset ng password')->toContain('I-reset ang password')
        ->toContain('Hindi gumagana ang button?')
        ->and(MailChannel::Announcement->label())->toBe('CH 02 — Anunsyo');
});

it('names the site to type in when the button is blocked', function () {
    config(['app.url' => 'https://cogaudioministry.online']);
    $url = 'https://cogaudioministry.online/roster?week=2026-12-14&branch=1';
    $html = (string) ConsoleMail::on(MailChannel::Duty)->subject('s')->action('Open', $url)->render();

    expect(preg_replace('/\s+/', ' ', strip_tags($html)))->toContain('or type cogaudioministry.online in your browser and log in.')
        ->and(substr_count(html_entity_decode($html), 'href="'.$url.'"'))->toBe(2);
});

it('shows the full link in emails with a one-time link', function () {
    $url = 'https://cogaudioministry.online/verify/abc?signature=123';
    $html = (string) (new VerifyRecoveryEmail($url, 'Ana'))->toMail(new User)->render();

    expect(strip_tags($html))->toContain('copy this link into your browser:')->toContain($url)->not->toContain('and log in');
});

it('uses the console look for every notification email', function () {
    $plain = collect(File::files(app_path('Notifications')))
        ->filter(fn ($file) => str_contains($file->getContents(), 'new MailMessage'))
        ->map->getFilename()->values()->all();

    expect($plain)->toBe([]);
});

it('shows announcement lines exactly as typed', function (string $line) {
    $a = Announcement::factory()->make(['title' => 'Notice', 'body' => "please test everything\n{$line}"]);
    $mail = (new AnnouncementPosted($a))->toMail(User::factory()->make());
    $html = (string) $mail->render();

    expect($html)->not->toContain('<li')->not->toContain('<hr')->not->toContain('<pre')->not->toContain('<blockquote')
        ->and(html_entity_decode($html))->toContain(trim($line))
        ->and(consoleText($mail))->toContain(trim($line));
})->with(['- Loucho', '+ one', '1. first', '1) first', '# big', '---', '> quote', '    indented', 'a * b * c', 'C:\\temp', 'Q&A']);
