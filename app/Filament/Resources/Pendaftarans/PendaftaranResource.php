<?php

namespace App\Filament\Resources\Pendaftarans;

use App\Filament\Resources\Pendaftarans\Pages\ManagePendaftarans;
use App\Models\Cabang;
use App\Models\Pendaftaran;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\SelectColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class PendaftaranResource extends Resource
{
    protected static ?string $model = Pendaftaran::class;

    protected static ?string $slug = 'pendaftar';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserPlus;

    protected static ?int $navigationSort = -1;

    protected static ?string $modelLabel = 'Pendaftar';

    protected static ?string $pluralModelLabel = 'Pendaftar Trial Class';

    protected static ?string $recordTitleAttribute = 'nama';

    public static function getNavigationBadge(): ?string
    {
        $jumlahBaru = Pendaftaran::query()->where('status', 'baru')->count();

        return $jumlahBaru > 0 ? (string) $jumlahBaru : null;
    }

    public static function opsiCabang(): array
    {
        return [...Cabang::query()->terurut()->pluck('nama', 'kode')->all(), 'online' => 'Kelas Online'];
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->columns(2)
            ->components([
                TextInput::make('nama')->disabled(),
                TextInput::make('whatsapp')->disabled(),
                TextInput::make('peran')->disabled(),
                TextInput::make('kelas')->disabled(),
                TextInput::make('minat')->disabled(),
                Select::make('cabang')->options(self::opsiCabang())->disabled(),
                Textarea::make('catatan')->label('Catatan pendaftar')->disabled()->columnSpanFull(),
                Select::make('status')->options(Pendaftaran::STATUS)->required(),
                Textarea::make('catatan_admin')->label('Catatan admin')->rows(3)->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('created_at')->label('Masuk')->dateTime('d M Y, H:i')->sortable(),
                TextColumn::make('nama')->searchable()->weight('bold')
                    ->description(fn (Pendaftaran $record): string => "{$record->peran} · Kelas {$record->kelas}"),
                TextColumn::make('whatsapp')->searchable()->copyable(),
                TextColumn::make('minat')->badge(),
                TextColumn::make('cabang')->formatStateUsing(fn (string $state): string => self::opsiCabang()[$state] ?? $state),
                SelectColumn::make('status')->options(Pendaftaran::STATUS)->selectablePlaceholder(false),
            ])
            ->filters([
                SelectFilter::make('status')->options(Pendaftaran::STATUS),
                SelectFilter::make('cabang')->options(fn (): array => self::opsiCabang()),
                SelectFilter::make('minat')->options(array_combine(Pendaftaran::MINAT, Pendaftaran::MINAT)),
            ])
            ->recordActions([
                Action::make('whatsapp')
                    ->label('Chat')
                    ->icon(Heroicon::OutlinedChatBubbleOvalLeft)
                    ->color('success')
                    ->url(fn (Pendaftaran $record): string => $record->whatsappPendaftarUrl())
                    ->openUrlInNewTab(),
                EditAction::make()->label('Tindak lanjut'),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManagePendaftarans::route('/'),
        ];
    }
}
