<?php

namespace App\Http\Controllers;

use App\Models\Artikel;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ArtikelController extends Controller
{
    public function index(): View
    {
        return view('pages.artikel.index', [
            'artikel' => Artikel::query()->terbit()->latest('terbit_pada')->paginate(9),
        ]);
    }

    public function show(Request $request, Artikel $artikel): View
    {
        abort_unless($artikel->sudahTerbit(), 404);

        // Hitung satu view per artikel per sesi pengunjung.
        $kunciSesi = "artikel_dilihat.{$artikel->id}";
        if (! $request->session()->has($kunciSesi)) {
            $request->session()->put($kunciSesi, true);
            $artikel->increment('jumlah_view');
        }

        $request->attributes->set('artikel_id', $artikel->id);

        return view('pages.artikel.show', [
            'artikel' => $artikel,
            'lainnya' => Artikel::query()->terbit()->whereKeyNot($artikel->getKey())->latest('terbit_pada')->take(3)->get(),
        ]);
    }

    /**
     * Dipanggil saat pengunjung menekan tombol share. Menghitung klik tombol,
     * bukan jumlah share yang benar-benar terkirim di platform.
     */
    public function bagikan(Request $request, Artikel $artikel): Response
    {
        abort_unless($artikel->sudahTerbit(), 404);

        $data = $request->validate(['platform' => ['required', Rule::in(array_keys(Artikel::PLATFORM_SHARE))]]);

        $artikel->catatShare($data['platform']);

        return response()->noContent();
    }
}
