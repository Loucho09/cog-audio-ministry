<?php

namespace App\Services;

use App\Enums\TrainingLevel;
use App\Exceptions\TrainingRecordException;
use App\Models\Skill;
use App\Models\TrainingRecord;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Training records module. Domain rules only: who may manage records at all
 * stays in the policies, branch visibility in the BelongsToBranch scope.
 */
class TrainingRecordService
{
    public function record(
        User $actor,
        User $member,
        Skill $skill,
        TrainingLevel $level,
        CarbonImmutable $trainedOn,
        ?User $trainer = null,
        ?string $trainerName = null,
        ?string $notes = null,
    ): TrainingRecord {
        // A trainer account wins over a typed name: only one is ever stored.
        $trainerName = $trainer !== null ? null : $this->clean($trainerName);

        $this->assertRules($actor, $member, $skill, $trainedOn, $trainer, $trainerName);

        return TrainingRecord::create([
            'branch_id' => $member->branch_id,
            'user_id' => $member->id,
            'skill_id' => $skill->id,
            'level' => $level,
            'trained_on' => $trainedOn->toDateString(),
            'trainer_id' => $trainer?->id,
            'trainer_name' => $trainerName,
            'notes' => $this->clean($notes),
            'recorded_by_id' => $actor->id,
        ]);
    }

    /**
     * @param  array<string, mixed>  $changes  any of user_id, skill_id, level, trained_on, trainer_id, trainer_name, notes
     */
    public function update(User $actor, TrainingRecord $record, array $changes): TrainingRecord
    {
        $allowed = ['user_id', 'skill_id', 'level', 'trained_on', 'trainer_id', 'trainer_name', 'notes'];
        $data = array_intersect_key($changes, array_flip($allowed));
        $merged = array_merge($record->only($allowed), $data);

        // The actor must be allowed to manage the record as it is today, then as it will be.
        $this->assertActorBranch($actor, $record->member ?? User::findOrFail($record->user_id));
        if (! $actor->hasRole('super-admin') && (int) $record->branch_id !== (int) $actor->branch_id) {
            throw TrainingRecordException::memberOtherBranch();
        }

        $member = User::findOrFail($merged['user_id']);
        $skill = Skill::findOrFail($merged['skill_id']);
        $trainer = $merged['trainer_id'] !== null ? User::findOrFail($merged['trainer_id']) : null;
        $trainerName = $trainer !== null ? null : $this->clean($merged['trainer_name']);
        $trainedOn = $merged['trained_on'] instanceof \DateTimeInterface
            ? CarbonImmutable::instance($merged['trained_on'])->startOfDay()
            : CarbonImmutable::parse($merged['trained_on'])->startOfDay();

        // Only re-check a skill that is changing: an old record may point at a skill retired since.
        $skillChanged = array_key_exists('skill_id', $data) && (int) $data['skill_id'] !== (int) $record->skill_id;
        // Same for the member's role: an old record keeps its member even if they were promoted since.
        $memberChanged = array_key_exists('user_id', $data) && (int) $data['user_id'] !== (int) $record->user_id;
        $this->assertRules($actor, $member, $skill, $trainedOn, $trainer, $trainerName, checkSkill: $skillChanged, checkMember: $memberChanged);

        $record->update([
            'branch_id' => $member->branch_id,
            'user_id' => $member->id,
            'skill_id' => $skill->id,
            'level' => $merged['level'] instanceof TrainingLevel ? $merged['level'] : TrainingLevel::from($merged['level']),
            'trained_on' => $trainedOn->toDateString(),
            'trainer_id' => $trainer?->id,
            'trainer_name' => $trainerName,
            'notes' => $this->clean($merged['notes']),
        ]);

        return $record->refresh();
    }

    /**
     * Latest record per skill (by trained_on, then id), ordered by skill sort order then name.
     * Latest record wins, even if it is a lower level.
     *
     * @return Collection<int, array{skill: Skill, level: TrainingLevel, trained_on: Carbon, trainer: ?string, record: TrainingRecord}>
     */
    public function currentSkills(User $member): Collection
    {
        return TrainingRecord::query()
            ->where('user_id', $member->id)
            ->with(['skill', 'trainer'])
            ->orderByDesc('trained_on')
            ->orderByDesc('id')
            ->get()
            ->unique('skill_id')
            ->sortBy([
                fn ($a, $b) => $a->skill->sort_order <=> $b->skill->sort_order,
                fn ($a, $b) => strcasecmp($a->skill->name, $b->skill->name),
            ])
            ->values()
            ->map(fn (TrainingRecord $r) => [
                'skill' => $r->skill,
                'level' => $r->level,
                'trained_on' => $r->trained_on,
                'trainer' => $r->trainerLabel(),
                'record' => $r,
            ]);
    }

    private function assertRules(User $actor, User $member, Skill $skill, CarbonImmutable $trainedOn, ?User $trainer, ?string $trainerName, bool $checkSkill = true, bool $checkMember = true): void
    {
        $this->assertActorBranch($actor, $member);

        if ($checkMember && ! $member->hasRole('member')) {
            throw TrainingRecordException::notAMember();
        }

        if ($checkSkill && ! $skill->is_active) {
            throw TrainingRecordException::skillInactive();
        }

        if ($trainedOn->startOfDay()->greaterThan(CarbonImmutable::today())) {
            throw TrainingRecordException::futureDate();
        }

        if ($trainer === null && $trainerName === null) {
            throw TrainingRecordException::trainerRequired();
        }

        if ($trainer !== null
            && ! $trainer->hasRole('super-admin')
            && (int) $trainer->branch_id !== (int) $member->branch_id) {
            throw TrainingRecordException::trainerOtherBranch();
        }
    }

    private function assertActorBranch(User $actor, User $member): void
    {
        if ($member->branch_id === null) {
            throw TrainingRecordException::memberHasNoBranch();
        }

        if ($actor->hasRole('super-admin')) {
            return;
        }

        if ($actor->branch_id === null) {
            throw TrainingRecordException::actorHasNoBranch();
        }

        if ((int) $actor->branch_id !== (int) $member->branch_id) {
            throw TrainingRecordException::memberOtherBranch();
        }
    }

    private function clean(?string $value): ?string
    {
        $value = $value === null ? null : trim($value);

        return $value === '' ? null : $value;
    }
}
