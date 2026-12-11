<?php

// Team and gallery photos on a bucket (brain/Features/team-and-photo-fix.md, Part B). The bucket here has no server paths.

use App\Filament\Resources\GalleryImages\Pages\CreateGalleryImage;
use App\Filament\Resources\GalleryImages\Pages\EditGalleryImage;
use App\Filament\Resources\TeamMembers\Pages\CreateTeamMember;
use App\Filament\Resources\TeamMembers\Pages\EditTeamMember;
use App\Models\GalleryImage;
use App\Models\TeamMember;
use App\Models\User;
use App\Support\GalleryThumbnail;
use App\Support\ImageUrl;
use App\Support\PhotoDisk;
use Filament\Facades\Filament;
use GuzzleHttp\Promise\Create;
use GuzzleHttp\Psr7\Response;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use League\Flysystem\AwsS3V3\AwsS3V3Adapter;
use Livewire\Livewire;
use Psr\Http\Message\RequestInterface;
use Tests\Support\FakeBucket;

beforeEach(function () {
    $this->withoutVite();
    Storage::fake('public');
    Filament::setCurrentPanel('admin');
});

/** config/filesystems.php with the given PHOTO_DISK, the way it loads at boot. */
function photoDiskConfig(?string $value): string
{
    $previous = $_SERVER['PHOTO_DISK'] ?? null;

    if ($value === null) {
        unset($_SERVER['PHOTO_DISK']);
    } else {
        $_SERVER['PHOTO_DISK'] = $value;
    }

    try {
        return (require config_path('filesystems.php'))['photos'];
    } finally {
        if ($previous === null) {
            unset($_SERVER['PHOTO_DISK']);
        } else {
            $_SERVER['PHOTO_DISK'] = $previous;
        }
    }
}

// Wide but low: big enough for every thumbnail width, light on the memory of the full test run.
function bucketPhoto(string $name, int $width = 1700, int $height = 100): string
{
    PhotoDisk::get()->put($path = 'gallery/'.$name, UploadedFile::fake()->image($name, $width, $height)->getContent());

    return $path;
}

it('uses the public disk unless PHOTO_DISK names another one', function () {
    expect(photoDiskConfig(null))->toBe('public')
        ->and(photoDiskConfig(''))->toBe('public')
        ->and(photoDiskConfig('photos'))->toBe('photos');
});

it('builds photo addresses from the photo disk and leaves bundled images alone', function () {
    FakeBucket::usePhotoDisk();

    expect(PhotoDisk::name())->toBe('photos')
        ->and(ImageUrl::for('team/a.jpg'))->toBe(FakeBucket::URL.'/team/a.jpg')
        ->and(ImageUrl::for('images/logo.png'))->toBe(asset('images/logo.png'));
});

it('uploads, previews, replaces and deletes a team photo on the bucket', function () {
    $bucket = FakeBucket::usePhotoDisk();
    $this->actingAs(User::factory()->superAdmin()->create());

    Livewire::test(CreateTeamMember::class)
        ->fillForm(['name' => 'Bucket Person', 'is_featured' => true, 'photo_path' => UploadedFile::fake()->image('me.jpg')])
        ->call('create')
        ->assertHasNoFormErrors();

    $member = TeamMember::where('name', 'Bucket Person')->firstOrFail();
    $first = $member->photo_path;

    expect($first)->toStartWith('team/')
        ->and($bucket->files)->toHaveKey($first)
        ->and(Storage::disk('public')->allFiles())->toBe([])
        ->and($bucket->visibilityRequests)->toBe(0);

    $edit = Livewire::test(EditTeamMember::class, ['record' => $member->id]);
    $preview = collect($edit->instance()->form->getComponent('photo_path')->getUploadedFiles())->first();
    expect($preview['url'])->toBe(FakeBucket::URL.'/'.$first);

    $edit->fillForm(['photo_path' => [UploadedFile::fake()->image('new.jpg')]])->call('save')->assertHasNoFormErrors();
    $second = $member->fresh()->photo_path;

    expect($second)->not->toBe($first)
        ->and(array_keys($bucket->files))->toBe([$second]);

    auth()->logout();
    $this->get('/')->assertOk()->assertSee(FakeBucket::URL.'/'.$second, false);

    $member->fresh()->delete();
    expect($bucket->files)->toBe([]);
});

