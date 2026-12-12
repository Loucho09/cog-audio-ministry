<?php

namespace App\Enums;

/** The channel label on every email ("CH 01 — Duty"), so a member sees at a glance what it is about. */
enum MailChannel: string
{
    case Duty = 'duty';
    case Announcement = 'announcement';
    case Account = 'account';
    case Applications = 'applications';
    case Gear = 'gear';
    case Team = 'team';

    /** In the recipient's language. */
    public function label(): string
    {
        $number = match ($this) {
            self::Duty => 1,
            self::Announcement => 2,
            self::Account => 3,
            self::Applications => 4,
            self::Gear => 5,
            self::Team => 6,
        };

        return sprintf('CH %02d — %s', $number, __('mail_text.channel.'.$this->value));
    }
}
