<?php

namespace App\Support;

/**
 * Text that goes into a Laravel mail line is parsed as Markdown. Escape names and other
 * user- or admin-typed text with this so it cannot form links or formatting in an official email.
 * Use it for the email only; in-app (bell) text stays plain.
 * < and > are not escaped here: the mail view already HTML-encodes them, and a backslash
 * before that entity would show as "&lt;" text in the email.
 */
final class MailText
{
    public static function escape(?string $text): string
    {
        $text = (string) $text;

        return preg_replace('/([\\\\`*_{}\[\]()#+\-.!|~:])/', '\\\\$1', $text) ?? $text;
    }
}
