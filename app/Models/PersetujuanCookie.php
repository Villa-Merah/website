<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;

#[Table('persetujuan_cookie')]
#[Fillable(['pengunjung', 'analitik', 'pemasaran', 'versi', 'created_at'])]
class PersetujuanCookie extends Model
{
    public const UPDATED_AT = null;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['analitik' => 'boolean', 'pemasaran' => 'boolean'];
    }
}
