<?php

use App\Models\EquipmentItem;
use Illuminate\Support\Facades\Process;

// The camera's "is this our label?" rule lives in resources/js/equipment/parse-label.js.
// Its tests use Node's built-in runner (no extra package); this runs them with the PHP suite.
it('passes the parseLabel JavaScript rule tests', function () {
    if (! Process::run('node --version')->successful()) {
        $this->markTestSkipped('Node is not installed.');
    }

    $result = Process::path(base_path())->run('node --test tests/js/parse-label.test.mjs');

    expect($result->successful())->toBeTrue($result->output().$result->errorOutput());
});

it('keeps label tokens in the shape parseLabel accepts', function () {
    expect(EquipmentItem::newToken())->toMatch('/^[A-Za-z0-9]{32}$/');
});
