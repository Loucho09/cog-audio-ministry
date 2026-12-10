<?php

use App\Filament\Resources\Equipment\EquipmentItemResource;
use App\Filament\Resources\Equipment\Pages\ListEquipment;
use App\Models\Branch;
use App\Models\EquipmentItem;
use App\Models\EquipmentLoan;
use App\Models\User;
use App\Support\QrLabel;
use chillerlan\QRCode\QRCode;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\URL;
use Livewire\Livewire;

/** Draws the label SVG as a small 1-bit print would look ($px wide) and reads it back like a phone does. */
function scanQrLabel(string $svg, int $px): string
{
    $xml = simplexml_load_string($svg);
    [$min, , $box] = array_map('intval', explode(' ', (string) $xml['viewBox']));
    $k = 16;
    $at = fn (float $v): int => (int) round(($v - $min) * $k);
    $image = imagecreatetruecolor($box * $k, $box * $k);
    $white = imagecolorallocate($image, 255, 255, 255);
    imagefill($image, 0, 0, $white);

    preg_match_all('/M([\d.]+) ([\d.]+)h/', (string) $xml->path['d'], $dots, PREG_SET_ORDER);
    foreach ($dots as [, $x, $y]) {
        imagefilledellipse($image, $at((float) $x), $at((float) $y), (int) (.92 * $k), (int) (.92 * $k), 0);
    }

    // Corner eyes: a 1 module wide ring (stroked rect) and a solid middle.
    foreach ($xml->rect as $rect) {
        [$x, $y, $w] = [(float) $rect['x'], (float) $rect['y'], (float) $rect['width']];
        $half = isset($rect['stroke']) ? .5 : 0;
        imagefilledrectangle($image, $at($x - $half), $at($y - $half), $at($x + $w + $half) - 1, $at($y + $w + $half) - 1, 0);
        if ($half) {
            imagefilledrectangle($image, $at($x + $half), $at($y + $half), $at($x + $w - $half) - 1, $at($y + $w - $half) - 1, $white);
        }
    }

    // The logo: straight-line outlines; holes run the other way round.
    [$left, $top] = [(float) $xml->svg['x'] + 20, (float) $xml->svg['y'] + 10];
    foreach (array_filter(explode('M', rtrim((string) $xml->svg->path['d'], 'Z'))) as $i => $loop) {
        $points = array_map(fn ($p) => array_map('floatval', explode(' ', $p)), explode('L', rtrim($loop, 'Z')));
        $area = 0;
        foreach ($points as $j => [$x, $y]) {
            [$nx, $ny] = $points[($j + 1) % count($points)];
            $area += $x * $ny - $nx * $y;
        }
        $flat = array_merge(...array_map(fn ($p) => [$at($left + $p[0]), $at($top + $p[1])], $points));
        imagefilledpolygon($image, $flat, $area > 0 ? 0 : $white);
    }

    $print = imagescale($image, $px, $px, IMG_BILINEAR_FIXED);
    imagefilter($print, IMG_FILTER_GAUSSIAN_BLUR);
    ob_start();
    imagepng($print);

    return (string) (new QRCode)->readFromBlob((string) ob_get_clean());
}

beforeEach(function () {
    $this->branchA = Branch::factory()->create();
    $this->branchB = Branch::factory()->create();
    $this->itemA = EquipmentItem::factory()->create(['branch_id' => $this->branchA->id, 'name' => 'Alpha Mic']);
    $this->itemA2 = EquipmentItem::factory()->create(['branch_id' => $this->branchA->id, 'name' => 'Alpha Cable']);
    $this->itemB = EquipmentItem::factory()->create(['branch_id' => $this->branchB->id, 'name' => 'Bravo Mic']);
    $this->admin = User::factory()->branchAdmin($this->branchA)->create();
});

it('renders the QR helper svg and short code', function () {
    $qr = app(QrLabel::class);

    expect($qr->svg($this->itemA))->toStartWith('<svg')
        ->and($qr->shortCode($this->itemA))->toBe('EQ-'.str_pad((string) $this->itemA->id, 4, '0', STR_PAD_LEFT))
        ->and($qr->url($this->itemA))->toBe(route('equipment.scan', $this->itemA))
        ->and($qr->url($this->itemA))->toStartWith('http');
});

