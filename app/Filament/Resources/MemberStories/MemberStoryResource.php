<?php

namespace App\Filament\Resources\MemberStories;

use App\Filament\Resources\MemberStories\Pages\CreateMemberStory;
use App\Filament\Resources\MemberStories\Pages\EditMemberStory;
use App\Filament\Resources\MemberStories\Pages\ListMemberStories;
use App\Models\MemberStory;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

/** Short member quotes for the homepage "Stories" chapter. Super-admin only (MemberStoryPolicy). */
class MemberStoryResource extends Resource
{
    protected static ?string $model = MemberStory::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChatBubbleBottomCenterText;

    protected static string|UnitEnum|null $navigationGroup = 'Setup';

    protected static ?string $navigationLabel = 'Member stories';

    protected static ?string $modelLabel = 'member story';

    protected static ?string $pluralModelLabel = 'member stories';

    protected static bool $hasTitleCaseModelLabel = false;

    protected static ?int $navigationSort = 5;

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            TextInput::make('name')->label('Member name')->required()->maxLength(120)
                ->helperText('Ask the member first before you share their story.'),
            TextInput::make('role_label')->label('How they serve')->maxLength(120)
                ->helperText('For example: Sound, Livestream. Optional.'),
            Textarea::make('quote')->label('Their story')->required()->rows(4)->maxLength(400)
                ->helperText('A few sentences in their own words. Up to 400 characters.'),
            TextInput::make('sort_order')->label('Order')->numeric()->integer()->minValue(0)->maxValue(65535)->default(0)->required()
                ->helperText('Lower numbers show first.'),
            Toggle::make('is_published')->label('Show on the homepage')->default(false),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->searchable()->weight('bold')
                    ->description(fn (MemberStory $record) => $record->role_label),
                TextColumn::make('quote')->limit(60)->color('gray')->visibleFrom('md'),
                IconColumn::make('is_published')->label('On homepage')->boolean(),
                TextColumn::make('sort_order')->label('Order')->sortable()->visibleFrom('lg'),
            ])
            ->defaultSort('sort_order')
            ->emptyStateHeading('No stories yet')
            ->emptyStateDescription('Add a short story from a member. It shows on the homepage once you turn on "Show on the homepage".')
            ->recordActions([
                EditAction::make()->label('Edit')->icon(null)->button()->outlined(),
                DeleteAction::make()->icon(null),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListMemberStories::route('/'),
            'create' => CreateMemberStory::route('/create'),
            'edit' => EditMemberStory::route('/{record}/edit'),
        ];
    }
}
