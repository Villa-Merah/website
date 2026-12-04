<?php

namespace App\Filament\Widgets;

use App\Filament\Concerns\KhususSuperadmin;
use App\Filament\Resources\Pendaftarans\PendaftaranResource;
use App\Models\Pendaftaran;
use Filament\Actions\Action;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class PendaftarTerbaru extends TableWidget
{
    use KhususSuperadmin;

    protected static ?int $sort = 6;

    protected int|string|array $columnSpan = ['md' => 1, 'xl' => 3];

    protected static ?string $heading = 'Pendaftar terbaru';

    public function table(Table $table): Table
    {
        return $table
            ->query(Pendaftaran::query()->latest())
            ->paginated(false)
            ->modifyQueryUsing(fn ($query) => $query->limit(6))
            ->headerActions([
                Action::make('semua')->label('Lihat semua')->link()->url(PendaftaranResource::getUrl('index')),
            ])
            ->columns([
                TextColumn::make('nama')->weight('bold')
                    ->description(fn (Pendaftaran $record): string => "{$record->minat} · Kelas {$record->kelas}"),
                TextColumn::make('cabang')->formatStateUsing(fn (string $state): string => PendaftaranResource::opsiCabang()[$state] ?? $state),
                TextColumn::make('status')->badge()
                    ->formatStateUsing(fn (string $state): string => Pendaftaran::STATUS[$state] ?? $state)
                    ->color(fn (string $state): string => match ($state) {
                        'baru' => 'danger',
                        'dihubungi' => 'warning',
                        'trial' => 'info',
                        'daftar' => 'success',
                        default => 'gray',
                    }),
                TextColumn::make('created_at')->label('Masuk')->since(),
            ])
            ->recordActions([
                Action::make('chat')->label('Chat')->icon(Heroicon::OutlinedChatBubbleOvalLeft)->color('success')
                    ->url(fn (Pendaftaran $record): string => $record->whatsappPendaftarUrl())->openUrlInNewTab(),
            ])
            ->emptyStateHeading('Belum ada pendaftar')
            ->emptyStateDescription('Pendaftar dari form trial class akan muncul di sini.');
    }
}