it('still scans to the gear link with the logo in the middle', function (string $appUrl, int $modules) {
    URL::forceRootUrl($appUrl);
    $qr = app(QrLabel::class);

    // 29 mm at 300 dpi, then at 203 dpi (label printer).
    expect($qr->url($this->itemA))->toStartWith($appUrl)
        ->and($qr->svg($this->itemA))->toContain('viewBox="-4 -4 '.($modules + 8).' '.($modules + 8).'"')
        ->and(scanQrLabel($qr->svg($this->itemA), 343))->toBe($qr->url($this->itemA))
        ->and(scanQrLabel($qr->svg($this->itemA), 232))->toBe($qr->url($this->itemA));
})->with([
    'short address' => ['https://localhost', 49],
    'live address' => ['https://cogaudioministry.laravel.cloud', 49],
    'long address (bigger code)' => ['https://equipment.audio-ministry.church-of-god-dasmarinas.example.org', 57],
]);

it('prints the QR in black only with the logo inline', function () {
    $svg = app(QrLabel::class)->svg($this->itemA);

    preg_match_all('/#[0-9a-f]{3,6}/i', $svg, $colours);

    expect(array_unique($colours[0]))->toBe(['#000'])
        ->and(substr_count($svg, '<svg'))->toBe(2)
        ->and($svg)->not->toContain('<image')
        ->and(strlen($svg))->toBeLessThan(30000);
});

it('shows labels for an admin with names, codes and svg', function () {
    $ids = $this->itemA->id.','.$this->itemA2->id;

    $this->actingAs($this->admin)->get(route('equipment.labels', ['ids' => $ids]))
        ->assertOk()
        ->assertSee('Gear stickers')
        ->assertSee('Alpha Mic')
        ->assertSee('Alpha Cable')
        ->assertSee('EQ-'.str_pad((string) $this->itemA->id, 4, '0', STR_PAD_LEFT))
        ->assertSee('Scan to borrow or bring back')
        ->assertSee('<svg', false);
});

it('accepts ids as an array', function () {
    $this->actingAs($this->admin)->get(route('equipment.labels', ['ids' => [$this->itemA->id]]))
        ->assertOk()->assertSee('Alpha Mic');
});

it('forbids members and redirects guests', function () {
    $member = User::factory()->member($this->branchA)->create();

    $this->actingAs($member)->get(route('equipment.labels', ['ids' => (string) $this->itemA->id]))->assertForbidden();

    auth()->logout();
    $this->get(route('equipment.labels', ['ids' => (string) $this->itemA->id]))->assertRedirect(route('login'));
});

it('returns 404 when a branch-admin asks only for other-branch ids', function () {
    $this->actingAs($this->admin)->get(route('equipment.labels', ['ids' => (string) $this->itemB->id]))->assertNotFound();
});

it('silently drops other-branch ids from a mixed request', function () {
    $this->actingAs($this->admin)->get(route('equipment.labels', ['ids' => $this->itemA->id.','.$this->itemB->id]))
        ->assertOk()->assertSee('Alpha Mic')->assertDontSee('Bravo Mic');
});

it('lets a super-admin print any branch', function () {
    $super = User::factory()->superAdmin()->create();

    $this->actingAs($super)->get(route('equipment.labels', ['ids' => $this->itemA->id.','.$this->itemB->id]))
        ->assertOk()->assertSee('Alpha Mic')->assertSee('Bravo Mic');
});

it('rejects more than 200 ids and invalid ids', function () {
    $this->actingAs($this->admin);

    $this->get(route('equipment.labels', ['ids' => implode(',', range(1, 201))]))->assertSessionHasErrors('ids');
    $this->get(route('equipment.labels', ['ids' => 'abc,1']))->assertSessionHasErrors('ids.0');
    $this->get(route('equipment.labels'))->assertSessionHasErrors('ids');
});

it('builds the filament label url with the selected ids and calls the bulk action', function () {
    Filament::setCurrentPanel('admin');
    $this->actingAs($this->admin);

    expect(EquipmentItemResource::labelsUrl([3, 5]))->toBe(route('equipment.labels', ['ids' => '3,5']))
        ->toContain('ids=3%2C5');

    Livewire::test(ListEquipment::class)
        ->callTableBulkAction('printQrLabels', [$this->itemA, $this->itemA2])
        ->assertHasNoTableBulkActionErrors();

    Livewire::test(ListEquipment::class)->assertTableActionExists('qrLabel');
});

