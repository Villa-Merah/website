<?php

namespace App\Filament\Pages;

use App\Models\User;
use App\Support\PeriodeDashboard;
use App\Support\WaktuLokal;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Pages\Dashboard as DashboardDasar;
use Filament\Pages\Dashboard\Concerns\HasFiltersForm;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Widgets\AccountWidget;
use Filament\Widgets\Widget;

class Dashboard extends DashboardDasar
{
    use HasFiltersForm;

    protected static ?string $title = 'Dashboard';

    /**
     * Statistik bisnis hanya untuk Superadmin; peran lain melihat kartu akun saja.
     *
     * @return array<class-string<Widget>>
     */
    public function getWidgets(): array
    {
        return $this->untukSuperadmin() ? parent::getWidgets() : [AccountWidget::class];
    }

    public function filtersForm(Schema $schema): Schema
    {
        if (! $this->untukSuperadmin()) {
            return $schema->components([]);
        }

        return $schema->components([
            Section::make()
                ->columns(['md' => 3])
                ->columnSpanFull()
                ->components([
                    Select::make('periode')
                        ->label('Periode')
                        ->options(PeriodeDashboard::PILIHAN)
                        ->default('30')
                        ->selectablePlaceholder(false)
                        ->live(),
                    DatePicker::make('mulai')
                        ->label('Dari tanggal')
                        ->maxDate(WaktuLokal::hariIni())
                        ->visible(fn (Get $get): bool => $get('periode') === 'kustom'),
                    DatePicker::make('selesai')
                        ->label('Sampai tanggal')
                        ->maxDate(WaktuLokal::hariIni())
                        ->visible(fn (Get $get): bool => $get('periode') === 'kustom'),
                ]),
        ]);
    }

    private function untukSuperadmin(): bool
    {
        $user = auth()->user();

        return $user instanceof User && $user->adalahSuperadmin();
    }

    /**
     * @return int|array<string, int>
     */
    public function getColumns(): int|array
    {
        return ['md' => 2, 'xl' => 4];
    }
}
