<?php

namespace App\Filament\Resources\Skills;

use App\Filament\Resources\Skills\Pages\CreateSkill;
use App\Filament\Resources\Skills\Pages\EditSkill;
use App\Filament\Resources\Skills\Pages\ListSkills;
use App\Filament\Resources\TrainingRecords\TrainingRecordResource;
use App\Filament\Support\EmptyText;
use App\Filament\Support\NameColumn;
use App\Filament\Support\StatusLook;
use App\Models\Skill;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use UnitEnum;

class SkillResource extends Resource
{
    protected static ?string $model = Skill::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAcademicCap;

    protected static string|UnitEnum|null $navigationGroup = 'Gear & Training';

    protected static ?string $navigationLabel = 'Skills';

    protected static ?string $modelLabel = 'skill';

    /** Sentence case in titles and buttons ("Edit gear item", not "Edit Gear Item"), like the rest of the admin. */
    protected static bool $hasTitleCaseModelLabel = false;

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

    private static function isSuperAdmin(): bool
    {
        return (bool) auth()->user()?->hasRole('super-admin');
    }

    /** Training list filtered to one skill (branch admins cannot edit skills, so this is their row action). */
    public static function trainingUrl(Skill $skill): string
    {
        return TrainingRecordResource::getUrl('index', ['filters' => ['skill_id' => ['value' => $skill->getKey()]]]);
    }

    private static function recordsLabel(int $count): string
    {
        return trans_choice('terms.skills_list.records', $count, ['count' => $count]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                NameColumn::make('name')->searchable()
                    ->ringIcon(Heroicon::OutlinedAcademicCap)
                    ->details(fn (Skill $record) => [
                        $record->description ? Str::limit($record->description, 80) : null,
                        ['md', self::recordsLabel((int) $record->training_records_count)],
                        ['lg', __('terms.lists.order', ['number' => $record->sort_order])],
                    ]),
                TextColumn::make('sort_order')->label('Order')->sortable()->color('gray')
                    ->extraAttributes(['class' => 'cog-mono'])->visibleFrom('lg'),
                // Counted inside the viewer's branch only (super-admin sees all), same scope as the Training list.
                TextColumn::make('training_records_count')
                    ->counts(['trainingRecords' => fn (Builder $query) => $query->visibleTo(auth()->user())])
                    ->label('Records')
                    ->formatStateUsing(fn (int $state) => self::recordsLabel($state))
                    ->color('gray')
                    ->extraAttributes(['class' => 'cog-mono'])
                    ->sortable()
                    ->visibleFrom('md'),
                StatusLook::pill(TextColumn::make('is_active'), fn (bool $state) => $state ? StatusLook::Good : StatusLook::Off)
                    ->label('Status')
                    ->formatStateUsing(fn (bool $state) => $state ? __('terms.skills_list.active') : __('terms.skills_list.off')),
            ])
            ->defaultSort('sort_order')
            ->emptyStateIcon(Heroicon::OutlinedAcademicCap)
            ->emptyStateHeading(EmptyText::heading(__('terms.skills_list.empty_heading')))
            ->emptyStateDescription(EmptyText::body(fn () => self::isSuperAdmin()
                ? __('terms.skills_list.empty_body_super')
                : __('terms.skills_list.empty_body_admin')))
            ->emptyStateActions([
                CreateAction::make()
                    ->label(__('terms.skills_list.add'))
                    ->icon(null)
                    ->button(),
            ])
            // One outline button per row: Edit for whoever may edit skills, otherwise "See training" for that skill.
            ->recordActions([
                EditAction::make()
                    ->label('Edit')
                    ->icon(null)
                    ->color('primary')
                    ->button()
                    ->outlined(),
                Action::make('seeTraining')
                    ->label(__('terms.skills_list.see_training'))
                    ->color('primary')
                    ->button()
                    ->outlined()
                    ->url(fn (Skill $record) => self::trainingUrl($record))
                    ->visible(fn (Skill $record) => ! self::canEdit($record) && TrainingRecordResource::canViewAny()),
            ]);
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
