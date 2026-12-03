<?php

namespace App\Support;

use Carbon\CarbonInterface;

/**
 * One line of "What happened lately". Plain data; built only by App\Services\AdminOverview.
 *
 * @property string $kind duty-yes | duty-no | cover-claimed | cover-approved | applied | gear-borrowed | gear-returned
 */
final readonly class ActivityItem
{
    public function __construct(
        public CarbonInterface $at,
        public string $kind,
        public string $text,
        public ?string $url = null,
    ) {}
}
