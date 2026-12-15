<?php

namespace App\Filament\Pages;

use App\Filament\Resources\Users\UserResource;
use App\Filament\Support\NameColumn;
use App\Models\User;
use App\Support\ProfilePhoto;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * Admin page: each member's Facebook profile link beside their photo, name and branch, so admins know who they are.
 * Same rows as Members (UserResource::getEloquentQuery): branch admins see their branch, the super admin sees everyone.
 */
class FacebookLinks extends Page implements HasTable
{
    use InteractsWithTable;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedLink;

    protected static ?string $navigationLabel = 'Facebook links';

    protected static ?int $navigationSort = 5;

    protected static ?string $title = 'Facebook links';

    protected static ?string $slug = 'facebook-links';

    protected string $view = 'filament.pages.facebook-links';

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->hasAdminAccess();
    }

    public function getSubheading(): ?string
    {
        return __('admin_facebook.lead');
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('members')
                ->label(__('admin_facebook.members'))
                ->icon(Heroicon::OutlinedUsers)
                ->color('gray')
                ->url(UserResource::getUrl('index')),
        ];
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(fn (): Builder => UserResource::getEloquentQuery())
            ->columns([
                NameColumn::make('name')
                    ->label('Name')
                    ->person()
                    ->photo(fn (User $record) => ProfilePhoto::url($record))
                    ->details(fn (User $record) => [
                        $record->email,
                        ['lg', UserResource::isSuperAdmin() ? ($record->branch?->name ?? 'No branch') : null],
                    ])
                    ->searchable(['name', 'email'])
                    ->sortable(),
                TextColumn::make('facebook_url')
                    ->label(__('settings.facebook.heading'))
                    ->state(fn (User $record) => self::link($record) !== null ? __('admin_facebook.open') : null)
                    ->url(fn (User $record) => self::link($record), shouldOpenInNewTab: true)
                    ->icon(fn (User $record) => self::link($record) !== null ? Heroicon::OutlinedArrowTopRightOnSquare : null)
                    ->iconPosition('after')
                    ->color(fn (User $record) => self::link($record) !== null ? 'primary' : 'gray')
                    ->placeholder(__('settings.facebook.none'))
                    ->extraAttributes(['data-facebook-link' => true]),
                TextColumn::make('branch.name')
                    ->label('Branch')
                    ->placeholder('No branch')
                    ->sortable()
                    ->visible(fn () => UserResource::isSuperAdmin())
                    ->visibleFrom('lg'),
            ])
            ->filters([
                TernaryFilter::make('has_facebook')
                    ->label(__('admin_facebook.filter'))
                    ->trueLabel(__('admin_facebook.with_link'))
                    ->falseLabel(__('admin_facebook.without_link'))
                    ->queries(
                        true: fn (Builder $query) => $query->whereNotNull('facebook_url')->where('facebook_url', '!=', ''),
                        false: fn (Builder $query) => $query->where(fn (Builder $q) => $q->whereNull('facebook_url')->orWhere('facebook_url', '')),
                    ),
            ])
            ->defaultSort('name')
            ->searchPlaceholder('Search name or email')
            ->emptyStateHeading(__('admin_facebook.empty'));
    }

    /** Only full https links are opened (the saved link is checked when it is saved, too). */
    public static function link(User $record): ?string
    {
        $url = (string) $record->facebook_url;

        return str_starts_with($url, 'https://') ? $url : null;
    }
}
