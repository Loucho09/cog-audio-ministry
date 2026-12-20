<?php

namespace App\Filament\Resources\Equipment\RelationManagers;

use App\Enums\EquipmentCheckResult;
use App\Filament\Support\StatusLook;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** Read-only weekly check history, newest first. Checks are added only through App\Services\EquipmentChecks. */
class ChecksRelationManager extends RelationManager
{
    protected static string $relationship = 'checks';

    /** Also requires the item policy, so another branch item never opens this manager. */
    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return parent::canViewForRecord($ownerRecord, $pageClass)
            && (auth()->user()?->can('view', $ownerRecord) ?? false);
    }

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('gear_checks.history');
    }

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with('checker:id,name'))
            ->defaultSort('checked_at', 'desc')
            ->paginated([5, 10, 25])
            ->defaultPaginationPageOption(5)
            ->columns([
                TextColumn::make('checked_at')->label(__('gear_checks.checked'))
                    ->dateTime('M j, Y · g:i A', config('app.timezone'))
                    ->extraAttributes(['class' => 'cog-mono']),
                StatusLook::pill(TextColumn::make('result'), fn (EquipmentCheckResult $state) => $state === EquipmentCheckResult::Ok ? StatusLook::Good : StatusLook::Problem)
                    ->label(__('gear_checks.result'))
                    ->formatStateUsing(fn (EquipmentCheckResult $state) => $state->label()),
                TextColumn::make('checker.name')->label(__('gear_checks.checked_by'))->placeholder(__('gear_checks.deleted_account'))->visibleFrom('md'),
                TextColumn::make('note')->label(__('gear_checks.note'))->placeholder('-')->wrap()->visibleFrom('md'),
            ])
            ->emptyStateHeading(__('gear_checks.empty_heading'))
            ->emptyStateDescription(__('gear_checks.empty_body'));
    }
}
