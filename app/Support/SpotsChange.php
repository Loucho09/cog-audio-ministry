<?php

namespace App\Support;

/** What ServiceSpots::save() changed, so undo() can put it back. Plain arrays, so the session can keep it. */
final readonly class SpotsChange
{
    /**
     * @param  string  $serviceName  the service the admin opened
     * @param  array<int, array<int, int>>  $before  service id => its spots before [duty role id => people]; the opened service first
     * @param  array<int, int>  $after  the spots every one of those services has now
     */
    public function __construct(
        public string $serviceName,
        public array $before,
        public array $after,
    ) {}

    /** @return list<int> */
    public function serviceIds(): array
    {
        return array_keys($this->before);
    }

    /** @return array{service_name: string, before: array<int, array<int, int>>, after: array<int, int>} */
    public function toArray(): array
    {
        return ['service_name' => $this->serviceName, 'before' => $this->before, 'after' => $this->after];
    }

    /** @param  array{service_name: string, before: array<int, array<int, int>>, after: array<int, int>}  $data */
    public static function fromArray(array $data): self
    {
        return new self($data['service_name'], $data['before'], $data['after']);
    }
}
