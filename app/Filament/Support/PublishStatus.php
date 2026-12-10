<?php

namespace App\Filament\Support;

use Filament\Infolists\Components\TextEntry;
use Filament\Tables\Columns\TextColumn;

/** Shared "Published / Pending approval" badge for resources that use PublishGuard. */
class PublishStatus
{
    public static function label(bool $published): string
    {
        return $published ? 'Published' : 'Pending approval';
    }

    private static function look(string $state): StatusLook
    {
        return $state === 'Published' ? StatusLook::Good : StatusLook::NeedsYou;
    }

    public static function column(): TextColumn
    {
        return StatusLook::pill(TextColumn::make('publish_status'), fn (string $state) => self::look($state))
            ->label('Status')
            ->state(fn ($record) => self::label((bool) $record->is_published));
    }

    public static function entry(): TextEntry
    {
        return StatusLook::pill(TextEntry::make('summary_status'), fn (string $state) => self::look($state))
            ->label('Status')
            ->state(fn ($record) => self::label((bool) $record->is_published));
    }
}
