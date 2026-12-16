<?php

namespace App\Filament\Resources\Users\Schemas;

use App\Filament\Resources\Services\ServiceResource;
use App\Models\RegularDuty;
use App\Models\User;
use App\Services\RosterEvents;
use Filament\Actions\Action;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Support\Enums\Size;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Carbon;

/**
 * "Regular duties" on the member edit page (brain/Features/regular-volunteers.md). It only shows choices; every rule is in
 * App\Services\RegularVolunteers, which EditUser calls on save.
 */
final class RegularDutiesSection
{
    public static function make(): Section
    {
        return Section::make(__('roster.regulars.heading'))
            ->extraAttributes(['data-member-section' => 'duties'])
            ->description(__('roster.regulars.hint'))
            ->icon(Heroicon::OutlinedArrowPath)
            ->visible(fn (string $operation, ?User $record) => $operation === 'edit' && self::isFor($record))
            ->schema([
                Repeater::make('regular_duties')
                    ->hiddenLabel()
                    ->addActionLabel(__('roster.regulars.add'))
                    ->deleteAction(fn (Action $action) => $action->label(__('roster.regulars.remove'))->size(Size::ExtraLarge))
                    ->reorderable(false)
                    ->defaultItems(0)
                    ->columns(['default' => 1, 'md' => 2])
                    ->helperText(fn (?User $record) => self::hint($record))
                    ->schema([
                        Select::make('service_id')
                            ->label(__('roster.regulars.service'))
                            ->options(fn (?User $record) => array_column(self::choices($record), 'label', 'id'))
                            // Shown but not pickable, so the admin sees why it is missing (the hint says what to do).
                            ->disableOptionWhen(fn (string $value, ?User $record) => (self::choices($record)[$value]['roles'] ?? []) === [])
                            ->live()
                            ->afterStateUpdated(function (Get $get, Set $set, ?string $state, User $record): void {
                                if (! isset(self::choices($record)[$state]['roles'][$get('duty_role_id')])) {
                                    $set('duty_role_id', null);
                                }
                            })
                            ->required(),
                        Select::make('duty_role_id')
                            ->label(__('roster.regulars.role'))
                            ->options(fn (Get $get, ?User $record) => self::choices($record)[$get('service_id')]['roles'] ?? [])
                            ->disabled(fn (Get $get) => blank($get('service_id')))
                            ->dehydrated()
                            ->required(),
                    ]),
                Checkbox::make('tell_regular')
                    ->label(__('roster.regulars.tell_now'))
                    ->extraFieldWrapperAttributes(['class' => 'cog-tap-check']),
            ]);
    }

    /**
     * What the section shows when the page opens.
     *
     * @return array{regular_duties: list<array{service_id: int, duty_role_id: int}>, tell_regular: bool}
     */
    public static function state(User $member): array
    {
        return [
            'regular_duties' => $member->regularDuties()->orderBy('id')->get()
                ->map(fn (RegularDuty $regular) => $regular->only(['service_id', 'duty_role_id']))->all(),
            'tell_regular' => true,
        ];
    }

    /** Plain members with a branch only: admins never serve. */
    private static function isFor(?User $member): bool
    {
        return $member?->branch_id !== null && $member->hasRole('member') && ! $member->isAdminRole();
    }

    private static function hint(?User $member): ?string
    {
        $choices = self::choices($member);

        return match (true) {
            $choices === [] => __('roster.regulars.no_services'),
            in_array([], array_column($choices, 'roles'), true) => __('roster.regulars.no_spots_hint'),
            default => null,
        };
    }

    /**
     * The branch's weekly services with the duties each one has spots for, plus whatever this member already has (a service or
     * duty that is no longer used stays listed, so it never blocks saving the rest of the page). Read once per request.
     *
     * @return array<int, array{id: int, label: string, roles: array<int, string>}>
     */
    private static function choices(?User $member): array
    {
        if (! self::isFor($member)) {
            return []; // Filament also asks while the section is hidden (new member, admins)
        }

        $attributes = request()->attributes;
        $key = 'regular-duties.choices.'.$member->id;

        if ($attributes->has($key)) {
            return $attributes->get($key);
        }

        ['services' => $services, 'roles' => $roles] = app(RosterEvents::class)->choices(auth()->user(), $member->branch);
        $names = array_column($roles, 'name', 'id');
        $choices = [];

        foreach ($services as $service) {
            $label = self::label($service['day'], $service['time'], $service['name']);
            $choices[$service['id']] = [
                'id' => $service['id'],
                'label' => $service['slots'] === [] ? __('roster.regulars.no_spots_option', ['name' => $label]) : $label,
                'roles' => array_intersect_key($names, $service['slots']),
            ];
        }

        foreach ($member->regularDuties()->with(['service', 'dutyRole'])->get() as $regular) {
            $service = $regular->service;
            $choices[$service->id] ??= [
                'id' => $service->id,
                'label' => __('roster.regulars.gone_option', ['name' => self::label($service->day_of_week, $service->start_time, $service->name)]),
                'roles' => [],
            ];
            $choices[$service->id]['roles'][$regular->duty_role_id] ??= __('roster.regulars.gone_option', ['name' => $regular->dutyRole->name]);
        }

        $attributes->set($key, $choices);

        return $choices;
    }

    /** "Sun 7:30 PM · Sunday Service": the short day, so it fits a phone. */
    private static function label(int $day, string $time, string $name): string
    {
        return substr(ServiceResource::DAYS[$day], 0, 3).' '.Carbon::parse($time)->format('g:i A').' · '.$name;
    }
}
