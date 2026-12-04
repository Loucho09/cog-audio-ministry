<?php

namespace App\Filament\Resources\Events\Pages;

use App\Exceptions\RosterRuleViolation;
use App\Filament\Resources\Events\EventResource;
use App\Models\Branch;
use App\Services\EventGenerator;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;

class ListEvents extends ListRecords
{
    protected static string $resource = EventResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('generate')
                ->label(__('terms.board.create_month'))
                // Outline: "New event" is the page's one filled button.
                ->color('gray')
                ->outlined()
                ->modalDescription('Creates events from the active service schedule. Dates already covered are skipped. Up to 3 months at a time.')
                // The empty week board links here with ?action=generate (Filament opens this form) and its branch in actionArguments.
                // Filled with this month (from today, since past dates are not allowed) and the board's branch.
                ->fillForm(function (array $arguments): array {
                    $today = today(config('app.timezone'));

                    return array_filter([
                        'branch_id' => $arguments['branch'] ?? null,
                        'from' => $today->toDateString(),
                        'to' => $today->copy()->endOfMonth()->toDateString(),
                    ]);
                })
                ->schema([
                    Select::make('branch_id')
                        ->label('Branch')
                        ->options(fn () => Branch::query()->orderBy('name')->pluck('name', 'id'))
                        ->required()
                        ->searchable()
                        ->visible(fn () => EventResource::isSuperAdmin()),
                    DatePicker::make('from')->required()->native(false)->minDate(fn () => today(config('app.timezone'))),
                    DatePicker::make('to')->required()->native(false)->minDate(fn () => today(config('app.timezone')))->afterOrEqual('from'),
                ])
                ->action(function (array $data): void {
                    $branchId = EventResource::isSuperAdmin() ? $data['branch_id'] : auth()->user()->branch_id;
                    $branch = Branch::query()->findOrFail($branchId);
                    $tz = config('app.timezone');

                    try {
                        $count = app(EventGenerator::class)->generate(
                            $branch,
                            CarbonImmutable::parse($data['from'], $tz),
                            CarbonImmutable::parse($data['to'], $tz),
                        );
                    } catch (RosterRuleViolation $e) {
                        Notification::make()->danger()->title($e->getMessage())->send();

                        return;
                    }

                    Notification::make()->success()->title("{$count} events created")->send();
                }),
            CreateAction::make()->label('New event')->icon(null),
        ];
    }
}
