<?php

namespace App\Filament\Resources\ProblemReports;

use App\Filament\Resources\ProblemReports\Pages\ListProblemReports;
use App\Filament\Resources\ProblemReports\Pages\ViewProblemReport;
use App\Models\ProblemReport;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

/** "Report a problem" inbox for super-admin (ProblemReportPolicy). Reports are read and marked fixed, never edited. */
class ProblemReportResource extends Resource
{
    protected static ?string $model = ProblemReport::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedExclamationCircle;

    protected static string|UnitEnum|null $navigationGroup = 'Setup';

    protected static ?string $navigationLabel = 'Problem reports';

    protected static ?string $modelLabel = 'problem report';

    protected static bool $hasTitleCaseModelLabel = false;

    protected static ?int $navigationSort = 6;

    /** Open reports, counted live (only super-admin sees this menu item). */
    public static function getNavigationBadge(): ?string
    {
        if (auth()->user() === null) {
            return null;
        }

        $count = ProblemReport::query()->whereNull('resolved_at')->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): string|array|null
    {
        return 'danger';
    }

    public static function resolveAction(): Action
    {
        return Action::make('resolve')
            ->label(fn (ProblemReport $record) => $record->resolved_at ? 'Reopen' : 'Mark as fixed')
            ->color('primary')
            ->button()
            ->outlined()
            ->action(function (ProblemReport $record): void {
                $record->resolved_at = $record->resolved_at ? null : now();
                $record->save();
            });
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            TextEntry::make('user.name')->label('From')->placeholder('Removed account'),
            TextEntry::make('created_at')->label('Sent')->dateTime(),
            TextEntry::make('page_url')->label('Page')->placeholder('Not given'),
            TextEntry::make('message')->label('Message'),
            TextEntry::make('resolved_at')->label('Fixed')->dateTime()->placeholder('Not yet'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with('user:id,name'))
            ->columns([
                TextColumn::make('message')->limit(70)->weight('bold')->searchable()
                    ->description(fn (ProblemReport $record) => $record->user?->name),
                TextColumn::make('page_url')->label('Page')->color('gray')->visibleFrom('lg'),
                TextColumn::make('created_at')->label('Sent')->since()->sortable()->visibleFrom('md'),
                TextColumn::make('resolved_at')->label('Status')->badge()
                    ->state(fn (ProblemReport $record) => $record->resolved_at ? 'Fixed' : 'Open')
                    ->color(fn (string $state) => $state === 'Fixed' ? 'success' : 'warning'),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                TernaryFilter::make('resolved_at')->label('Fixed')->nullable(),
            ])
            ->emptyStateHeading('No problem reports')
            ->emptyStateDescription('When a member or admin uses "Report a problem", it shows here.')
            ->recordActions([
                ViewAction::make()->label('Open')->icon(null)->button()->outlined(),
                self::resolveAction(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListProblemReports::route('/'),
            'view' => ViewProblemReport::route('/{record}'),
        ];
    }
}
