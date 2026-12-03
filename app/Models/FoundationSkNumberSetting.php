<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
#[Fillable(['periode','nomor_pattern','nomor_awal','nomor_akhir','nomor_berikutnya','digit_nomor','nomor_text','school_ids','user_ids','is_active'])]
class FoundationSkNumberSetting extends Model
{
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'nomor_awal' => 'integer',
            'nomor_akhir' => 'integer',
            'nomor_berikutnya' => 'integer',
            'digit_nomor' => 'integer',
            'school_ids' => 'array',
            'user_ids' => 'array',
        ];
    }

    public function allowsUser(User $user): bool
    {
        $userIds = array_map('intval', $this->user_ids ?? []);
        $schoolIds = array_map('intval', $this->school_ids ?? []);

        if ($userIds !== []) {
            return in_array((int) $user->getKey(), $userIds, true);
        }

        if ($schoolIds === []) {
            return true;
        }

        return in_array((int) $user->employee?->school_id, $schoolIds, true);
    }

    public function hasAvailableNumber(): bool
    {
        return $this->nomor_akhir === null || $this->nomor_berikutnya <= $this->nomor_akhir;
    }
}
