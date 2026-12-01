<?php

namespace App\Filament\Resources\Faqs;

use App\Filament\Resources\Faqs\Pages\ManageFaqs;
use App\Models\Faq;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

class FaqResource extends Resource
{
    protected static ?string $model = Faq::class;

    protected static ?string $slug = 'faq';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedQuestionMarkCircle;

    protected static string|UnitEnum|null $navigationGroup = 'Konten Situs';

    protected static ?int $navigationSort = 5;

    protected static ?string $modelLabel = 'FAQ';

    protected static ?string $pluralModelLabel = 'FAQ';

    protected static ?string $recordTitleAttribute = 'tanya';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->columns(2)
            ->components([
                TextInput::make('tanya')->label('Pertanyaan')->required()->maxLength(255)->columnSpanFull(),
                Textarea::make('jawab')->label('Jawaban')->required()->rows(6)->columnSpanFull()
                    ->helperText('Baris yang diawali "- " tampil sebagai poin. Pisahkan paragraf dengan baris kosong.'),
                TextInput::make('kategori')->maxLength(60)
                    ->datalist(['Seputar Villa Merah', 'Jalur Masuk PTN', 'Portofolio Seni & Desain'])
                    ->helperText('Pengelompokan di halaman FAQ.'),
                Toggle::make('aktif')->default(true),
                Toggle::make('tampil_beranda')->label('Tampil di beranda'),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->reorderable('urutan')
            ->defaultSort('urutan')
            ->paginated(false)
            ->columns([
                TextColumn::make('tanya')->label('Pertanyaan')->searchable()->wrap(),
                TextColumn::make('kategori')->badge()->sortable(),
                ToggleColumn::make('aktif'),
                ToggleColumn::make('tampil_beranda')->label('Beranda'),
            ])
            ->filters([
                SelectFilter::make('kategori')->options(fn (): array => Faq::query()->whereNotNull('kategori')->distinct()->orderBy('kategori')->pluck('kategori', 'kategori')->all()),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageFaqs::route('/'),
        ];
    }
}
