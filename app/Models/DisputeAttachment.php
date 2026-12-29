<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DisputeAttachment extends Model
{
    use HasFactory;

    protected $fillable = ['dispute_id', 'path'];

    public function dispute(): BelongsTo
    {
        return $this->belongsTo(Dispute::class);
    }
}