it('uploads a gallery photo to the bucket with its thumbnails, and removes them together', function () {
    $bucket = FakeBucket::usePhotoDisk();
    $this->actingAs(User::factory()->superAdmin()->create());

    Livewire::test(CreateGalleryImage::class)
        ->fillForm(['path' => UploadedFile::fake()->image('big.jpg', 1700, 100), 'alt_text' => 'Bucket photo', 'is_published' => true])
        ->call('create')
        ->assertHasNoFormErrors();

    $image = GalleryImage::where('alt_text', 'Bucket photo')->firstOrFail();

    expect(array_keys($bucket->files))->toEqualCanonicalizing([
        $image->path, GalleryThumbnail::pathFor($image->path, 800), GalleryThumbnail::pathFor($image->path, 1600),
    ])
        ->and(getimagesizefromstring($bucket->files[GalleryThumbnail::pathFor($image->path, 800)])[0])->toBe(800)
        ->and(Storage::disk('public')->allFiles())->toBe([])
        ->and($bucket->visibilityRequests)->toBe(0);

    // Saving the edit page without a new file keeps the photo.
    Livewire::test(EditGalleryImage::class, ['record' => $image->id])->fillForm(['title' => 'New title'])->call('save')->assertHasNoFormErrors();
    expect($image->fresh()->path)->toBe($image->path);

    auth()->logout();
    $this->get('/')->assertOk()->assertSee(FakeBucket::URL.'/'.GalleryThumbnail::pathFor($image->path, 800).' 800w', false);

    $image->fresh()->delete();
    expect($bucket->files)->toBe([])->and(GalleryThumbnail::index())->toBe([]);
});

it('turns a sideways phone photo upright from the bucket', function () {
    $bucket = FakeBucket::usePhotoDisk();
    $jpeg = UploadedFile::fake()->image('phone.jpg', 100, 1700)->getContent();
    $tiff = 'MM'.pack('n', 42).pack('N', 8).pack('n', 1).pack('n', 0x0112).pack('n', 3).pack('N', 1).pack('n', 6).pack('n', 0).pack('N', 0);
    $bucket->files['gallery/phone.jpg'] = "\xFF\xD8\xFF\xE1".pack('n', strlen($tiff) + 8)."Exif\0\0".$tiff.substr($jpeg, 2);

    expect(GalleryThumbnail::generate('gallery/phone.jpg'))->toBeTrue();

    [$width, $height] = getimagesizefromstring($bucket->files[GalleryThumbnail::pathFor('gallery/phone.jpg', 800)]);
    expect([$width, $height])->toBe([800, 47]);
});

it('makes no thumbnail for a missing, unreadable, oversized or unsafe bucket file, and never throws', function () {
    $bucket = FakeBucket::usePhotoDisk();
    $png = UploadedFile::fake()->image('seed.png', 10, 10)->getContent();
    $bucket->files = [
        'gallery/broken.jpg' => 'not an image',
        // The header claims 6000x4100 (24.6 MP): refused before decoding.
        'gallery/huge.png' => substr_replace($png, pack('N', 6000).pack('N', 4100), 16, 8),
        'gallery/heavy.jpg' => UploadedFile::fake()->image('heavy.jpg', 1700, 100)->getContent().str_repeat('x', GalleryThumbnail::MAX_BYTES),
    ];
    $before = array_keys($bucket->files);

    foreach (['gallery/missing.jpg', ...$before, '../gallery/huge.png', '/gallery/huge.png', 'gallery\\huge.png', '', null] as $path) {
        expect(GalleryThumbnail::generate($path))->toBeFalse();
    }

    expect(array_keys($bucket->files))->toBe($before);

    $bucket->files = []; // Frees the heavy file: the full test run keeps old apps in memory.
});

it('lists the thumbnail folder once, then again only after a photo changes', function () {
    $bucket = FakeBucket::usePhotoDisk();
    GalleryThumbnail::generate($first = bucketPhoto('first.jpg'));
    $bucket->listings = 0;

    $this->get('/')->assertOk();
    $this->get('/')->assertOk();
    expect($bucket->listings)->toBe(1)
        ->and(GalleryThumbnail::variants($first, GalleryThumbnail::index()))->toBe([
            800 => FakeBucket::URL.'/'.GalleryThumbnail::pathFor($first, 800),
            1600 => FakeBucket::URL.'/'.GalleryThumbnail::pathFor($first, 1600),
        ]);

    GalleryThumbnail::generate($second = bucketPhoto('second.jpg'));
    expect(GalleryThumbnail::variants($second, GalleryThumbnail::index()))->toHaveCount(2);

    GalleryThumbnail::delete($first);
    expect(GalleryThumbnail::variants($first, GalleryThumbnail::index()))->toBe([])
        ->and(GalleryThumbnail::variants($second, GalleryThumbnail::index()))->toHaveCount(2);
});

