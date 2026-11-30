<?php

namespace App\Http\Controllers;

use App\Models\Pengaturan;
use App\Models\PersetujuanCookie;
use App\Support\Persetujuan;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class PrivasiController extends Controller
{
    public function kebijakan(): View
    {
        return view('pages.kebijakan-privasi', [
            'isi' => (string) Pengaturan::ambil('privasi.isi', ''),
            'diperbarui' => Pengaturan::ambil('privasi.diperbarui'),
        ]);
    }

    /**
     * Mencatat pilihan pengunjung di banner cookie sebagai bukti persetujuan.
     */
    public function catat(Request $request): Response
    {
        $data = $request->validate([
            'analitik' => ['required', 'boolean'],
            'pemasaran' => ['required', 'boolean'],
        ]);

        PersetujuanCookie::query()->create([
            'pengunjung' => hash('sha256', $request->ip().'|'.$request->userAgent().'|'.config('app.key')),
            'analitik' => $data['analitik'],
            'pemasaran' => $data['pemasaran'],
            'versi' => Persetujuan::versi(),
            'created_at' => now(),
        ]);

        return response()->noContent();
    }
}
