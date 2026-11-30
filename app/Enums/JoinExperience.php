<?php

namespace App\Enums;

/** How much audio experience the applicant has (step 3 of the join form). */
enum JoinExperience: string
{
    case None = 'none';
    case Some = 'some';
    case Experienced = 'experienced';

    public function label(): string
    {
        return match ($this) {
            self::None => 'Brand new',
            self::Some => 'Some experience',
            self::Experienced => 'I have served before',
        };
    }

    /** @return array<string, string> value => label */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $c) => [$c->value => $c->label()])->all();
    }
}
