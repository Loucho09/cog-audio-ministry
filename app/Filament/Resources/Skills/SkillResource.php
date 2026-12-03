<?php

namespace App\Filament\Resources\Skills;

use App\Filament\Resources\Skills\Pages\CreateSkill;
use App\Filament\Resources\Skills\Pages\EditSkill;
use App\Filament\Resources\Skills\Pages\ListSkills;
use App\Models\Skill;
use BackedEnum;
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
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class SkillResource extends Resource
{
    protected static ?string $model = Skill::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAcademicCap;

    protected static string|UnitEnum|null $navigationGroup = 'Gear & Training';

    protected static ?string $navigationLabel = 'Skills';

    protected static ?string $modelLabel = 'skill';

    protected static ?int $navigationSort = 3;

    /** Gate::before lets super-admin through the policy, so the "in use" rule lives here too. */
    public static function canDelete(Model $record): bool
    {
        return parent::canDelete($record) && ! $record->trainingRecords()->exists();
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            TextInput::make('name')->label(__('terms.admin_form.skill_name'))->helperText(__('terms.admin_form.skill_name_hint'))->required()->maxLength(120)->unique(ignoreRecord: true),
            Textarea::make('description')->label(__('terms.admin_form.skill_about'))->helperText(__('terms.admin_form.skill_about_hint'))->rows(3)->maxLength(1000),
            TextInput::make('sort_order')->label(__('terms.admin_form.skill_order'))->helperText(__('terms.admin_form.skill_order_hint'))->numeric()->integer()->minValue(0)->maxValue(65535)->default(0)->required(),
            Toggle::make('is_active')->label('Active')->default(true)
                ->helperText('Turn off to retire a skill. Old records keep it.'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->searchable()->weight('semibold'),
                TextColumn::make('sort_order')->label('Order')->sortable(),
                IconColumn::make('is_active')->label('Active')->boolean(),
                TextColumn::make('training_records_count')->counts('trainingRecords')->label('Records'),
            ])
            ->defaultSort('sort_order')
            ->recordActions([EditAction::make()->iconButton()->tooltip('Edit')]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListSkills::route('/'),
            'create' => CreateSkill::route('/create'),
            'edit' => EditSkill::route('/{record}/edit'),
        ];
    }
}
