<?php

namespace App\Filament\Resources\Pendaftarans\Pages;

use App\Filament\Resources\Pendaftarans\PendaftaranResource;
use App\Models\Pendaftaran;
use App\Support\WaktuLokal;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Filament\Support\Icons\Heroicon;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ManagePendaftarans extends ManageRecords
{
    protected static string $resource = PendaftaranResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('Tambah lead manual')->icon(Heroicon::OutlinedPlus)
                ->modalHeading('Tambah lead dari WhatsApp / Instagram / cabang'),
            Action::make('ekspor')
                ->label('Unduh CSV')
                ->icon(Heroicon::OutlinedArrowDownTray)
                ->visible(fn (): bool => auth()->user()?->can('export', Pendaftaran::class) ?? false)
                ->action(fn (): StreamedResponse => $this->eksporCsv()),
        ];
    }

    /**
     * Unduh semua pendaftar sebagai CSV (bisa dibuka di Excel / Google Sheets).
     */
    public function eksporCsv(): StreamedResponse
    {
        // Method publik Livewire bisa dipanggil langsung, jadi izin dicek di sini juga.
        abort_unless(auth()->user()?->can('export', Pendaftaran::class), 403);

        $cabang = PendaftaranResource::opsiCabang();

        return response()->streamDownload(function () use ($cabang) {
            $file = fopen('php://output', 'w');
            fwrite($file, "\xEF\xBB\xBF");
            fputcsv($file, ['Tanggal (WIB)', 'Nama', 'WhatsApp', 'Peran', 'Kelas', 'Minat', 'Cabang', 'Catatan', 'Status', 'Catatan admin']);

            Pendaftaran::query()->latest()->lazy()->each(function (Pendaftaran $item) use ($file, $cabang) {
                fputcsv($file, [
                    WaktuLokal::dari($item->created_at)->format('Y-m-d H:i'),
                    $item->nama,
                    $item->whatsapp,
                    $item->peran,
                    $item->kelas,
                    $item->minat,
                    $cabang[$item->cabang] ?? $item->cabang,
                    $item->catatan,
                    Pendaftaran::STATUS[$item->status] ?? $item->status,
                    $item->catatan_admin,
                ]);
            });

            fclose($file);
        }, 'pendaftar-trial-class-'.now(WaktuLokal::ZONA)->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
