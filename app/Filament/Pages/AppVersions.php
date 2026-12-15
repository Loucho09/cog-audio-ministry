<?php

namespace App\Filament\Pages;

use App\Models\AppVersion;
use BackedEnum;
use Filament\Forms\Components\Field;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

/**
 * Admin > App versions (brain/Features/android-app.md, "App version control"): the latest and minimum version of each app, the
 * download link, the message members see and "Require the latest version". Phones follow it the next time they open or come back,
 * without a new app release (App\Support\AppUpdate). Super admin only: it applies to every church.
 *
 * @property-read Schema $form
 */
class AppVersions extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDevicePhoneMobile;

    protected static string|UnitEnum|null $navigationGroup = 'Setup';

    protected static ?int $navigationSort = 90;

    protected static ?string $navigationLabel = 'App versions';

    protected static ?string $title = 'App versions';

    protected static ?string $slug = 'app-versions';

    protected string $view = 'filament.pages.app-versions';

    /** @var array<string, array<string, mixed>> */
    public ?array $data = [];

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->hasRole('super-admin');
    }

    public function getSubheading(): ?string
    {
        return __('app_update.admin.lead');
    }

    public function mount(): void
    {
        $this->form->fill([
            'android' => $this->current('android', config('ministry.android.version'), config('ministry.android.version_name'), config('ministry.android.download_url'), true),
            'ios' => $this->current('ios', config('ministry.iphone.version'), null, config('ministry.iphone.manifest_url'), false),
        ]);
    }

    /** What is saved, or else what the environment says today, so the first save keeps it. */
    private function current(string $platform, mixed $version, mixed $name, mixed $url, bool $forceAll): array
    {
        $saved = AppVersion::for($platform);
        $latest = max(0, (int) filter_var($version, FILTER_VALIDATE_INT));

        return $saved?->only(['latest_version', 'latest_version_name', 'minimum_version', 'download_url', 'message', 'force_update']) ?? [
            'latest_version' => $latest,
            'latest_version_name' => $name ?: null,
            'minimum_version' => $forceAll ? $latest : 0,
            'download_url' => $url ?: null,
            'message' => null,
            'force_update' => false,
        ];
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Tabs::make('apps')->tabs([
                    Tab::make('Android')->schema($this->fields('android', 'https://…/cog-audio-5.apk', __('app_update.admin.android_link_help'), '#\Ahttps://\S+\z#i')),
                    Tab::make('iPhone')->schema($this->fields('ios', 'https://…/manifest.plist', __('app_update.admin.ios_link_help'), '#\Ahttps://\S+\.plist\z#i')),
                ]),
            ])
            ->statePath('data');
    }

    /** @return list<Component|Field> */
    private function fields(string $platform, string $placeholder, string $linkHelp, string $linkPattern): array
    {
        return [
            Grid::make(['default' => 1, 'sm' => 2])->schema([
                TextInput::make("{$platform}.latest_version")
                    ->label(__('app_update.admin.latest'))
                    ->helperText(__('app_update.admin.latest_help'))
                    ->required()->integer()->minValue(0)->maxValue(2_100_000_000),
                TextInput::make("{$platform}.latest_version_name")
                    ->label(__('app_update.admin.name'))
                    ->placeholder('0.5')
                    ->maxLength(20)->regex('/\A[0-9A-Za-z.\-]{1,20}\z/'),
            ]),
            TextInput::make("{$platform}.minimum_version")
                ->label(__('app_update.admin.minimum'))
                ->helperText(__('app_update.admin.minimum_help'))
                ->required()->integer()->minValue(0)
                ->lte("{$platform}.latest_version"),
            TextInput::make("{$platform}.download_url")
                ->label(__('app_update.admin.link'))
                ->helperText($linkHelp)
                ->placeholder($placeholder)
                ->maxLength(500)->url()->regex($linkPattern)
                ->required(fn (Get $get): bool => (int) $get("{$platform}.latest_version") > 0),
            Textarea::make("{$platform}.message")
                ->label(__('app_update.admin.message'))
                ->helperText(__('app_update.admin.message_help'))
                ->rows(2)->maxLength(240),
            Toggle::make("{$platform}.force_update")
                ->label(__('app_update.admin.force'))
                ->helperText(__('app_update.admin.force_help')),
        ];
    }

    public function save(): void
    {
        $state = $this->form->getState();

        foreach (AppVersion::PLATFORMS as $platform) {
            $rules = $state[$platform];
            AppVersion::query()->updateOrCreate(['platform' => $platform], [
                'latest_version' => (int) $rules['latest_version'],
                'latest_version_name' => filled($rules['latest_version_name'] ?? null) ? trim($rules['latest_version_name']) : null,
                'minimum_version' => (int) $rules['minimum_version'],
                'download_url' => filled($rules['download_url'] ?? null) ? trim($rules['download_url']) : null,
                'message' => filled($rules['message'] ?? null) ? trim($rules['message']) : null,
                'force_update' => (bool) ($rules['force_update'] ?? false),
                'updated_by' => auth()->id(),
            ]);
        }

        Notification::make()->success()->title(__('app_update.admin.saved'))->send();
    }
}
