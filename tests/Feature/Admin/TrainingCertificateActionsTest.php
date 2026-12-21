<?php

use App\Filament\Pages\TrainingProgress;
use App\Models\Branch;
use App\Models\TrainingCertificate;
use App\Models\TrainingPracticalConfirmation;
use App\Models\User;
use App\Services\TrainingCertificates;
use App\Services\TrainingProgressReport;
use Livewire\Livewire;

// Training v2 slice 4: the certificate column and the "Confirm practical" / "Revoke certificate" actions on the admin
// Training progress page. The page only calls TrainingCertificates, which authorises again.

beforeEach(function () {
    $this->branch = Branch::factory()->create(['name' => 'Home branch']);
    $this->other = Branch::factory()->create(['name' => 'Other branch']);
    $this->admin = User::factory()->branchAdmin($this->branch)->create(['name' => 'Admin']);
    $this->super = User::factory()->superAdmin()->create();
    $this->ready = User::factory()->member($this->branch)->create(['name' => 'Ready Person']);
    passOrientation($this->ready);
    foreach (array_keys(config('training.lessons')) as $key) {
        passLesson($this->ready, $key);
    }
});

function certificateState(User $viewer, User $member): string
{
    $report = app(TrainingProgressReport::class);

    return $report->row($report->members($viewer)->whereKey($member->id)->sole())['certificate'];
}

it('shows none, ready, issued and revoked in the certificate column', function () {
    $fresh = User::factory()->member($this->branch)->create();
    expect(certificateState($this->admin, $fresh))->toBe('none')
        ->and(certificateState($this->admin, $this->ready))->toBe('ready');

    $certificate = app(TrainingCertificates::class)->confirmPractical($this->admin, $this->ready);
    expect(certificateState($this->admin, $this->ready))->toBe('issued');

    app(TrainingCertificates::class)->revoke($this->super, $certificate, 'Mistake');
    expect(certificateState($this->admin, $this->ready))->toBe('revoked');

    Livewire::actingAs($this->admin)->test(TrainingProgress::class)->assertSee('Revoked')->assertSee('Not yet');
});

it('lets a branch-admin confirm the practical of a ready member in their branch, which issues the certificate', function () {
    $fresh = User::factory()->member($this->branch)->create();

    Livewire::actingAs($this->admin)->test(TrainingProgress::class)
        ->assertTableActionVisible('confirmPractical', $this->ready)
        ->assertTableActionHidden('confirmPractical', $fresh)
        ->assertTableActionHidden('revokeCertificate', $this->ready)
        ->callTableAction('confirmPractical', $this->ready, ['note' => 'Ran Sunday sound'])
        ->assertHasNoTableActionErrors();

    expect(TrainingPracticalConfirmation::sole()->note)->toBe('Ran Sunday sound')
        ->and(TrainingCertificate::sole()->user_id)->toBe($this->ready->id);
});

it('cannot confirm a member of another branch, even with a crafted request', function () {
    $theirs = User::factory()->member($this->other)->create();
    passOrientation($theirs);
    foreach (array_keys(config('training.lessons')) as $key) {
        passLesson($theirs, $key);
    }

    Livewire::actingAs($this->admin)->test(TrainingProgress::class)
        ->call('mountTableAction', 'confirmPractical', (string) $theirs->getKey())
        ->assertTableActionNotMounted('confirmPractical');

    expect(TrainingPracticalConfirmation::count())->toBe(0);
});

it('lets the super-admin confirm in any branch and revoke with a required reason', function () {
    $theirs = User::factory()->member($this->other)->create();
    passOrientation($theirs);
    foreach (array_keys(config('training.lessons')) as $key) {
        passLesson($theirs, $key);
    }

    Livewire::actingAs($this->super)->test(TrainingProgress::class)
        ->callTableAction('confirmPractical', $theirs)
        ->assertTableActionVisible('revokeCertificate', $theirs)
        ->callTableAction('revokeCertificate', $theirs, ['reason' => ''])
        ->assertHasTableActionErrors(['reason' => 'required']);
    expect(TrainingCertificate::sole()->revoked_at)->toBeNull();

    Livewire::actingAs($this->super)->test(TrainingProgress::class)
        ->callTableAction('revokeCertificate', $theirs, ['reason' => 'Practical not done'])->assertHasNoTableActionErrors();
    expect(TrainingCertificate::sole()->revoked_reason)->toBe('Practical not done');
});

it('never offers an admin the confirm action on their own row', function () {
    passOrientation($this->admin);
    foreach (array_keys(config('training.lessons')) as $key) {
        passLesson($this->admin, $key);
    }

    Livewire::actingAs($this->admin)->test(TrainingProgress::class)
        ->assertTableActionHidden('confirmPractical', $this->admin)
        ->assertTableActionVisible('confirmPractical', $this->ready);
});

it('never offers a branch-admin the confirm action on another admin', function () {
    $second = User::factory()->branchAdmin($this->branch)->create(['name' => 'Second Admin']);
    passOrientation($second);
    foreach (array_keys(config('training.lessons')) as $key) {
        passLesson($second, $key);
    }

    Livewire::actingAs($this->admin)->test(TrainingProgress::class)
        ->assertTableActionHidden('confirmPractical', $second);
    Livewire::actingAs($this->super)->test(TrainingProgress::class)
        ->assertTableActionVisible('confirmPractical', $second);
});

it('never offers revoke to a branch-admin', function () {
    app(TrainingCertificates::class)->confirmPractical($this->admin, $this->ready);

    Livewire::actingAs($this->admin)->test(TrainingProgress::class)
        ->assertTableActionHidden('revokeCertificate', $this->ready)
        ->call('mountTableAction', 'revokeCertificate', (string) $this->ready->getKey())
        ->assertTableActionNotMounted('revokeCertificate');

    expect(TrainingCertificate::sole()->revoked_at)->toBeNull();
});

it('keeps members off the page', function () {
    Livewire::actingAs($this->ready)->test(TrainingProgress::class)->assertForbidden();
});
