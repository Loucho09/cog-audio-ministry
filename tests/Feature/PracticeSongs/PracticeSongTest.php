<?php

// Practice songs (brain/Features/practice-songs.md): admins upload them in /admin, every signed-in account plays them in the mixer.

use App\Filament\Resources\PracticeSongs\Pages\CreatePracticeSong;
use App\Filament\Resources\PracticeSongs\Pages\EditPracticeSong;
use App\Filament\Resources\PracticeSongs\Pages\ListPracticeSongs;
use App\Filament\Resources\PracticeSongs\PracticeSongResource;
use App\Models\Branch;
use App\Models\PracticeSong;
use App\Models\User;
use App\Support\PhotoDisk;
use Filament\Actions\DeleteAction;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Filament\Forms\Components\Repeater;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\Support\FakeBucket;

beforeEach(function () {
    $this->withoutVite();
    Storage::fake(PhotoDisk::name());
    Filament::setCurrentPanel('admin');
    $this->branchA = Branch::factory()->create();
    $this->branchB = Branch::factory()->create();
    $this->admin = User::factory()->branchAdmin($this->branchA)->create();
    $this->member = User::factory()->member($this->branchA)->create();
});

function mp3(string $name = 'song.mp3', int $kb = 200): UploadedFile
{
    return UploadedFile::fake()->create($name, $kb, 'audio/mpeg');
}

/** A song with one stored file per channel, as the admin form leaves it. */
function practiceSong(?Branch $branch, array $channels = ['track'], ?User $by = null): PracticeSong
{
    $song = PracticeSong::create(['title' => 'Song '.fake()->unique()->word(), 'branch_id' => $branch?->id, 'uploaded_by' => $by?->id]);
    foreach ($channels as $i => $channel) {
        $path = "practice-songs/{$song->id}/".Str::random(40).'.mp3';
        PhotoDisk::get()->put($path, 'ID3 fake audio '.$channel);
        $song->tracks()->create(['channel' => $channel, 'path' => $path, 'original_name' => $channel.'.mp3', 'size' => 16, 'mime' => 'audio/mpeg', 'sort' => $i + 1]);
    }

    return $song;
}

function createSong(array $tracks, string $title = 'Amazing Grace')
{
    $undo = Repeater::fake();
    $page = Livewire::test(CreatePracticeSong::class)
        ->fillForm(['title' => $title, 'artist' => 'Choir', 'tracks' => $tracks])
        ->call('create');
    $undo();

    return $page;
}

it('lets super-admin and branch-admin open the list and add a song with tracks', function (string $role) {
    $user = $role === 'super-admin' ? User::factory()->superAdmin()->create() : $this->admin;
    $this->actingAs($user);

    $this->get('/admin/practice-songs')->assertOk()->assertSee('Practice songs');
    $this->get('/admin/practice-songs/create')->assertOk()->assertSee('One full song: put it on Track. Separate instruments: one file per channel.');

    createSong([
        ['path' => [mp3('lead.mp3')], 'channel' => 'vox1'],
        ['path' => [UploadedFile::fake()->create('band.m4a', 300, 'audio/mp4')], 'channel' => 'track'],
    ])->assertHasNoFormErrors();

    $song = PracticeSong::with('tracks')->where('title', 'Amazing Grace')->firstOrFail();
    expect($song->uploaded_by)->toBe($user->id)
        ->and($song->branch_id)->toBe($user->branch_id)
        ->and($song->tracks->pluck('channel')->all())->toBe(['vox1', 'track'])
        ->and($song->tracks->pluck('original_name')->all())->toBe(['lead.mp3', 'band.m4a'])
        ->and($song->tracks->pluck('mime')->all())->toBe(['audio/mpeg', 'audio/mp4'])
        ->and($song->tracks[0]->size)->toBe(200 * 1024);
    foreach ($song->tracks as $track) {
        expect($track->path)->toMatch('#^practice-songs/'.$song->id.'/[A-Za-z0-9]{40}\.(mp3|m4a)$#');
        Storage::disk(PhotoDisk::name())->assertExists($track->path);
    }

    Livewire::test(ListPracticeSongs::class)->assertCanSeeTableRecords([$song]);
})->with(['super-admin', 'branch-admin']);

