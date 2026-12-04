<?php

namespace App\Models;

use App\Models\Concerns\Berurutan;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;

#[Table('program')]
#[Fillable(['kode', 'kategori', 'judul', 'label', 'ringkas', 'paket', 'sorotan', 'untuk', 'jalur', 'format', 'durasi', 'biaya', 'detail', 'aktif', 'urutan'])]
class Program extends Model
{
    use Berurutan;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['paket' => 'array', 'detail' => 'array', 'aktif' => 'boolean'];
    }

    /**
     * Isi satu bagian halaman detail. Teks berbaris (cocok, fasilitas) dipecah per baris.
     *
     * @return list<string>
     */
    public function daftarBaris(string $kunci): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/\R/', (string) data_get($this->detail, $kunci, '')) ?: [])));
    }
}
