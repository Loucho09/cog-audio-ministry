<?php

namespace App\Support;

use Carbon\CarbonInterface;

/**
 * One card on the member home "What do I need to do?". Plain data, no behaviour.
 * Built only by App\Services\MemberTodo; views just print it.
 */
final readonly class TodoItem
{
    /**
     * @param  string  $kind  stable type key (duty-reply, cover-requests, swap-result, announcement, gear, next-duty)
     * @param  string  $key  unique id for this card (kind plus record id)
     * @param  string  $tone  needs-you | waiting | done | info (the status pill tones)
     * @param  string  $actionMethod  get (link) or post (form button)
     */
    public function __construct(
        public string $kind,
        public string $key,
        public string $title,
        public ?string $hint,
        public string $tone,
        public string $status,
        public ?string $meta,
        public string $actionLabel,
        public string $actionUrl,
        public string $actionMethod = 'get',
        public ?string $secondaryLabel = null,
        public ?string $secondaryUrl = null,
        public ?int $subjectId = null,
        // Start of the duty this card is about (duty cards only); used for the "NEXT: … · date" line.
        public ?CarbonInterface $startsAt = null,
    ) {}
}