it('adds all parts of a song at once and reads each channel from the file name', function (array $names, array $channels) {
    $this->actingAs($this->admin);

    $page = Livewire::test(CreatePracticeSong::class)
        ->fillForm(['title' => 'Yahweh Oh'])
        ->callAction(TestAction::make('addParts')->schemaComponent('tracks'), ['files' => array_map(fn (string $name) => mp3($name), array_reverse($names))])
        ->assertHasNoFormErrors()
        ->assertSee($names); // each row says which file it holds

    expect(array_column($page->instance()->form->getRawState()['tracks'], 'channel'))->toBe($channels) // the empty first row is gone
        ->and(PracticeSong::count())->toBe(0); // nothing is saved before the admin has checked the channels

    if (in_array(null, $channels, true)) {
        $page->call('create')->assertHasFormErrors();
        expect(PracticeSong::count())->toBe(0);

        return;
    }

    $page->call('create')->assertHasNoFormErrors();
    $song = PracticeSong::with('tracks')->firstOrFail();
    expect($song->tracks->pluck('channel')->all())->toBe($channels)
        ->and($song->tracks->pluck('original_name')->all())->toBe($names);
    foreach ($song->tracks as $track) {
        Storage::disk(PhotoDisk::name())->assertExists($track->path);
    }
})->with([
    'channel names' => [
        ['01 Vox 1 - yahweh-oh.mp3', '07 El Gtr - yahweh-oh.mp3', '08_Bass_-_yahweh-oh.mp3', '09 Keys.mp3', '12 Hi-hat - yahweh-oh.mp3', '14 Track - yahweh-oh.mp3'],
        ['vox1', 'elgtr', 'bass', 'keys', 'hat', 'track'],
    ],
    'song splitter names' => [
        ['bass.mp3', 'drums.mp3', 'guitar.mp3', 'other.mp3', 'piano.mp3', 'vocals.mp3'],
        ['bass', 'oh', 'elgtr', 'track', 'keys', 'vox1'],
    ],
    'unclear and repeated names are left to the admin' => [
        ['03 Drums.mp3', '09 Keys - a.mp3', '09 Keys - b.mp3', 'my song.mp3'],
        [null, 'keys', null, null],
    ],
]);

it('saves a song from its folder in one step, with the title and channels read from the names', function (array $names, string $folder, string $title) {
    $bucket = FakeBucket::usePhotoDisk(); // as on Laravel Cloud: each part must be stored by its own request
    $this->actingAs($this->admin);

    $page = Livewire::test(CreatePracticeSong::class)->assertSee('Choose song folder')->call('startFolder', $folder, $names);
    $song = PracticeSong::sole();
    foreach ([...$names, $names[0]] as $name) { // the first part again, as after a lost answer
        $this->postJson("/admin/practice-songs/{$song->id}/parts", ['file' => mp3($name)])->assertOk();
    }
    $page->call('finishFolder')->assertRedirect(PracticeSongResource::getUrl('index'));

    expect($song->title)->toBe($title)
        ->and($song->uploaded_by)->toBe($this->admin->id)
        ->and($song->branch_id)->toBe($this->branchA->id)
        ->and($song->tracks()->pluck('channel')->all())->toBe(['vox1', 'bass', 'keys'])
        ->and(collect(array_keys($bucket->files))->sort()->values()->all())->toBe($song->tracks()->pluck('path')->sort()->values()->all());
})->with([
    'title in the file names' => [['09 Keys - yahweh-oh.mp3', '01 Vox 1 - yahweh-oh.mp3', '08 Bass - yahweh-oh.mp3'], 'Downloads', 'Yahweh Oh'],
    'title from the folder' => [['vocals.mp3', 'bass.mp3', 'piano.mp3'], 'House of the Lord', 'House of the Lord'],
]);

