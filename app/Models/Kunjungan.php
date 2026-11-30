<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Table('kunjungan')]
#[Fillable(['tanggal', 'path', 'pengunjung', 'artikel_id', 'sumber', 'created_at'])]
class Kunjungan extends Model
{
    public const UPDATED_AT = null;

    /**
     * @return BelongsTo<Artikel, $this>
     */
    public function artikel(): BelongsTo
    {
        return $this->belongsTo(Artikel::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['tanggal' => 'date'];
    }
}
