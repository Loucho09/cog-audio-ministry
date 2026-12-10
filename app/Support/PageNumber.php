<?php

namespace App\Support;

use App\Filament\Pages\Reports;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

/**
 * The big number beside the title of an admin panel page (components/admin-number, brain/Features/accounts-platinum.md).
 * One place decides it, so list pages need no code of their own.
 */
class PageNumber
{
    /**
     * List page: the rows the list shows now (current tab, filters, search), from the records the table loads anyway.
     * It is the table's own query, so it is branch scoped like the rows. Reports: the duties in the chosen period.
     * Null = this page has no number (create, edit, view, or a period that cannot be used).
     */
    public static function for(?object $page): ?int
    {
        return match (true) {
            $page instanceof ListRecords => self::rows($page),
            $page instanceof Reports => $page->dutyTotal(),
            default => null,
        };
    }

    private static function rows(ListRecords $page): int
    {
        $records = $page->getTableRecords();

        return match (true) {
            $records instanceof LengthAwarePaginator => $records->total(),
            // Not paginated, or a list being reordered: every row is loaded.
            $records instanceof Collection => $records->count(),
            // Simple and cursor pages do not know their total: Filament counts the same filtered query.
            default => $page->getAllTableRecordsCount(),
        };
    }
}
