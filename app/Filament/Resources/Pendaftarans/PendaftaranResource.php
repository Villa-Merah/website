<?php

namespace App\Filament\Resources\Pendaftarans;

use App\Enums\Peran;
use App\Filament\Resources\Pendaftarans\Pages\ManagePendaftarans;
use App\Mail\AksesLms;
use App\Models\Cabang;
use App\Models\KlikWhatsapp;
use App\Models\Pendaftaran;
use App\Models\User;
use App\Support\WaktuLokal;
use BackedEnum;
use Closure;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\SelectColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Mail;
use Throwable;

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
        $jumlahBaru = static::getEloquentQuery()->where('status', 'baru')->count();

        return $jumlahBaru > 0 ? (string) $jumlahBaru : null;
    }

    /**
     * Pengajar hanya melihat lead cabangnya sendiri (pendaftar online ikut cabang
     * yang menangani kelas online). Pengajar tanpa cabang tidak melihat lead apa pun.
     *
     * @return Builder<Pendaftaran>
     */
    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();
        $user = auth()->user();

        return $user instanceof User && $user->punyaPeran(Peran::Pengajar)
            ? $query->whereIn('cabang', $user->kodeCabangLead())
            : $query;
    }

    private static function bolehUbah(Pendaftaran $record): bool
    {
        $user = auth()->user();

        return $user instanceof User && $user->can('update', $record);
    }

    /**
     * Data lead dari form website dikunci (hanya status & catatan admin yang diubah).
     */
    public static function dariForm(?Pendaftaran $record = null): bool
    {
        return $record?->sumber === 'form';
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
                Select::make('sumber')->label('Sumber lead')->options(Pendaftaran::SUMBER)->default('whatsapp')->required()
                    ->disableOptionWhen(fn (string $value, ?Pendaftaran $record): bool => $value === 'form' && ! self::dariForm($record))
                    ->disabled(fn (?Pendaftaran $record): bool => self::dariForm($record))
                    ->dehydrated(fn (?Pendaftaran $record): bool => ! self::dariForm($record)),
                Toggle::make('izin_pemasaran')->label('Izin pengukuran iklan (Meta)')->inline(false)
                    ->helperText('Lead dari form: otomatis dari pilihan cookie. Lead manual: aktifkan hanya bila calon siswa/orang tua setuju nomor HP-nya (di-hash) dipakai untuk mengukur iklan.')
                    ->disabled(fn (?Pendaftaran $record): bool => self::dariForm($record))
                    ->dehydrated(fn (?Pendaftaran $record): bool => ! self::dariForm($record)),
                TextInput::make('kode_wa')->label('Kode dari chat WA')->placeholder('VM-7K3QP')->maxLength(12)
                    ->helperText('Tertulis di akhir pesan pertama calon siswa ("Kode saya: …") bila ia menekan tombol WhatsApp di situs.')
                    ->live(onBlur: true)
                    ->dehydrateStateUsing(fn (?string $state): ?string => KlikWhatsapp::rapikanKode($state))
                    ->rule(fn (): Closure => function (string $attribute, mixed $value, Closure $fail): void {
                        if (filled($value) && ! preg_match(KlikWhatsapp::POLA_KODE, (string) KlikWhatsapp::rapikanKode($value))) {
                            $fail('Format kode: VM- diikuti 5 huruf/angka, mis. VM-7K3QP.');
                        }
                    }),
                TextEntry::make('asal_klik')->label('Asal chat')
                    ->state(function (Get $get): string {
                        $kode = KlikWhatsapp::rapikanKode($get('kode_wa'));

                        if ($kode === null) {
                            return 'Isi kode untuk melihat halaman & sumber kampanye asal chat.';
                        }

                        return KlikWhatsapp::query()->where('kode', $kode)->latest('id')->first()?->ringkasan()
                            ?? 'Kode tidak ditemukan (salah ketik, atau diklik oleh admin yang sedang login).';
                    }),
                TextInput::make('nama')->required()->maxLength(100)->disabled(fn (?Pendaftaran $record): bool => self::dariForm($record)),
                TextInput::make('whatsapp')->label('Nomor WhatsApp')->required()->tel()->regex('/^(\+62|62|0)8[0-9]{7,12}$/')
                    ->placeholder('081234567890')->disabled(fn (?Pendaftaran $record): bool => self::dariForm($record)),
                TextInput::make('email')->email()->maxLength(150)->helperText('Dipakai untuk mengirim akses LMS.'),
                Select::make('peran')->options(array_combine(Pendaftaran::PERAN, Pendaftaran::PERAN))->required()->disabled(fn (?Pendaftaran $record): bool => self::dariForm($record)),
                Select::make('kelas')->options(array_combine(Pendaftaran::KELAS, Pendaftaran::KELAS))->required()->disabled(fn (?Pendaftaran $record): bool => self::dariForm($record)),
                Select::make('minat')->options(array_combine(Pendaftaran::MINAT, Pendaftaran::MINAT))->required()->disabled(fn (?Pendaftaran $record): bool => self::dariForm($record)),
                Select::make('cabang')->options(self::opsiCabang())->required()->disabled(fn (?Pendaftaran $record): bool => self::dariForm($record)),
                Textarea::make('catatan')->label('Catatan pendaftar')->disabled(fn (?Pendaftaran $record): bool => self::dariForm($record))->columnSpanFull(),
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
                TextColumn::make('kode_wa')->label('Kode WA')->searchable()->copyable()->placeholder('–')->toggleable(),
                TextColumn::make('minat')->badge(),
                TextColumn::make('sumber')->formatStateUsing(fn (string $state): string => Pendaftaran::SUMBER[$state] ?? $state)->badge()->color('gray'),
                TextColumn::make('cabang')->formatStateUsing(fn (string $state): string => self::opsiCabang()[$state] ?? $state),
                SelectColumn::make('status')->options(Pendaftaran::STATUS)->selectablePlaceholder(false)
                    ->disabled(fn (Pendaftaran $record): bool => ! self::bolehUbah($record)),
                TextColumn::make('akses_lms_dikirim_pada')->label('Akses LMS')->since()->placeholder('Belum dikirim')
                    ->tooltip(fn (Pendaftaran $record): ?string => $record->akses_lms_dikirim_pada ? WaktuLokal::dari($record->akses_lms_dikirim_pada)->translatedFormat('d M Y, H:i').($record->email ? " ke {$record->email}" : '') : null),
            ])
            ->filters([
                SelectFilter::make('status')->options(Pendaftaran::STATUS),
                SelectFilter::make('sumber')->options(Pendaftaran::SUMBER),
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
                self::aksiKirimAksesLms(),
                EditAction::make()->label('Tindak lanjut'),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    /**
     * Kirim email akses LMS ke pendaftar yang sudah terverifikasi menjadi siswa (status "Mendaftar program").
     */
    public static function aksiKirimAksesLms(): Action
    {
        return Action::make('kirimAksesLms')
            ->label(fn (Pendaftaran $record): string => $record->akses_lms_dikirim_pada ? 'Kirim ulang akses LMS' : 'Kirim akses LMS')
            ->icon(Heroicon::OutlinedAcademicCap)
            ->color('warning')
            ->visible(fn (Pendaftaran $record): bool => $record->status === 'daftar')
            ->authorize('kirimAksesLms')
            ->modalHeading(fn (Pendaftaran $record): string => "Kirim akses LMS ke {$record->nama}")
            ->modalDescription(fn (): string => 'Email dikirim dari '.config('mail.from.address').', berisi tombol masuk ke LMS dan pesan di bawah.')
            ->modalSubmitActionLabel('Kirim email')
            ->fillForm(fn (Pendaftaran $record): array => [
                'email' => $record->email,
                'pesan' => "Akun LMS kamu sudah aktif.\nUsername: \nPassword: \n\nSegera ganti password setelah berhasil masuk.",
            ])
            ->schema([
                TextInput::make('email')->label('Email siswa')->email()->required()->maxLength(150),
                Textarea::make('pesan')->label('Pesan (mis. username & password LMS)')->required()->rows(6),
            ])
            ->action(function (Pendaftaran $record, array $data): void {
                $record->update(['email' => $data['email']]);

                try {
                    Mail::to($data['email'])->send(new AksesLms($record, $data['pesan']));
                } catch (Throwable $e) {
                    report($e);
                    Notification::make()->danger()->title('Email gagal terkirim')
                        ->body('Cek pengaturan SMTP (MAIL_PASSWORD berisi App Password Gmail) lalu coba lagi.')->send();

                    return;
                }

                $record->update(['akses_lms_dikirim_pada' => now()]);
                Notification::make()->success()->title("Akses LMS terkirim ke {$data['email']}")->send();
            });
    }

    public static function getPages(): array
    {
        return [
            'index' => ManagePendaftarans::route('/'),
        ];
    }
}
