<?php

namespace App\Filament\Resources\Programs\Pages;

use App\Filament\Resources\Programs\ProgramResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Url;

/**
 * Daftar program. Menu sidebar per kategori membuka halaman ini dengan ?kategori=...
 */
class ManagePrograms extends ManageRecords
{
    protected static string $resource = ProgramResource::class;

    #[Url]
    public ?string $kategori = null;

    public function getTitle(): string
    {
        return filled($this->kategori) ? 'Program '.$this->kategori : 'Semua program';
    }

    public function table(Table $table): Table
    {
        return $table->modifyQueryUsing(fn (Builder $query): Builder => $query
            ->with('induk')->withCount('turunan')
            ->when(filled($this->kategori), fn (Builder $query): Builder => $query->where('kategori', $this->kategori)));
    }

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->fillForm(fn (): array => ['kategori' => $this->kategori, 'aktif' => true]),
        ];
    }
}