it('says which names give no channel before anything is sent', function () {
    $this->actingAs($this->admin);

    $page = Livewire::test(CreatePracticeSong::class)->call('startFolder', 'song', ['bass.mp3', 'strings.mp3', '08 Bass.mp3']);

    expect(data_get($page->effects, 'returns.0.problem'))->toContain('strings.mp3, 08 Bass.mp3')->not->toContain('bass.mp3,')
        ->and(PracticeSong::count())->toBe(0);
});

it('asks for a title when the files say none', function () {
    $this->actingAs($this->admin);

    $page = Livewire::test(CreatePracticeSong::class)->call('startFolder', '', ['vocals.mp3', 'bass.mp3']);

    expect(data_get($page->effects, 'returns.0.problem'))->toBe('Type the song title first, then choose the files again.')
        ->and(PracticeSong::count())->toBe(0);
});

it('never saves a part that the photo disk refused, and keeps the earlier file', function () {
    $song = practiceSong($this->branchA, ['bass']);
    $path = $song->tracks->first()->path;
    $disk = Mockery::mock(PhotoDisk::get())->makePartial();
    $disk->shouldReceive('putFileAs')->andReturn(false);
    Storage::set(PhotoDisk::name(), $disk);

    $this->actingAs($this->admin)->postJson("/admin/practice-songs/{$song->id}/parts", ['file' => mp3('bass.mp3')])->assertServerError();

    expect($song->tracks()->sole()->path)->toBe($path)
        ->and($disk->exists($path))->toBeTrue();
});

it('removes the song when its folder could not be sent, and keeps a typed title', function () {
    $this->actingAs($this->admin);

    $page = Livewire::test(CreatePracticeSong::class)->fillForm(['title' => 'My title'])->call('startFolder', 'song', ['bass.mp3', 'piano.mp3']);
    $song = PracticeSong::sole();
    expect($song->title)->toBe('My title');
    $this->postJson("/admin/practice-songs/{$song->id}/parts", ['file' => mp3('bass.mp3')])->assertOk();

    $page->call('cancelFolder');

    expect(PracticeSong::count())->toBe(0)
        ->and(Storage::disk(PhotoDisk::name())->allFiles('practice-songs'))->toBe([]);
});

it('takes a song part only from an admin who may change the song, and only a real audio file', function () {
    $song = practiceSong($this->branchB, ['vox1']);
    $url = "/admin/practice-songs/{$song->id}/parts";

    $this->postJson($url, ['file' => mp3('bass.mp3')])->assertUnauthorized();
    $this->actingAs($this->member)->postJson($url, ['file' => mp3('bass.mp3')])->assertForbidden();
    $this->actingAs($this->admin)->postJson($url, ['file' => mp3('bass.mp3')])->assertForbidden(); // another branch's song

    $this->actingAs(User::factory()->superAdmin()->create());
    $this->postJson($url, ['file' => UploadedFile::fake()->create('bass.mp3', 10, 'application/pdf')])->assertUnprocessable();
    $this->postJson($url, ['file' => mp3('bass.mp3', 25 * 1024 + 1)])->assertUnprocessable();
    $this->postJson($url, ['file' => mp3('strings.mp3')])->assertUnprocessable();
    $tooBig = new UploadedFile(__FILE__, 'bass.mp3', 'audio/mpeg', UPLOAD_ERR_INI_SIZE, true);
    $this->postJson($url, ['file' => $tooBig])->assertStatus(413); // the server's own limit, not a damaged file
    expect($song->tracks()->pluck('channel')->all())->toBe(['vox1']);
});

it('keeps the files a song already has when more parts are added', function () {
    $song = practiceSong($this->branchA, ['bass']);
    $path = $song->tracks->first()->path;
    $this->actingAs($this->admin);

    Livewire::test(EditPracticeSong::class, ['record' => $song->id])
        ->callAction(TestAction::make('addParts')->schemaComponent('tracks'), ['files' => [mp3('piano.mp3')]])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($song->fresh()->tracks->pluck('channel')->all())->toBe(['bass', 'keys'])
        ->and($song->fresh()->tracks->first()->path)->toBe($path);
    Storage::disk(PhotoDisk::name())->assertExists($path);
});

