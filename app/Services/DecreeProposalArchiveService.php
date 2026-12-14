<?php

namespace App\Services;

use App\Models\DecreeProposal;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DecreeProposalArchiveService
{
    public function restore(DecreeProposal $proposal, User $actor): DecreeProposal
    {
        $connection = (string) ($proposal->getConnectionName() ?: config('database.default'));

        return DB::connection($connection)->transaction(function () use ($proposal, $actor, $connection): DecreeProposal {
            $locked = DecreeProposal::on($connection)
                ->withTrashed()
                ->whereKey($proposal->getKey())
                ->lockForUpdate()
                ->first();

            if (! $locked instanceof DecreeProposal || ! $locked->trashed()) {
                throw ValidationException::withMessages([
                    'proposal' => 'Riwayat pengajuan tidak ditemukan atau sudah aktif.',
                ]);
            }

            abort_unless($actor->can('restore', $locked), 403);

            if ($this->hasActiveConflict($locked, $connection)) {
                throw ValidationException::withMessages([
                    'proposal' => 'Riwayat tidak dapat dipulihkan karena sudah memiliki pengajuan aktif dengan identitas yang sama.',
                ]);
            }

            $locked->restore();

            return $locked->fresh();
        });
    }

    private function hasActiveConflict(DecreeProposal $proposal, string $connection): bool
    {
        $query = DecreeProposal::on($connection)
            ->whereKeyNot($proposal->getKey())
            ->whereIn('status', [
                DecreeProposal::STATUS_SUBMITTED,
                DecreeProposal::STATUS_APPROVED,
                DecreeProposal::STATUS_COMPLETED,
                DecreeProposal::STATUS_REVISION,
            ]);

        if (filled($proposal->employee_id)) {
            return $query->where('employee_id', $proposal->employee_id)->exists();
        }

        $email = strtolower(trim((string) ($proposal->candidate_email ?: $proposal->candidateSnapshotValue('email'))));
        $employeeCode = strtoupper(trim((string) $proposal->candidateSnapshotValue('employee_code')));
        $nuptk = strtoupper(trim((string) $proposal->candidateSnapshotValue('nuptk')));

        return $query
            ->where(function (Builder $identity) use ($email, $employeeCode, $nuptk): void {
                if (filled($email)) {
                    $identity->where('candidate_email', $email);
                }

                if (filled($employeeCode)) {
                    $identity->orWhereJsonContains('legacy_snapshot->employee_code', $employeeCode);
                }

                if (filled($nuptk)) {
                    $identity->orWhereJsonContains('legacy_snapshot->nuptk', $nuptk);
                }
            })
            ->exists();
    }
}
