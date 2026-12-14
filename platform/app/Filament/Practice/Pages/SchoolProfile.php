<?php

declare(strict_types=1);

namespace App\Filament\Practice\Pages;

use App\Domain\Directory\SchoolGallery;
use App\Filament\Practice\Support\PracticeNavigationGroup;
use App\Models\User;
use App\Support\Geo\Filament\GeoFields;
use App\Support\Tenancy\TenantContext;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use UnitEnum;

/** Javni profil skole za imenik (opis, grad, kontakt, radno vrijeme). Samo vlasnik/administrator; bez licnih podataka polaznika. */
final class SchoolProfile extends Page
{
    protected static ?string $slug = 'profil-skole';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingStorefront;

    protected static string|UnitEnum|null $navigationGroup = PracticeNavigationGroup::Billing;

    protected string $view = 'filament.practice.school-profile';

    public static function canAccess(): bool
    {
        $user = auth()->user();
        $organizationId = app(TenantContext::class)->id();

        return $user instanceof User && $organizationId !== null
            && $user->organizationMemberships()->where('organization_id', $organizationId)->whereIn('role', ['owner', 'admin'])
                ->where('active_from', '<=', today())->where(fn ($q) => $q->whereNull('active_until')->orWhere('active_until', '>=', today()))->exists();
    }

    public static function getNavigationLabel(): string
    {
        return __('hybrid.profile.title');
    }

    public function getTitle(): string
    {
        return __('hybrid.profile.title');
    }

    /** @return array<string, mixed> */
    protected function getViewData(): array
    {
        abort_unless(self::canAccess(), 403);

        $organizationId = (string) app(TenantContext::class)->id();

        return ['school' => DB::table('organizations')->where('id', $organizationId)->first(), 'gallery' => app(SchoolGallery::class)->forSchool($organizationId)];
    }

    public function removeImage(string $imageId): void
    {
        abort_unless(self::canAccess(), 403);
        $organizationId = (string) app(TenantContext::class)->id();
        if (app(SchoolGallery::class)->remove($organizationId, $imageId)) {
            $this->audit('school.gallery_image_removed', $imageId);
            Notification::make()->success()->title(__('gallery.removed'))->send();
        }
    }

    private function audit(string $action, string $resourceId): void
    {
        $organizationId = (string) app(TenantContext::class)->id();
        DB::table('access_audit_logs')->insert([
            'actor_user_id' => auth()->id(), 'acting_organization_id' => $organizationId, 'action' => $action,
            'resource_type' => 'school_gallery_image', 'resource_id' => $resourceId,
        ]);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('addImage')->label(__('gallery.add'))->icon(Heroicon::OutlinedPhoto)->color('gray')->modalDescription(__('gallery.help', ['max' => SchoolGallery::MAX_IMAGES]))
                ->schema([
                    FileUpload::make('photo')->label(__('gallery.file'))->required()->disk('local')->directory('gallery-tmp')->visibility('private')
                        ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])->maxSize(SchoolGallery::MAX_UPLOAD_BYTES / 1024),
                    TextInput::make('caption')->label(__('gallery.caption'))->maxLength(160),
                ])
                ->action(function (array $data): void {
                    abort_unless(self::canAccess(), 403);
                    $organizationId = (string) app(TenantContext::class)->id();
                    $path = is_string($data['photo'] ?? null) ? $data['photo'] : '';
                    try {
                        $binary = $path !== '' && str_starts_with($path, 'gallery-tmp/') ? Storage::disk('local')->get($path) : null;
                        $id = app(SchoolGallery::class)->add($organizationId, (string) $binary, is_string($data['caption'] ?? null) ? $data['caption'] : null);
                        $this->audit('school.gallery_image_added', $id);
                        Notification::make()->success()->title(__('gallery.added'))->send();
                    } catch (InvalidArgumentException $e) {
                        Notification::make()->danger()->title(__('gallery.'.$e->getMessage(), ['max' => SchoolGallery::MAX_IMAGES]))->send();
                    } finally {
                        if ($path !== '' && str_starts_with($path, 'gallery-tmp/')) {
                            Storage::disk('local')->delete($path);
                        }
                    }
                }),
            Action::make('edit')->modalDescription(__('hybrid.profile.help'))
                ->fillForm(fn (): array => (array) DB::table('organizations')->where('id', app(TenantContext::class)->id())->first(['city', 'city_id', 'description', 'contact_phone', 'contact_email', 'opening_hours', 'latitude', 'longitude']))
                ->schema([
                    ...GeoFields::city('city', 'city_id', null, null, 80),
                    Textarea::make('description')->label(__('hybrid.about'))->maxLength(2000),
                    TextInput::make('contact_phone')->label(__('hybrid.phone'))->tel()->maxLength(40),
                    TextInput::make('contact_email')->label(__('hybrid.email'))->email()->maxLength(254),
                    TextInput::make('opening_hours')->label(__('hybrid.hours'))->maxLength(300),
                    TextInput::make('latitude')->label(__('directory.latitude'))->numeric()->minValue(-90)->maxValue(90)->helperText(__('directory.coordinates_hint')),
                    TextInput::make('longitude')->label(__('directory.longitude'))->numeric()->minValue(-180)->maxValue(180),
                ])
                ->action(function (array $data): void {
                    abort_unless(self::canAccess(), 403);
                    $organizationId = app(TenantContext::class)->id();
                    $clean = [];
                    $clean['city_id'] = is_numeric($data['city_id'] ?? null) ? (int) $data['city_id'] : null;
                    foreach (['city', 'description', 'contact_phone', 'contact_email', 'opening_hours'] as $key) {
                        $value = is_string($data[$key] ?? null) ? trim($data[$key]) : '';
                        $clean[$key] = $value === '' ? null : $value;
                    }
                    // Koordinate su opcione (obje ili nijedna); zaokruzuju se na 5 decimala (oko 1 m).
                    $lat = is_numeric($data['latitude'] ?? null) ? round((float) $data['latitude'], 5) : null;
                    $lng = is_numeric($data['longitude'] ?? null) ? round((float) $data['longitude'], 5) : null;
                    $clean['latitude'] = $lat !== null && $lng !== null ? $lat : null;
                    $clean['longitude'] = $lat !== null && $lng !== null ? $lng : null;
                    DB::table('organizations')->where('id', $organizationId)->update($clean);
                    DB::table('access_audit_logs')->insert([
                        'actor_user_id' => auth()->id(), 'acting_organization_id' => $organizationId, 'action' => 'school.profile_updated',
                        'resource_type' => 'organization', 'resource_id' => $organizationId,
                    ]);
                    Notification::make()->success()->title(__('hybrid.profile.saved'))->send();
                }),
        ];
    }
}