it('keeps a separate thumbnail list per disk', function () {
    expect(GalleryThumbnail::index())->toBe([]);

    FakeBucket::usePhotoDisk();
    GalleryThumbnail::generate(bucketPhoto('only-here.jpg'));
    expect(GalleryThumbnail::index())->toHaveCount(1);

    config(['filesystems.photos' => 'public']);
    expect(GalleryThumbnail::index())->toBe([]);
});

it('keeps the homepage up with the full photo when the bucket does not answer, and recovers', function () {
    $bucket = FakeBucket::usePhotoDisk();
    $image = GalleryImage::factory()->create(['path' => bucketPhoto('kept.jpg'), 'is_published' => true]);
    $bucket->listingFails = true;

    $this->get('/')->assertOk()->assertSee(FakeBucket::URL.'/'.$image->path, false)->assertDontSee('thumbs/gallery', false);
    expect(GalleryThumbnail::index())->toBe([]);

    $bucket->listingFails = false;
    $this->get('/')->assertOk()->assertSee(FakeBucket::URL.'/'.GalleryThumbnail::pathFor($image->path, 800), false);
});

it('never asks a real bucket disk for public files, and previews with a signed link', function () {
    // The same disk settings Laravel Cloud injects (CloudBootstrapper::configureDisks), with the network replaced.
    $requests = [];
    config(['filesystems.photos' => 'photos', 'filesystems.disks.photos' => [
        'driver' => 's3', 'key' => 'key', 'secret' => 'secret', 'bucket' => 'bucket', 'region' => 'auto',
        'url' => FakeBucket::URL, 'endpoint' => 'https://account.r2.cloudflarestorage.com',
        'use_path_style_endpoint' => false, 'throw' => false, 'report' => false,
        'http_handler' => function (RequestInterface $request) use (&$requests) {
            $requests[] = $request;

            return Create::promiseFor(new Response(200, ['Content-Length' => '10', 'Content-Type' => 'image/jpeg']));
        },
    ]]);
    $this->actingAs(User::factory()->superAdmin()->create());

    Livewire::test(CreateTeamMember::class)
        ->fillForm(['name' => 'Cloud Person', 'photo_path' => UploadedFile::fake()->image('me.jpg')])
        ->call('create')
        ->assertHasNoFormErrors();

    $member = TeamMember::where('name', 'Cloud Person')->firstOrFail();
    $puts = collect($requests)->filter(fn (RequestInterface $request) => $request->getMethod() === 'PUT');

    expect($puts)->toHaveCount(1)
        ->and($puts->first()->getUri()->getPath())->toBe('/'.$member->photo_path)
        ->and(collect($requests)->contains(fn (RequestInterface $request) => str_contains($request->getHeaderLine('x-amz-acl'), 'public')))->toBeFalse()
        ->and(collect($requests)->contains(fn (RequestInterface $request) => str_contains($request->getUri()->getQuery(), 'acl')))->toBeFalse()
        ->and($member->photo_url)->toBe(FakeBucket::URL.'/'.$member->photo_path);

    $preview = collect(Livewire::test(EditTeamMember::class, ['record' => $member->id])->instance()
        ->form->getComponent('photo_path')->getUploadedFiles())->first();
    expect($preview['url'])->toContain($member->photo_path)->toContain('X-Amz-Signature=');
})->skip(! class_exists(AwsS3V3Adapter::class), 'league/flysystem-aws-s3-v3 is not installed.');

it('keeps the homepage up, without the photo, when PHOTO_DISK names no disk', function () {
    config(['filesystems.photos' => 'typo']);
    TeamMember::factory()->create(['name' => 'Juan Cruz', 'is_featured' => true, 'is_published' => true, 'photo_path' => 'team/a.jpg']);
    GalleryImage::factory()->create(['path' => 'gallery/a.jpg', 'is_published' => true]);

    $this->get('/')->assertOk()
        ->assertSee('<span aria-hidden="true">JC</span>', false)
        ->assertDontSee('gallery/a.jpg', false);
});
