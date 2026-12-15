<?php

namespace App\Support;

use App\Models\EquipmentItem;
use chillerlan\QRCode\Common\EccLevel;
use chillerlan\QRCode\Data\QRMatrix;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;

/**
 * The only place that touches the QR package: turns an item (or any link) into an inline SVG and a short label.
 * Black only: round dots, solid corner eyes and the COG Audio logo in the middle (resources/svg/qr-logo.svg).
 */
class QrLabel
{
    /** Empty modules around the code; scanners need 4. */
    private const QUIET_ZONE = 4;

    /** The smallest QR version the logo fits in (49 x 49 modules). Longer links may use a bigger one. */
    private const MIN_VERSION = 8;

    /**
     * Modules left empty for the logo: row => [from, to] spans, counted from the centre module.
     * They follow the outline of qr-logo.svg, so a new logo file needs new spans. Keep the cleared area
     * under about 20% of the code: error correction level H has to rebuild what is missing.
     */
    private const LOGO_GAPS = [
        -9 => [[9, 10]],
        -8 => [[9, 11]],
        -7 => [[8, 11], [14, 15]],
        -6 => [[7, 10], [14, 16]],
        -5 => [[6, 10], [13, 15]],
        -4 => [[6, 10], [13, 16]],
        -3 => [[-18, -13], [-11, -6], [-2, 3], [5, 10], [13, 16]],
        -2 => [[-19, -5], [-3, 20]],
        -1 => [[-20, 20]],
        0 => [[-20, 20]],
        1 => [[-20, 18]],
        2 => [[-20, 16]],
        3 => [[-20, 15]],
        4 => [[-19, 3], [5, 8], [11, 13]],
        5 => [[-18, -13], [-11, -6], [-3, 3], [5, 8], [11, 13]],
        6 => [[-16, -15], [-9, -8], [-1, 3], [5, 8], [10, 12]],
        7 => [[0, 2], [5, 8], [10, 12]],
        8 => [[0, 2], [5, 7], [11, 12]],
        9 => [[0, 1]],
    ];

    private ?string $logo = null;

    /** Inline SVG (no external images) encoding the absolute scan URL. */
    public function svg(EquipmentItem $item): string
    {
        return $this->svgForUrl($this->url($item));
    }

    /** The same look for any link: the join poster and a member's invite QR use it too. */
    public function svgForUrl(string $url): string
    {
        $matrix = $this->matrix($url);
        $size = $matrix->getSize();
        $box = $size + 2 * self::QUIET_ZONE;

        return sprintf(
            '<svg xmlns="http://www.w3.org/2000/svg" viewBox="%1$d %1$d %2$d %2$d">%3$s%4$s%5$s</svg>',
            -self::QUIET_ZONE,
            $box,
            $this->dots($matrix, $size),
            $this->eyes($size),
            $this->logo($size),
        );
    }

    /** Human label only; never part of the token. */
    public function shortCode(EquipmentItem $item): string
    {
        return 'EQ-'.str_pad((string) $item->id, 4, '0', STR_PAD_LEFT);
    }

    public function url(EquipmentItem $item): string
    {
        return route('equipment.scan', $item);
    }

    private function matrix(string $url): QRMatrix
    {
        return (new QRCode(new QROptions([
            'versionMin' => self::MIN_VERSION,
            'eccLevel' => EccLevel::H,
            'addQuietzone' => false,
        ])))->addByteSegment($url)->getQRMatrix();
    }

    /** One short stroked line with round ends per dark module: draws a dot, and keeps a 200-label page small. */
    private function dots(QRMatrix $matrix, int $size): string
    {
        $path = '';

        for ($y = 0; $y < $size; $y++) {
            for ($x = 0; $x < $size; $x++) {
                if ($matrix->check($x, $y) && ! $this->inEye($x, $y, $size) && ! $this->inLogo($x, $y, $size)) {
                    $path .= "M$x.5 $y.5h.01";
                }
            }
        }

        return '<path fill="none" stroke="#000" stroke-width=".92" stroke-linecap="round" d="'.$path.'"/>';
    }

    /** The three corner squares stay solid: dotted ones are hard to find for many scanners. */
    private function eyes(int $size): string
    {
        $svg = '';

        foreach ([[0, 0], [$size - 7, 0], [0, $size - 7]] as [$x, $y]) {
            $svg .= sprintf('<rect x="%d.5" y="%d.5" width="6" height="6" rx="1.6" fill="none" stroke="#000"/>', $x, $y)
                .sprintf('<rect x="%d" y="%d" width="3" height="3" rx=".9"/>', $x + 2, $y + 2);
        }

        return $svg;
    }

    /** The logo file is 40 x 20 modules, placed on the centre of the code. */
    private function logo(int $size): string
    {
        $this->logo ??= trim((string) file_get_contents(resource_path('svg/qr-logo.svg')));

        return str_replace('<svg ', sprintf('<svg x="%s" y="%s" width="40" height="20" ', $size / 2 - 20, $size / 2 - 10), $this->logo);
    }

    private function inEye(int $x, int $y, int $size): bool
    {
        return ($x < 7 && $y < 7) || ($x >= $size - 7 && $y < 7) || ($x < 7 && $y >= $size - 7);
    }

    private function inLogo(int $x, int $y, int $size): bool
    {
        $middle = intdiv($size, 2);

        foreach (self::LOGO_GAPS[$y - $middle] ?? [] as [$from, $to]) {
            if ($x - $middle >= $from && $x - $middle <= $to) {
                return true;
            }
        }

        return false;
    }
}
