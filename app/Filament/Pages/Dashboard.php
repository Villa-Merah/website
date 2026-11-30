<?php

namespace App\Filament\Pages;

use App\Support\PeriodeDashboard;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Pages\Dashboard as DashboardDasar;
use Filament\Pages\Dashboard\Concerns\HasFiltersForm;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

class Dashboard extends DashboardDasar
{
    use HasFiltersForm;

    protected static ?string $title = 'Dashboard';

    public function filtersForm(Schema $schema): Schema
    {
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
                        ->maxDate(today())
                        ->visible(fn (Get $get): bool => $get('periode') === 'kustom'),
                    DatePicker::make('selesai')
                        ->label('Sampai tanggal')
                        ->maxDate(today())
                        ->visible(fn (Get $get): bool => $get('periode') === 'kustom'),
                ]),
        ]);
    }

    /**
     * @return int|array<string, int>
     */
    public function getColumns(): int|array
    {
        return ['md' => 2, 'xl' => 4];
    }
}
