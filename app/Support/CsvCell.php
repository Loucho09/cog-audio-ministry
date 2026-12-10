<?php

namespace App\Support;

/** CSV injection guard shared by every spreadsheet download (DutyReport, RosterExport). */
final class CsvCell
{
    /** Spaces (ASCII, NBSP, em space, zero-width space, BOM...) that spreadsheet apps skip, as a regex character list. */
    private const SPACES = '\s\p{Z}\x{200B}-\x{200D}\x{2060}\x{FEFF}';

    /** Stops spreadsheet apps from running a cell, or a part of it, as a formula. */
    public static function safe(mixed $value): mixed
    {
        if (! is_string($value)) {
            return $value;
        }

        $value = self::guardAfterSeparators($value);

        if (in_array(self::withoutLeadingSpace($value)[0] ?? '', ['=', '+', '-', '@'], true)) {
            return "'".$value;
        }

        if (in_array($value[0] ?? '', ["\t", "\r"], true)) {
            return "'".$value;
        }

        return $value;
    }

    /**
     * Some spreadsheet setups also start a new cell at ";" (or at a tab or line break), so a formula
     * right after one gets its own quote mark: "A;=1+1" becomes "A;'=1+1".
     */
    private static function guardAfterSeparators(string $value): string
    {
        return preg_replace('/([;\t\r\n]['.self::SPACES.'"]*)(?=[=+\-@])/u', "$1'", $value) ?? $value;
    }

    private static function withoutLeadingSpace(string $value): string
    {
        return preg_replace('/^['.self::SPACES.']+/u', '', $value) ?? ltrim($value, " \t\r\n");
    }
}
