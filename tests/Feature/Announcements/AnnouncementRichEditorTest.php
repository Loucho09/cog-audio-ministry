<?php

use App\Filament\Resources\Announcements\AnnouncementResource;
use App\Filament\Resources\Announcements\Pages\CreateAnnouncement;
use App\Filament\Resources\Announcements\Pages\EditAnnouncement;
use App\Filament\Resources\Announcements\Pages\ListAnnouncements;
use App\Models\Announcement;
use App\Models\Branch;
use App\Models\User;
use App\Services\AnnouncementPins;
use App\Support\AnnouncementHtml;
use App\Support\PhotoDisk;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Filament\Forms\Components\RichEditor;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Livewire\Livewire;

// The rich announcement editor: formatted text and pictures saved cleaned in body_html, the plain text kept in body for emails,
// phone pushes and the homepage, members seeing the formatting, the Computer / Phone preview, and Pin / Unpin in the list.
// Nothing here sends anything: notifications and jobs are faked.

beforeEach(function () {
    Filament::setCurrentPanel('admin');
    Notification::fake();
    Queue::fake();
    $this->branch = Branch::factory()->create();
    $this->admin = User::factory()->branchAdmin($this->branch)->create();
});

function richForm(array $overrides = []): array
{
    return array_merge([
        'title' => 'Christmas service',
        'body' => '<h2 style="text-align: center">Join us</h2><p>Bring <strong>a friend</strong> and <span class="color" data-color="red" style="--color: #b91c1c; --dark-color: #fca5a5">smile</span>.</p>',
        'when' => 'draft',
    ], $overrides);
}

it('removes scripts, event handlers, bad links and unknown styles but keeps the formatting', function () {
    $html = AnnouncementHtml::clean(
        '<p style="text-align: right; position: fixed" onclick="x()">Hi <script>alert(1)</script><a href="javascript:alert(1)">bad</a> '
        .'<a href="https://example.org">good</a></p><iframe src="https://e.test"></iframe>'
        .'<p><img src="https://cdn.test/a.jpg" width="320" style="width: 320px; float: left" onerror="x()"><img src="data:image/png;base64,AAA"></p>'
        .'<span class="color evil" style="--color: #123456; background: url(x)">c</span><mark>m</mark>'
    );

    expect($html)
        ->not->toContain('<script')->not->toContain('onclick')->not->toContain('onerror')->not->toContain('javascript:')
        ->not->toContain('<iframe')->not->toContain('data:image')->not->toContain('position')->not->toContain('float')
        ->not->toContain('url(')->not->toContain('evil')
        ->toContain('text-align: right')
        ->toContain('href="https://example.org"')
        ->toContain('src="https://cdn.test/a.jpg"')
        ->toContain('width: 320px')
        ->toContain('--color: #123456')
        ->toContain('<mark>m</mark>');
});

it('saves the cleaned HTML and its plain text from the editor', function () {
    $this->actingAs($this->admin);

    Livewire::test(CreateAnnouncement::class)
        ->fillForm(richForm(['body' => richForm()['body'].'<p onmouseover="x()">More<script>bad()</script></p>']))
        ->call('create')
        ->assertHasNoFormErrors();

    $post = Announcement::where('title', 'Christmas service')->firstOrFail();

    expect($post->body_html)->toContain('<h2 style="text-align: center">Join us</h2>')->toContain('<strong>a friend</strong>')
        ->toContain('class="color"')->toContain('--color: oklch(')->not->toContain('script')->not->toContain('onmouseover')
        ->and($post->body)->toBe("Join us\n\nBring a friend and smile.\n\nMore");

    Notification::assertNothingSent();
});

it('keeps line breaks in the plain text for emails and phone alerts', function () {
    $this->actingAs($this->admin);

    Livewire::test(CreateAnnouncement::class)
        ->fillForm(richForm(['title' => 'Plain', 'body' => '<p>Line one<br>Line two</p>']))
        ->call('create')
        ->assertHasNoFormErrors();

    $post = Announcement::where('title', 'Plain')->firstOrFail();

    expect($post->body)->toBe("Line one\nLine two")
        ->and($post->body_html)->toBe('<p>Line one<br />Line two</p>');
});