it('never drops a saved track whose file is missing when more parts are added', function () {
    $song = practiceSong($this->branchA, ['bass']);
    Storage::disk(PhotoDisk::name())->delete($song->tracks->first()->path);
    $this->actingAs($this->admin);

    Livewire::test(EditPracticeSong::class, ['record' => $song->id])
        ->callAction(TestAction::make('addParts')->schemaComponent('tracks'), ['files' => [mp3('piano.mp3')]])
        ->call('save')
        ->assertHasFormErrors();

    expect($song->fresh()->tracks->pluck('channel')->all())->toBe(['bass']);
});

it('starts a new song with one file on Track', function () {
    $this->actingAs($this->admin);

    $state = Livewire::test(CreatePracticeSong::class)->instance()->form->getRawState();
    expect(array_column($state['tracks'], 'channel'))->toBe(['track']);
});

it('keeps members out of the admin pages', function () {
    $this->actingAs($this->member);

    $this->get('/admin/practice-songs')->assertRedirect(route('dashboard'));
    expect($this->member->can('viewAny', PracticeSong::class))->toBeFalse()
        ->and($this->member->can('create', PracticeSong::class))->toBeFalse();
    Livewire::test(CreatePracticeSong::class)->assertForbidden();
});

it('lets a branch-admin change their own branch songs only', function () {
    $own = practiceSong($this->branchA);
    $mine = practiceSong($this->branchB, by: $this->admin);
    $other = practiceSong($this->branchB);
    $this->actingAs($this->admin);

    Livewire::test(ListPracticeSongs::class)->assertCanSeeTableRecords([$own, $mine, $other]); // shared with every branch
    $this->get("/admin/practice-songs/{$other->id}/edit")->assertForbidden();
    expect($this->admin->can('delete', $other))->toBeFalse()
        ->and($this->admin->can('update', $mine))->toBeTrue()
        ->and(User::factory()->superAdmin()->create()->can('delete', $other))->toBeTrue();

    Livewire::test(EditPracticeSong::class, ['record' => $own->id])
        ->fillForm(['title' => 'Renamed'])
        ->call('save')
        ->assertHasNoFormErrors();
    expect($own->fresh()->title)->toBe('Renamed')
        ->and($own->tracks()->count())->toBe(1); // the unchanged file stays
    Storage::disk(PhotoDisk::name())->assertExists($own->tracks()->first()->path);
});

it('rejects the wrong file type, files over 25 MB, a channel used twice and more than 16 files', function (array $tracks, string $error) {
    // Livewire's own upload cap is raised to the same 25 MB (AppServiceProvider); lift it here so the field's own rule is what refuses.
    expect(config('livewire.temporary_file_upload.rules'))->toBe(['required', 'file', 'max:25600']);
    config(['livewire.temporary_file_upload.rules' => ['required', 'file', 'max:40000']]);
    $this->actingAs($this->admin);

    createSong($tracks)->assertHasFormErrors([$error]);
    expect(PracticeSong::count())->toBe(0)
        ->and(Storage::disk(PhotoDisk::name())->allFiles())->toBe([]);
})->with([
    'wrong type' => fn () => [[['path' => [UploadedFile::fake()->create('notes.pdf', 10, 'application/pdf')], 'channel' => 'track']], 'tracks.0.path'],
    'too big' => fn () => [[['path' => [mp3('huge.mp3', 25 * 1024 + 1)], 'channel' => 'track']], 'tracks.0.path'],
    'channel twice' => fn () => [[['path' => [mp3()], 'channel' => 'kick'], ['path' => [mp3()], 'channel' => 'kick']], 'tracks.0.channel'],
    'unknown channel' => fn () => [[['path' => [mp3()], 'channel' => 'drums']], 'tracks.0.channel'],
    'over 16' => fn () => [array_map(fn ($ch) => ['path' => [mp3()], 'channel' => $ch], [...array_keys(config('training.simulator_channels')), 'track']), 'tracks'],
]);

