<?php

namespace App\Enums;

/** The area an applicant wants to serve in (step 2 of the join form). */
enum JoinRole: string
{
    case Sound = 'sound';
    case Livestream = 'livestream';
    case Stage = 'stage';
    case Recording = 'recording';
    case NotSure = 'not_sure';

    public function label(): string
    {
        return match ($this) {
            self::Sound => 'Sound / FOH & monitors',
            self::Livestream => 'Livestream',
            self::Stage => 'Stage / patching',
            self::Recording => 'Recording',
            self::NotSure => 'Not sure yet',
        };
    }

    /** @return array<string, string> value => label */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $c) => [$c->value => $c->label()])->all();
    }
}
