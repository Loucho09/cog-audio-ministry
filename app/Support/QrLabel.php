<?php

namespace App\Support;

use App\Models\EquipmentItem;
use chillerlan\QRCode\Common\EccLevel;
use chillerlan\QRCode\Output\QROutputInterface;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;

/** The only place that touches the QR package: turns an item into an inline SVG and a short label. */
class QrLabel
{
    /** Inline SVG (data-URI off, no external images) encoding the absolute scan URL. */
    public function svg(EquipmentItem $item): string
    {
        $options = new QROptions([
            'outputType' => QROutputInterface::MARKUP_SVG,
            'outputBase64' => false,
            'eccLevel' => EccLevel::M,
            'addQuietzone' => true,
            'drawLightModules' => false,
            'svgAddXmlHeader' => false,
            'svgUseFillAttributes' => true,
        ]);

        return (new QRCode($options))->render($this->url($item));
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
}
