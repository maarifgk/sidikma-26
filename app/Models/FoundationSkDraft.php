<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['batch_id', 'user_id', 'nomor_urut', 'nomor_sk', 'tanggal_sk', 'berlaku_mulai', 'berlaku_sampai', 'signer_name', 'signer_title', 'status', 'document_id'])]
class FoundationSkDraft extends Model
{
    public const STATUS_DRAFT = 'draft';
    public const STATUS_GENERATED = 'generated';

    protected function casts(): array
    {
        return ['tanggal_sk' => 'date', 'berlaku_mulai' => 'date', 'berlaku_sampai' => 'date', 'nomor_urut' => 'integer'];
    }

    public function batch(): BelongsTo { return $this->belongsTo(FoundationSkBatch::class, 'batch_id'); }
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function document(): BelongsTo { return $this->belongsTo(FoundationSkDocument::class, 'document_id'); }

    public function isGenerated(): bool { return $this->status === self::STATUS_GENERATED; }
}