it('opens an older plain-text post in the editor as paragraphs and keeps it working after saving', function () {
    $this->actingAs($this->admin);
    $old = Announcement::factory()->create(['branch_id' => $this->branch->id, 'body' => "First line\nSecond line", 'body_html' => null, 'publish_at' => now()->addDay()]);

    Livewire::test(EditAnnouncement::class, ['record' => $old->getRouteKey()])
        ->assertSchemaStateSet(['body' => '<p>First line<br>Second line</p>'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($old->refresh()->body)->toBe("First line\nSecond line");
});

it('shows members the formatting, never a script', function () {
    $member = User::factory()->member($this->branch)->create();
    Announcement::factory()->create([
        'branch_id' => $this->branch->id,
        'title' => 'Formatted',
        'body' => 'Big news',
        'body_html' => '<h2>Big news</h2><p><strong>Come</strong><script>alert(1)</script></p>',
    ]);

    $this->actingAs($member)->get('/my/announcements')
        ->assertOk()
        ->assertSee('<div class="mh-rich"><h2>Big news</h2><p><strong>Come</strong></p></div>', false)
        ->assertDontSee('alert(1)', false);
});

it('still shows older plain posts with their line breaks', function () {
    $member = User::factory()->member($this->branch)->create();
    Announcement::factory()->create(['branch_id' => $this->branch->id, 'title' => 'Old', 'body' => '<b>not bold</b>', 'body_html' => null]);

    $this->actingAs($member)->get('/my/announcements')
        ->assertOk()
        ->assertSee('&lt;b&gt;not bold&lt;/b&gt;', false)
        ->assertDontSee('class="mh-rich"', false);
});

it('previews the post with the members\' component, with Computer and Phone views', function () {
    $this->actingAs($this->admin);

    Livewire::test(CreateAnnouncement::class)
        ->fillForm(['title' => 'Preview me', 'body' => '<p><strong>Live</strong> text<script>x()</script></p>'])
        ->assertSee('data-preview-desktop', false)
        ->assertSee('data-preview-mobile', false)
        ->assertSee('<div class="mh-rich"><p><strong>Live</strong> text</p></div>', false)
        ->assertSee('<iframe', false)
        ->assertDontSee('x()</script>', false);
});

it('takes pictures on the photo disk, only as JPEG, PNG, WebP or GIF up to 4 MB', function () {
    $this->actingAs($this->admin);

    Livewire::test(CreateAnnouncement::class)
        ->assertFormComponentExists('body', function (RichEditor $editor): bool {
            return $editor->getFileAttachmentsDiskName() === PhotoDisk::name()
                && $editor->getFileAttachmentsDirectory() === 'announcements'
                && $editor->getFileAttachmentsAcceptedFileTypes() === ['image/jpeg', 'image/png', 'image/webp', 'image/gif']
                && $editor->getFileAttachmentsMaxSize() === 4096;
        });
});

it('pins and unpins a published post from the list, and never offers Pin on a draft', function () {
    $this->actingAs($this->admin);
    $live = Announcement::factory()->create(['branch_id' => $this->branch->id]);
    $draft = Announcement::factory()->create(['branch_id' => $this->branch->id, 'publish_at' => null]);

    Livewire::test(ListAnnouncements::class)
        ->assertActionHidden(TestAction::make('pin')->table($draft))
        ->callAction(TestAction::make('pin')->table($live));

    expect($live->refresh()->is_pinned)->toBeTrue();

    Livewire::test(ListAnnouncements::class)
        ->assertActionHidden(TestAction::make('pin')->table($live))
        ->callAction(TestAction::make('unpin')->table($live));

    expect($live->refresh()->is_pinned)->toBeFalse();
});

it('does not let a branch admin pin another branch\'s post', function () {
    $this->actingAs($this->admin);
    $other = Announcement::factory()->create(['branch_id' => Branch::factory()->create()->id]);

    expect(fn () => app(AnnouncementPins::class)->pin($this->admin, $other))
        ->toThrow(AuthorizationException::class);
});

it('keeps the message under 2,000 characters of text', function () {
    $this->actingAs($this->admin);

    Livewire::test(CreateAnnouncement::class)
        ->fillForm(richForm(['body' => '<p><strong>'.str_repeat('b', 2001).'</strong></p>']))
        ->call('create')
        ->assertHasFormErrors(['body']);

    expect(AnnouncementResource::splitBody(['body' => '<p>x</p>']))->toBe(['body' => 'x', 'body_html' => '<p>x</p>']);
});
