<?php

namespace App\Http\Controllers;

use App\Models\Promo;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;

class PromoController extends Controller
{
    private const KOLOM = ['tampil' => 'jumlah_tampil', 'klik' => 'jumlah_klik', 'tutup' => 'jumlah_tutup'];

    /**
     * Mencatat tampil / klik / tutup pop-up promo untuk statistik di admin.
     */
    public function catat(Request $request, Promo $promo): Response
    {
        $data = $request->validate(['aksi' => ['required', Rule::in(array_keys(self::KOLOM))]]);

        // Pratinjau admin tidak ikut dihitung, begitu juga promo yang sedang tidak tayang
        // (mencegah statistik digelembungkan lewat ID promo lama/nonaktif).
        if (! $request->boolean('pratinjau') && Promo::query()->tayang()->whereKey($promo->getKey())->exists()) {
            $promo->increment(self::KOLOM[$data['aksi']]);
        }

        return response()->noContent();
    }
}
