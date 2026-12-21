<?php

namespace App\Filament\Resources\PracticeSongs;

use App\Filament\Resources\PracticeSongs\Pages\CreatePracticeSong;
use App\Filament\Resources\PracticeSongs\Pages\EditPracticeSong;
use App\Filament\Resources\PracticeSongs\Pages\ListPracticeSongs;
use App\Filament\Support\EmptyText;
use App\Models\PracticeSong;
use App\Models\PracticeSongTrack;
use App\Services\PracticeSongs;
use App\Support\PhotoDisk;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

/**
 * Songs for the mixer simulator (brain/Features/practice-songs.md). Super-admin and branch-admins add them; every branch
 * sees every song. Edit and delete follow PracticeSongPolicy. Files are stored by PracticeSongs::trackData, not by
 * the upload field, so each song's files sit in its own folder.
 */
class PracticeSongResource extends Resource
{
    protected static ?string $model = PracticeSong::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMusicalNote;

    protected static string|UnitEnum|null $navigationGroup = 'Gear & Training';

    protected static ?int $navigationSort = 6;

    protected static bool $hasTitleCaseModelLabel = false;

    public static function getNavigationLabel(): string
    {
        return __('practice_songs.nav');
    }

    public static function getModelLabel(): string
    {
        return __('practice_songs.model');
    }

    public static function getPluralModelLabel(): string
    {
        return __('practice_songs.plural');
    }

    public static function form(Schema $schema): Schema
    {
        $t = fn (string $key) => __('practice_songs.'.$key);
        $songs = app(PracticeSongs::class);
        $channels = $songs->channelOptions();

        return $schema
            ->columns(1)
            ->components([
                TextInput::make('title')->label($t('title'))->required()->maxLength(120),
                TextInput::make('artist')->label($t('artist'))->helperText($t('artist_hint'))->maxLength(120),
                Repeater::make('tracks')
                    ->label($t('tracks'))
                    ->helperText($t('tracks_hint'))
                    ->relationship()
                    ->orderColumn('sort')
                    ->default([['channel' => 'track']])
                    ->minItems(1)
                    ->maxItems(PracticeSongs::MAX_TRACKS)
                    ->addActionLabel($t('add_track'))
                    ->columns(2)
                    ->schema([
                        FileUpload::make('path')
                            ->label($t('file'))
                            ->helperText($t('file_hint'))
                            ->disk(PhotoDisk::name())
                            ->storeFiles(false) // PracticeSongs::trackData stores it under the song's own folder
                            ->acceptedFileTypes(PracticeSongs::MIMES)
                            ->maxSize(PracticeSongs::MAX_KB)
                            ->required(),
                        Select::make('channel')
                            ->label($t('channel'))
                            ->options($channels)
                            ->in(array_keys($channels))
                            ->distinct()
                            ->disableOptionsWhenSelectedInSiblingRepeaterItems()
                            ->required()
                            ->native(false),
                    ])
                    ->mutateRelationshipDataBeforeCreateUsing(fn (array $data, Repeater $component) => $songs->trackData($component->getRecord(), $data))
                    ->mutateRelationshipDataBeforeSaveUsing(fn (array $data, PracticeSongTrack $record) => $songs->trackData($record->song, $data, $record)),
            ]);
    }

    public static function table(Table $table): Table
    {
        $t = fn (string $key) => __('practice_songs.'.$key);

        return $table
            ->modifyQueryUsing(fn ($query) => $query->with('uploader')->withCount('tracks'))
            ->columns([
                TextColumn::make('title')->label($t('title'))->searchable()->sortable()->wrap(),
                TextColumn::make('artist')->label($t('artist'))->placeholder('-')->searchable()->visibleFrom('md'),
                TextColumn::make('tracks_count')->label($t('track_count'))->numeric(),
                TextColumn::make('uploader.name')->label($t('uploader'))->placeholder('-')->visibleFrom('lg'),
                TextColumn::make('created_at')->label($t('created'))->date('M j, Y')->sortable()->visibleFrom('md'),
            ])
            ->defaultSort('created_at', 'desc')
            ->searchPlaceholder($t('search'))
            ->emptyStateIcon(Heroicon::OutlinedMusicalNote)
            ->emptyStateHeading(EmptyText::heading($t('empty_heading')))
            ->emptyStateDescription(EmptyText::body($t('empty_body')))
            ->recordActions([
                EditAction::make()->icon(null)->color('primary')->button()->outlined(),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPracticeSongs::route('/'),
            'create' => CreatePracticeSong::route('/create'),
            'edit' => EditPracticeSong::route('/{record}/edit'),
        ];
    }
}
