<?php

namespace App\Filament\Resources\Users;

use App\Enums\Peran;
use App\Filament\Resources\Users\Pages\ManageUsers;
use App\Models\Cabang;
use App\Models\User;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Validation\Rules\Password;
use UnitEnum;

/**
 * Menu Pengguna (khusus Superadmin): membuat akun, mengatur peran (RBAC), dan mereset 2FA.
 */
class UserResource extends Resource
{
    protected static ?string $model = User::class;

    protected static ?string $slug = 'pengguna';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected static string|UnitEnum|null $navigationGroup = 'Sistem';

    protected static ?int $navigationSort = 1;

    protected static ?string $modelLabel = 'Pengguna';

    protected static ?string $pluralModelLabel = 'Pengguna';

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->columns(2)
            ->components([
                TextInput::make('name')->label('Nama')->required()->maxLength(255),
                TextInput::make('email')->email()->required()->maxLength(255)->unique(ignoreRecord: true),
                Select::make('peran')
                    ->options(Peran::opsi())
                    ->default(Peran::Pengajar->value)
                    ->required()
                    ->selectablePlaceholder(false)
                    ->live()
                    // Superadmin tidak bisa menurunkan perannya sendiri (mencegah panel tanpa Superadmin).
                    ->disabled(fn (?User $record): bool => $record?->is(auth()->user()) ?? false)
                    ->helperText(fn (Get $get): ?string => Peran::tryFrom((string) $get('peran'))?->keterangan()),
                Select::make('cabang_kode')
                    ->label('Cabang')
                    ->options(fn (): array => Cabang::query()->terurut()->pluck('nama', 'kode')->all())
                    ->visible(fn (Get $get): bool => $get('peran') === Peran::Pengajar->value)
                    ->required(fn (Get $get): bool => $get('peran') === Peran::Pengajar->value)
                    ->helperText('Pengajar hanya melihat lead dari cabang ini.'),
                TextInput::make('password')
                    ->label(fn (?User $record): string => $record ? 'Password baru (kosongkan bila tidak diganti)' : 'Password')
                    ->password()
                    ->revealable()
                    ->autocomplete('new-password')
                    ->rule(Password::min(12)->letters()->numbers())
                    ->required(fn (?User $record): bool => $record === null)
                    ->dehydrated(fn (?string $state): bool => filled($state))
                    ->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('name')
            ->columns([
                TextColumn::make('name')->label('Nama')->searchable()->weight('bold')
                    ->description(fn (User $record): string => $record->email),
                TextColumn::make('peran')->badge()
                    ->formatStateUsing(fn (Peran $state): string => $state->label())
                    ->color(fn (Peran $state): string => match ($state) {
                        Peran::Superadmin => 'danger',
                        Peran::Pengajar => 'info',
                        Peran::Kontributor => 'success',
                        Peran::Cs => 'warning',
                        default => 'gray',
                    }),
                TextColumn::make('cabang.nama')->label('Cabang')->placeholder('-'),
                IconColumn::make('app_authentication_secret')->label('2FA')
                    ->state(fn (User $record): bool => filled($record->app_authentication_secret))
                    ->boolean(),
                TextColumn::make('created_at')->label('Dibuat')->since()->sortable(),
            ])
            ->filters([
                SelectFilter::make('peran')->options(Peran::opsi()),
            ])
            ->recordActions([
                Action::make('reset2fa')
                    ->label('Reset 2FA')
                    ->icon(Heroicon::OutlinedKey)
                    ->color('warning')
                    ->visible(fn (User $record): bool => filled($record->app_authentication_secret))
                    ->requiresConfirmation()
                    ->modalDescription('Dipakai bila HP pengguna hilang. Saat login berikutnya, pengguna wajib mengaktifkan 2FA lagi.')
                    ->authorize('update')
                    ->action(function (User $record): void {
                        $record->saveAppAuthenticationSecret(null);
                        $record->saveAppAuthenticationRecoveryCodes(null);
                        Notification::make()->success()->title("2FA {$record->name} direset")->send();
                    }),
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageUsers::route('/'),
        ];
    }
}
