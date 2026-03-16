<?php

namespace Net7\FilamentTaxonomies\Filament\Resources;

use Net7\FilamentTaxonomies\Filament\Resources\TermResource\Pages\ListTerms;
use Net7\FilamentTaxonomies\Filament\Resources\TermResource\Pages\CreateTerm;
use Net7\FilamentTaxonomies\Filament\Resources\TermResource\Pages\EditTerm;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables\Table;
use Net7\FilamentTaxonomies\Filament\Resources\TermResource\Pages;
use Net7\FilamentTaxonomies\Models\Term;
use BackedEnum;
use Filament\Schemas\Schema;

class TermResource extends Resource
{
    protected static ?string $model = Term::class;

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-tag';

    protected static bool $shouldRegisterNavigation = false;

    public static function getFormSchema()
    {
        return [];
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components(self::getFormSchema());
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([])
            ->filters([])
            ->recordActions([])
            ->toolbarActions([]);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListTerms::route('/'),
            'create' => CreateTerm::route('/create'),
            'edit' => EditTerm::route('/{record}/edit'),
        ];
    }
}