it('removes the stored files when a song or one of its tracks is deleted', function () {
    $song = practiceSong($this->branchA, ['vox1', 'bass', 'track']);
    $paths = $song->tracks->pluck('path')->all();
    $this->actingAs($this->admin);

    Livewire::test(EditPracticeSong::class, ['record' => $song->id])
        ->callAction(DeleteAction::class);

    expect(PracticeSong::count())->toBe(0);
    foreach ($paths as $path) {
        Storage::disk(PhotoDisk::name())->assertMissing($path);
    }

    $other = practiceSong($this->branchA, ['vox1', 'bass']);
    $gone = $other->tracks->first()->path;
    $other->tracks->first()->delete();
    Storage::disk(PhotoDisk::name())->assertMissing($gone);
    Storage::disk(PhotoDisk::name())->assertExists($other->tracks->last()->path);
});

it('lists songs with tracks for any signed-in account, newest first', function () {
    $this->getJson(route('training.simulator.songs'))->assertUnauthorized();

    $old = practiceSong($this->branchB, ['vox1', 'track']);
    $this->travel(1)->minute();
    $new = practiceSong($this->branchA);
    PracticeSong::create(['title' => 'Empty song']);

    $json = $this->actingAs($this->member)->getJson(route('training.simulator.songs'))->assertOk()->json();

    expect(array_column($json, 'id'))->toBe([$new->id, $old->id])
        ->and($json[1]['tracks'])->toHaveCount(2)
        ->and($json[1]['tracks'][0])->toMatchArray([
            'channel' => 'vox1',
            'url' => "/training/simulator/songs/{$old->id}/tracks/{$old->tracks[0]->id}",
        ])
        ->and($json[1]['tracks'][0])->not->toHaveKey('path');
});

it('streams a track to signed-in accounts only, and only from its own song', function () {
    $song = practiceSong($this->branchA, ['vox1']);
    $other = practiceSong($this->branchB, ['bass']);
    $track = $song->tracks->first();
    $url = route('training.simulator.songs.track', [$song, $track]);

    $this->get($url)->assertRedirect(route('login'));

    $response = $this->actingAs($this->member)->get($url)->assertOk();
    expect($response->headers->get('Content-Type'))->toStartWith('audio/mpeg')
        ->and($response->headers->get('Cache-Control'))->toContain('private')->toContain('max-age=3600')
        ->and($response->streamedContent())->toBe('ID3 fake audio vox1');

    $this->get(route('training.simulator.songs.track', [$song, $other->tracks->first()]))->assertNotFound();

    PhotoDisk::get()->delete($track->path);
    $this->get($url)->assertNotFound();
});

it('stores and streams tracks on a bucket without asking for per-file visibility', function () {
    $bucket = FakeBucket::usePhotoDisk();
    $this->actingAs($this->admin);

    createSong([['path' => [mp3('full.mp3')], 'channel' => 'track']])->assertHasNoFormErrors();
    $song = PracticeSong::firstOrFail();
    $track = $song->tracks->first();

    expect($bucket->files)->toHaveKey($track->path)
        ->and($bucket->visibilityRequests)->toBe(0);
    $this->actingAs($this->member)->get(route('training.simulator.songs.track', [$song, $track]))->assertOk();
});

it('shows the Church songs row in the free-play mixer only', function () {
    passOrientation($this->member);

    $this->actingAs($this->member)->get(route('training.simulator'))->assertOk()
        ->assertSee('data-mx-church hidden', false)
        ->assertSee('data-url="'.route('training.simulator.songs').'"', false)
        ->assertSee('Church songs')
        ->assertSee('data-msg-church-loading="Loading :count tracks (:mb MB)..."', false)
        ->assertSee('data-mx-song-pick', false); // the file picker is still there

    $this->actingAs($this->member)->get(route('training.guide', 'mixer-basics'))->assertOk()
        ->assertDontSee('data-mx-church', false);
});
