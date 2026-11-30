<?php

namespace App\Filament\Resources\Videos;

use App\Filament\Resources\Videos\Pages\ManageVideos;
use App\Models\Video;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;
use UnitEnum;

class VideoResource extends Resource
{
    protected static ?string $model = Video::class;

    protected static ?string $slug = 'video';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPlayCircle;

    protected static string|UnitEnum|null $navigationGroup = 'Galeri & Testimoni';

    protected static ?int $navigationSort = 3;

    protected static ?string $modelLabel = 'Video YouTube';

    protected static ?string $pluralModelLabel = 'Video YouTube';

    protected static ?string $recordTitleAttribute = 'judul';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->columns(2)
            ->components([
                TextInput::make('youtube_id')->label('Link atau ID YouTube')->required()->columnSpanFull()
                    ->placeholder('https://www.youtube.com/watch?v=xW56jOq41I4')
                    ->dehydrateStateUsing(fn (?string $state): ?string => preg_match('~(?:v=|youtu\.be/|embed/|shorts/)([A-Za-z0-9_-]{11})~', (string) $state, $cocok) ? $cocok[1] : $state)
                    ->rule('regex:~^(https?://\S+|[A-Za-z0-9_-]{11})$~'),
                TextInput::make('judul')->required()->maxLength(255),
                TextInput::make('label')->maxLength(60)->placeholder('Arsitektur'),
                Toggle::make('tampil_beranda')->label('Tampil di Beranda'),
                Toggle::make('aktif')->default(true),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->reorderable('urutan')
            ->defaultSort('urutan')
            ->paginated(false)
            ->columns([
                ImageColumn::make('thumbnail')->state(fn ($record): string => "https://i.ytimg.com/vi/{$record->youtube_id}/mqdefault.jpg")->imageHeight(54),
                TextColumn::make('judul')->searchable()->weight('bold')->wrap(),
                TextColumn::make('label')->badge(),
                ToggleColumn::make('tampil_beranda')->label('Beranda'),
                ToggleColumn::make('aktif'),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageVideos::route('/'),
        ];
    }
}
