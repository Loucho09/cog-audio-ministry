<?php

use App\Models\GalleryImage;
use Illuminate\Validation\ValidationException;

// Security hardening batch 2: bundled "images/..." paths may not climb out with "..".
it('rejects a bundled image path that climbs out of images/', function (string $path) {
    expect(fn () => GalleryImage::factory()->create(['path' => $path]))->toThrow(ValidationException::class);
})->with([
    'dot dot' => 'images/../../.env',
    'backslash' => 'images\\..\\x.jpg',
    'leading dots' => 'images/./../x.jpg',
]);

it('still accepts a normal bundled image path', function () {
    expect(GalleryImage::factory()->create(['path' => 'images/gallery/placeholder-1.jpg'])->exists)->toBeTrue();
});
