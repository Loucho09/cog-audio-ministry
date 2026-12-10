<?php

namespace App\Support\Roster;

/** One duty role row of a day block: one cell and one open-spot count per column. */
final readonly class SheetRow
{
    /**
     * @param  list<string>  $cells  names joined with " / ", '' when nobody
     * @param  list<int>  $gaps  open spots per column
     */
    public function __construct(
        public string $role,
        public array $cells,
        public array $gaps,
    ) {}

    /** @return array{role:string, cells:list<string>, gaps:list<int>} */
    public function toArray(): array
    {
        return ['role' => $this->role, 'cells' => $this->cells, 'gaps' => $this->gaps];
    }
}
