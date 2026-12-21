<?php

namespace App\Services;

use App\Models\SecurityEvent;
use App\Models\TrainingCertificate;
use App\Models\TrainingPracticalConfirmation;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * Basic training certificates (training v2 slice 4, brain/Features/virtual-basic-training.md).
 *
 * Honest claim: the server cannot see what a member did on the simulator. A certificate means the orientation quiz and
 * every published lesson's questions were passed (both scored on the server) AND an admin confirmed the practical in
 * person. Order does not matter: issueIfReady() runs after every pass and every confirmation. One certificate per member
 * (user_id unique); a revoked one keeps its row and is never re-issued automatically. Name, branch and lesson count are
 * snapshots, so a lesson added or unpublished later never changes an issued certificate.
 */
class TrainingCertificates
{
    /** Crockford-style base32: no I, L, O or U, so a printed code is easy to read out and type. */
    private const ALPHABET = '0123456789ABCDEFGHJKMNPQRSTVWXYZ';

    private const CODE_LENGTH = 12;

    public function __construct(private TrainingLessons $lessons) {}

    /**
     * What the member has done towards the certificate. lessons_* and quizzes_passed count published lessons only.
     * ready = every condition holds (at least one published lesson is needed).
     *
     * @return array{orientation_passed: bool, lessons_done: int, lessons_total: int, quizzes_passed: int, practical_confirmed: bool, ready: bool}
     */
    public function eligibility(User $member): array
    {
        $progress = $this->lessons->progressFor($member);
        $orientation = $this->lessons->practicalUnlocked($member);
        $total = $progress->count();
        $quizzes = $progress->where('quiz_passed', true)->count(); // quiz_passed_at, not completed_at: old rows have no quiz
        $practical = TrainingPracticalConfirmation::query()->where('user_id', $member->id)->whereNull('revoked_at')->exists();

        return [
            'orientation_passed' => $orientation,
            'lessons_done' => $progress->where('done', true)->count(),
            'lessons_total' => $total,
            'quizzes_passed' => $quizzes,
            'practical_confirmed' => $practical,
            'ready' => $orientation && $total > 0 && $quizzes >= $total && $practical, // same rule as TrainingProgressReport::row()
        ];
    }

    /**
     * An admin confirms the member did the practical in person. Safe to call again (the first confirmation stays).
     * Issues the certificate at once when everything else is done.
     *
     * @return TrainingCertificate|null the certificate issued by this call, if any
     *
     * @throws AuthorizationException their own account (super-admin too), not an admin, the member is outside the admin's
     *                                branch, or a branch-admin confirming another admin
     * @throws ValidationException note longer than 300 characters
     */
    public function confirmPractical(User $actor, User $member, ?string $note = null): ?TrainingCertificate
    {
        // Checked here, before the Gate: Gate::before lets the super-admin skip every policy.
        if ($actor->is($member)) {
            throw new AuthorizationException('Nobody can confirm their own practical.');
        }
        if ($actor->hasRole('super-admin') && ! $member->hasAnyRole(['member', 'branch-admin', 'super-admin'])) {
            throw new AuthorizationException('Only ministry accounts take the training.');
        }
        Gate::forUser($actor)->authorize('confirmPractical', [TrainingCertificate::class, $member]);
        $note = Validator::make(['note' => filled($note) ? trim($note) : null], ['note' => ['nullable', 'string', 'max:300']])->validate()['note'];

        if (! TrainingPracticalConfirmation::query()->where('user_id', $member->id)->exists()) {
            try {
                (new TrainingPracticalConfirmation)->forceFill([
                    'user_id' => $member->id,
                    'confirmed_by' => $actor->id,
                    'note' => $note,
                    'confirmed_at' => now(),
                ])->save();
                $this->log($member, $actor, 'training_practical.confirmed');
            } catch (UniqueConstraintViolationException) {
                // Another admin confirmed at the same moment: theirs stands.
            }
        }

        return $this->issueIfReady($member);
    }

