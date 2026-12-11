<?php

namespace App\View\Components;

use App\Services\PhonePush as Phones;
use App\Support\ThisPhone;
use Illuminate\View\Component;
use Illuminate\View\View;

/** Phone messages for this phone: the dashboard card, or the "This phone" card in settings. Nothing while the push keys are missing. */
class PhonePush extends Component
{
    public function __construct(private Phones $phones, private ThisPhone $phone, public string $variant = 'card') {}

    public function shouldRender(): bool
    {
        return auth()->check() && $this->phones->ready();
    }

    public function render(): View
    {
        return view('components.phone-push', [
            'key' => config('webpush.vapid.public_key'),
            'saved' => $this->phone->fingerprint(auth()->user()),
        ]);
    }
}
