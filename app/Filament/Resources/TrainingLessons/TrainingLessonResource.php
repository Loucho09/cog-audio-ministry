<?php

namespace App\Filament\Resources\TrainingLessons;

use App\Filament\Resources\TrainingLessons\Pages\EditTrainingLesson;
use App\Filament\Resources\TrainingLessons\Pages\ListTrainingLessons;
use App\Filament\Support\EmptyText;
use App\Filament\Support\NameColumn;
use App\Models\TrainingLesson;
use App\Services\TrainingLessons;
use BackedEnum;
use Closure;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use UnitEnum;

/**
 * Lesson text and quiz questions (Training v2 slice 2). Super-admin only (TrainingLessonPolicy + Gate::before).
 * No create or delete: a lesson needs a mixer guide in config/training.php, so lessons are unpublished instead.
 * Saving goes through TrainingLessons::updateContent, which checks the same rules again.
 */
class TrainingLessonResource extends Resource
{
    protected static ?string $model = TrainingLesson::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBookOpen;

    protected static string|UnitEnum|null $navigationGroup = 'Gear & Training';

    protected static ?int $navigationSort = 5;

    protected static bool $hasTitleCaseModelLabel = false;

    public static function getNavigationLabel(): string
    {
        return __('training.admin.nav');
    }

    public static function getModelLabel(): string
    {
        return __('training.admin.model');
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function canDeleteAny(): bool
    {
        return false;
    }

    public static function form(Schema $schema): Schema
    {
        $t = fn (string $key) => __('training.admin.'.$key);
        $plain = 'not_regex:/<[^>]*>/'; // plain text only, same rule as TrainingLessons::updateContent

        return $schema->columns(1)->components([
            TextInput::make('title')->label($t('title'))->helperText($t('title_hint'))->required()->maxLength(120)->rule($plain),
            Textarea::make('summary')->label($t('summary'))->helperText($t('summary_hint'))->required()->maxLength(300)->rule($plain)->rows(2),
            TextInput::make('minutes')->label($t('minutes'))->helperText($t('minutes_hint'))->numeric()->integer()->minValue(1)->maxValue(60)->required(),
            TextInput::make('position')->label($t('position'))->helperText($t('position_hint'))->numeric()->integer()->minValue(0)->maxValue(1000)->required(),
            Toggle::make('published')->label($t('published'))->helperText($t('published_hint')),
            Repeater::make('questions')->label($t('questions'))->helperText($t('questions_hint'))
                ->minItems(1)->maxItems(8)->reorderable()->collapsible()
                // Same rule as TrainingLessons::updateContent: a published lesson keeps at least one asked question.
                ->rule(fn (Get $get): Closure => function (string $attribute, mixed $value, Closure $fail) use ($get) {
                    if ($get('published') && ! TrainingLessons::hasActiveQuestion($value)) {
                        $fail(__('training.admin.needs_active_question'));
                    }
                })
                ->itemLabel(fn (array $state) => Str::limit((string) ($state['question'] ?? ''), 60) ?: null)
                ->schema([
                    TextInput::make('question')->label($t('question'))->required()->maxLength(300)->rule($plain),
                    Repeater::make('options')->label($t('options'))
                        ->simple(TextInput::make('option')->label($t('option'))->required()->maxLength(150)->rule($plain)->live(onBlur: true))
                        // No drag: the right answer is stored by position, so moving answers would change it.
                        ->minItems(2)->maxItems(5)->reorderable(false)->live()
                        // The right answer is stored by position: deleting an answer could silently move it, so pick it again.
                        ->deleteAction(fn (Action $action) => $action->after(fn (Set $set) => $set('correct', null)))
                        ->rule(fn (): Closure => function (string $attribute, mixed $value, Closure $fail) {
                            if (TrainingLessons::hasDuplicateOptions($value)) {
                                $fail(__('training.admin.duplicate_options'));
                            }
                        }),
                    Select::make('correct')->label($t('correct'))->helperText($t('correct_hint'))->required()->native(false)
                        ->options(fn (Get $get) => self::answerChoices($get('options'))),
                    Toggle::make('active')->label($t('active'))->default(true),
                ]),
        ]);
    }

    /** "1. text" per answer, keyed 1-based (the page turns it back into the 0-based correct_index). */
    private static function answerChoices(mixed $options): array
    {
        return collect(is_array($options) ? $options : [])->values()
            ->mapWithKeys(fn (mixed $option, int $i) => [$i + 1 => ($i + 1).'. '.Str::limit((string) (is_array($option) ? reset($option) : $option), 60)])
            ->all();
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('position')->label(__('training.admin.order'))->color('gray')->extraAttributes(['class' => 'cog-mono']),
                NameColumn::make('title')->ringIcon(Heroicon::OutlinedBookOpen)
                    ->details(fn (TrainingLesson $record) => [Str::limit($record->summary, 80)]),
                TextColumn::make('questions_count')->counts('questions')->label(__('training.admin.question_count'))
                    ->formatStateUsing(fn (int $state) => trans_choice('training.admin.question_count_value', $state, ['count' => $state]))
                    ->color('gray')->extraAttributes(['class' => 'cog-mono'])->visibleFrom('md'),
                // Drag-reorder writes position directly. The toggle goes through TrainingLessons::setPublished, which refuses
                // to publish a lesson with no asked question.
                ToggleColumn::make('published')->label(__('training.admin.published'))
                    ->updateStateUsing(function (TrainingLesson $record, bool $state) {
                        try {
                            app(TrainingLessons::class)->setPublished($record->key, $state);
                        } catch (ValidationException $e) {
                            Notification::make()->danger()->title(__('training.admin.not_published'))->body(collect($e->errors())->flatten()->first())->send();
                        }

                        return $record->refresh()->published;
                    }),
            ])
            ->defaultSort('position')
            ->reorderable('position')
            ->paginated(false)
            ->emptyStateIcon(Heroicon::OutlinedBookOpen)
            ->emptyStateHeading(EmptyText::heading(__('training.admin.empty_heading')))
            ->emptyStateDescription(EmptyText::body(__('training.admin.empty_body')))
            ->recordActions([
                EditAction::make()->label('Edit')->icon(null)->color('primary')->button()->outlined(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListTrainingLessons::route('/'),
            'edit' => EditTrainingLesson::route('/{record}/edit'),
        ];
    }
}
