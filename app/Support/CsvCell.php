<?php

namespace App\Support;

/** CSV injection guard shared by every spreadsheet download (DutyReport, RosterExport). */
final class CsvCell
{
    /** Stops spreadsheet apps from running a cell as a formula. */
    public static function safe(mixed $value): mixed
    {
        if (is_string($value) && in_array(self::withoutLeadingSpace($value)[0] ?? '', ['=', '+', '-', '@'], true)) {
            return "'".$value;
        }

        if (is_string($value) && in_array($value[0] ?? '', ["\t", "\r"], true)) {
            return "'".$value;
        }

        return $value;
    }

    /** Drops leading ASCII and Unicode spaces (NBSP, em space, zero-width space, BOM...) that spreadsheet apps skip. */
    private static function withoutLeadingSpace(string $value): string
    {
        return preg_replace('/^[\s\p{Z}\x{200B}-\x{200D}\x{2060}\x{FEFF}]+/u', '', $value) ?? ltrim($value, " \t\r\n");
    }
}
