<?php

namespace App\Support\Roster;

/** One date block of the printed schedule. */
final readonly class SheetDay
{
    /**
     * @param  string  $date  Y-m-d (local time)
     * @param  list<SheetColumn>  $columns
     * @param  list<SheetRow>  $rows
     */
    public function __construct(
        public string $date,
        public string $label,
        public array $columns,
        public array $rows,
    ) {}

    /** The PREACHER row shows only when a column of this day has a preacher. */
    public function hasPreacher(): bool
    {
        foreach ($this->columns as $column) {
            if (filled($column->preacher)) {
                return true;
            }
        }

        return false;
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'date' => $this->date,
            'label' => $this->label,
            'hasPreacher' => $this->hasPreacher(),
            'columns' => array_map(fn (SheetColumn $c) => $c->toArray(), $this->columns),
            'rows' => array_map(fn (SheetRow $r) => $r->toArray(), $this->rows),
        ];
    }
}
