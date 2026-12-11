<?php

namespace App\Filament\Support;

use App\Models\TeamMember;
use Filament\Infolists\Components\TextEntry;
use Filament\Tables\Columns\TextColumn;

/** Where a team member stands for the homepage Team section (shown to everyone who is featured and published, see HomepageTeam). */
enum HomepageStatus
{
    case Shown;
    case Waiting;
    case NotFeatured;

    public static function of(TeamMember $member): self
    {
        return match (true) {
            ! $member->is_featured => self::NotFeatured,
            $member->is_published => self::Shown,
            default => self::Waiting,
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::Shown => __('terms.team_list.status_shown'),
            self::Waiting => __('terms.team_list.status_waiting'),
            self::NotFeatured => __('terms.team_list.status_not_featured'),
        };
    }

    private function look(): StatusLook
    {
        return match ($this) {
            self::Shown => StatusLook::Good,
            self::Waiting => StatusLook::NeedsYou,
            self::NotFeatured => StatusLook::Off,
        };
    }

    public static function column(): TextColumn
    {
        return self::pill(TextColumn::make('publish_status'));
    }

    public static function entry(): TextEntry
    {
        return self::pill(TextEntry::make('summary_status'));
    }

    private static function pill(TextColumn|TextEntry $component): TextColumn|TextEntry
    {
        return StatusLook::pill($component, fn (string $state, TeamMember $record) => self::of($record)->look())
            ->label('Status')
            ->state(fn (TeamMember $record) => self::of($record)->label());
    }
}
