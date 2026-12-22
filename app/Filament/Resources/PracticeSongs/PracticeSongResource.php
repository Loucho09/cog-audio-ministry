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
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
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
                View::make('filament.practice-song-folder')->visibleOn('create'), // calls CreatePracticeSong::startFolder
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
                    ->hintAction(self::addPartsAction($songs))
                    ->columns(2)
                    ->schema([
                        // The upload box cannot show a file that another field uploaded, so such a row shows its name instead of an empty box.
                        TextEntry::make('part_name')
                            ->label($t('file'))
                            ->state(fn (TextEntry $component): ?string => self::partName($component->getContainer()->getRawState()['path'] ?? null))
                            ->visible(fn (TextEntry $component): bool => self::partName($component->getContainer()->getRawState()['path'] ?? null) !== null),
                        FileUpload::make('path')
                            ->label($t('file'))
                            ->helperText($t('file_hint'))
                            ->extraFieldWrapperAttributes(fn (FileUpload $component): array => self::partName($component->getRawState()) === null ? [] : ['style' => 'display: none'])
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

    /** Picks every part of a song at once. It only fills the rows below it: the admin checks the channels, then saves the song. */
    private static function addPartsAction(PracticeSongs $songs): Action
    {
        return Action::make('addParts')
            ->label(__('practice_songs.add_parts'))
            ->icon(Heroicon::OutlinedArrowUpTray)
            ->button()
            ->modalDescription(__('practice_songs.add_parts_hint'))
            ->modalSubmitActionLabel(__('practice_songs.add_parts_submit'))
            ->schema([
                FileUpload::make('files')
                    ->label(__('practice_songs.add_parts_files'))
                    ->helperText(__('practice_songs.add_parts_files_hint'))
                    ->multiple()
                    ->maxFiles(PracticeSongs::MAX_TRACKS)
                    ->disk(PhotoDisk::name())
                    ->storeFiles(false)
                    ->acceptedFileTypes(PracticeSongs::MIMES)
                    ->maxSize(PracticeSongs::MAX_KB)
                    ->required(),
            ])
            ->action(function (array $data, Repeater $component) use ($songs): void {
                // Drops the empty first row. A saved track ("record-…") stays even without its file, or saving would delete it.
                $rows = array_filter($component->getRawState() ?? [], fn (array $row, string $key) => filled($row['path'] ?? null) || str_starts_with($key, 'record-'), ARRAY_FILTER_USE_BOTH);
                $component->state([...$rows, ...$songs->rowsFromFiles($data['files'], array_column($rows, 'channel'))]);
            });
    }

    /** The name of a file added with "Add all parts at once" and not saved yet, else null. */
    private static function partName(mixed $path): ?string
    {
        $file = Arr::first(Arr::wrap($path), fn ($file, $key) => str_starts_with((string) $key, PracticeSongs::PART_KEY));

        return $file instanceof UploadedFile ? $file->getClientOriginalName() : null;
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
