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
        // Shorter wording for smaller screens (admin home only): ['tablet' => ['title', 'hint'], 'phone' => ['title', 'hint', 'action']].
        // Any missing key falls back to title / hint / actionLabel.
        public array $variants = [],
        // Duty reply rows on the admin home (AdminTodo::replies): the member's email (mailto) and the prefilled "Send message" link.
        public ?string $contact = null,
        public ?string $messageUrl = null,
    ) {}

    /** Title, hint or action label for 'pc', 'tablet' or 'phone'. */
    public function text(string $size, string $field): ?string
    {
        $fallback = match ($field) {
            'title' => $this->title,
            'hint' => $this->hint,
            default => $this->actionLabel,
        };

        return $this->variants[$size][$field] ?? $fallback;
    }
}