    /**
     * Issues the certificate when every condition holds and the member never had one (revoked included).
     *
     * @return TrainingCertificate|null the new certificate, or null when not ready or already issued
     */
    public function issueIfReady(User $member): ?TrainingCertificate
    {
        if (! $this->eligibility($member)['ready']) {
            return null;
        }

        try {
            return DB::transaction(function () use ($member) {
                // The confirmation row is unique per member: locking it queues concurrent issues.
                $confirmation = TrainingPracticalConfirmation::query()->where('user_id', $member->id)->whereNull('revoked_at')->lockForUpdate()->first();
                if ($confirmation === null || TrainingCertificate::query()->where('user_id', $member->id)->exists()) {
                    return null;
                }
                $member->loadMissing('branch');
                $certificate = new TrainingCertificate;
                $certificate->forceFill([
                    'user_id' => $member->id,
                    'branch_id' => $member->branch_id,
                    'code' => $this->newCode(),
                    'member_name' => $member->name,
                    'branch_name' => $member->branch?->name,
                    'lessons_count' => $this->lessons->summary($member)['total'],
                    'issued_at' => now(),
                    'confirmed_by' => $confirmation->confirmed_by,
                ])->save();

                return $certificate;
            });
        } catch (UniqueConstraintViolationException) {
            return null; // issued by a parallel request
        }
    }

    /** The member's certificate (issued or revoked), or null. */
    public function certificateFor(User $member): ?TrainingCertificate
    {
        return TrainingCertificate::query()->where('user_id', $member->id)->first();
    }

    /**
     * Public check of a printed code. Unknown and malformed codes give the same answer. Returns only what is printed
     * on the certificate: no email, no scores.
     *
     * @return array{status: 'valid'|'revoked'|'not_found', name?: string, branch?: ?string, issued_at?: Carbon, lessons_count?: int}
     */
    public function verify(string $code): array
    {
        $code = strtoupper(preg_replace('/[\s-]+/', '', mb_substr($code, 0, 40)));
        $certificate = preg_match('/^['.self::ALPHABET.']{'.self::CODE_LENGTH.'}$/', $code) === 1
            ? TrainingCertificate::query()->where('code', $code)->first()
            : null;

        if ($certificate === null) {
            return ['status' => 'not_found'];
        }

        return [
            'status' => $certificate->isRevoked() ? 'revoked' : 'valid',
            'name' => $certificate->member_name,
            'branch' => $certificate->branch_name,
            'issued_at' => $certificate->issued_at,
            'lessons_count' => $certificate->lessons_count,
        ];
    }

    /**
     * Super-admin only. Keeps the row (the verify page then says revoked) and logs a security event. Safe to call again.
     * Permanent by design (owner-approved, simpler): the member can never get a new certificate.
     *
     * @throws AuthorizationException
     * @throws ValidationException reason missing or longer than 300 characters
     */
    public function revoke(User $actor, TrainingCertificate $certificate, string $reason): void
    {
        Gate::forUser($actor)->authorize('revoke', $certificate);
        $reason = Validator::make(['reason' => trim($reason)], ['reason' => ['required', 'string', 'max:300']])->validate()['reason'];
        if ($certificate->isRevoked()) {
            return;
        }

        DB::transaction(function () use ($actor, $certificate, $reason) {
            $certificate->forceFill(['revoked_at' => now(), 'revoked_by' => $actor->id, 'revoked_reason' => $reason])->save();
            // The practical sign-off is withdrawn with it.
            TrainingPracticalConfirmation::query()->where('user_id', $certificate->user_id)->whereNull('revoked_at')
                ->each(fn (TrainingPracticalConfirmation $row) => $row->forceFill(['revoked_at' => now()])->save());
            $this->log($certificate->member()->firstOrFail(), $actor, 'training_certificate.revoked', ['certificate_id' => $certificate->id]);
        });
    }

    /** Random, not derived from any id; retried on the (tiny) chance of a clash. */
    private function newCode(): string
    {
        do {
            $code = '';
            for ($i = 0; $i < self::CODE_LENGTH; $i++) {
                $code .= self::ALPHABET[random_int(0, 31)];
            }
        } while (TrainingCertificate::query()->where('code', $code)->exists());

        return $code;
    }

    /** @param  array<string, mixed>  $meta  never the certificate code */
    private function log(User $member, User $actor, string $action, array $meta = []): void
    {
        SecurityEvent::create([
            'user_id' => $member->id,
            'actor_id' => $actor->id,
            'action' => $action,
            'meta' => $meta ?: null,
            'ip' => request()?->ip(),
        ]);
    }
}
