<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\{BelongsTo, HasMany};

#[Fillable(['name', 'sk_template_id', 'scope', 'school_id', 'user_id', 'decree_period', 'nomor_awal', 'digit_nomor', 'nomor_text', 'tanggal_sk', 'berlaku_mulai', 'berlaku_sampai', 'signer_name', 'signer_title', 'status', 'created_by'])]
class FoundationSkBatch extends Model
{
    public const SCOPE_USER = 'user';
    public const SCOPE_SCHOOL = 'school';
    public const SCOPE_PERIOD = 'period';

    protected function casts(): array
    {
        return ['tanggal_sk' => 'date', 'berlaku_mulai' => 'date', 'berlaku_sampai' => 'date', 'nomor_awal' => 'integer', 'digit_nomor' => 'integer'];
    }

    public function template(): BelongsTo { return $this->belongsTo(FoundationSkTemplate::class, 'sk_template_id'); }
    public function school(): BelongsTo { return $this->belongsTo(School::class); }
    public function drafts(): HasMany { return $this->hasMany(FoundationSkDraft::class, 'batch_id'); }
    public function creator(): BelongsTo { return $this->belongsTo(User::class, 'created_by'); }

    public function scopeLabel(): string
    {
        return match ($this->scope) {
            self::SCOPE_USER => 'Per guru/pegawai',
            self::SCOPE_SCHOOL => 'Per sekolah'.($this->decree_period ? ' · periode '.$this->decree_period : ''),
            default => 'Per periode '.$this->decree_period.($this->school_id ? ' · '.($this->school?->name ?? 'sekolah') : ''),
        };
    }
}