it('shows the borrowed card on the member dashboard with a return link', function () {
    $member = User::factory()->member($this->branchA)->create();
    EquipmentLoan::factory()->create(['equipment_item_id' => $this->itemA->id, 'user_id' => $member->id]);

    $this->actingAs($member)->get(route('dashboard'))
        ->assertOk()
        ->assertSee('Gear with you')
        ->assertSee('Alpha Mic')
        ->assertSee(route('equipment.scan', $this->itemA), false);
});

it('hides the borrowed card without loans and ignores other users loans', function () {
    $member = User::factory()->member($this->branchA)->create();
    $other = User::factory()->member($this->branchA)->create();
    EquipmentLoan::factory()->create(['equipment_item_id' => $this->itemA->id, 'user_id' => $other->id]);

    $this->actingAs($member)->get(route('dashboard'))
        ->assertOk()->assertDontSee('Gear with you')->assertDontSee('Alpha Mic');
});

it('shows an admin their own overdue loan on the scan page (the admin home has no gear card)', function () {
    EquipmentLoan::factory()->create([
        'equipment_item_id' => $this->itemA->id,
        'user_id' => $this->admin->id,
        'due_at' => now()->subDay(),
    ]);

    $this->actingAs($this->admin)->get(route('equipment.scan', $this->itemA))
        ->assertOk()->assertSee('Borrowed by you');
});

it('refuses a label sheet for more than 200 selected items', function () {
    Filament::setCurrentPanel('admin');
    $this->actingAs($this->admin);
    $items = EquipmentItem::factory()->count(201)->create(['branch_id' => $this->branchA->id]);

    Livewire::test(ListEquipment::class)
        ->callTableBulkAction('printQrLabels', $items)
        ->assertNotified('Select up to 200 items per label sheet.');
});

it('sends a broken sticker link back to the gear list with a message saying what to do', function () {
    $this->actingAs($this->admin)
        ->get(route('equipment.labels', ['ids' => 'abc']))
        ->assertRedirect(EquipmentItemResource::getUrl('index'))
        ->assertSessionHasErrors('ids.0');

    // Filament keeps the toast in a session mailbox; the browser check (QA step 4) saw it on the gear list.
    expect(session()->has('filament.notifications'))->toBeTrue();
});

it('shows the V14 toolbar card on screen and keeps the print sheet rules unchanged', function () {
    $html = $this->actingAs($this->admin)->get(route('equipment.labels', ['ids' => (string) $this->itemA->id]))
        ->assertOk()
        ->assertSee('data-labels-toolbar', false)
        ->assertSee('data-card="app"', false)
        ->assertSee('data-labels-print', false)
        ->assertSee('window.print()', false)
        ->assertSee('Back to gear')
        ->assertSee(EquipmentItemResource::getUrl('index'), false)
        ->assertSee('1 label')
        ->getContent();

    // The Print pill is a V14 app button (full pill), the toolbar never prints.
    expect($html)->toMatch('/<button[^>]*rounded-full[^>]*data-labels-print/s')
        ->and($html)->toContain('@media print { [data-labels-toolbar] { display: none; } }');

    // The printed label sheet: same stylesheet and markup as before the redesign.
    foreach ([
        '.sheet { display: grid; grid-template-columns: repeat(3, 63mm); grid-auto-rows: 34mm; width: 189mm; margin: 12px auto; }',
        '.label { display: flex; align-items: center; gap: 2mm; padding: 2mm; border: 1px dashed #888; overflow: hidden; break-inside: avoid; }',
        '.qr { flex: none; width: 29mm; height: 29mm; }',
        '@page { size: A4; margin: 10mm 10.5mm; }',
        ".bar { display: none; }\n            .sheet { margin: 0; width: 189mm; }",
        '<main class="sheet">',
        '<section class="label" aria-label="Alpha Mic">',
        '<p class="hint">Scan to borrow or bring back</p>',
    ] as $needle) {
        expect($html)->toContain($needle);
    }
});
