<?php

namespace Net7\FilamentTaxonomies\Filament\Resources;

use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Net7\FilamentTaxonomies\Filament\Resources\TaxonomyResource\RelationManagers\TermsRelationManager;
use Net7\FilamentTaxonomies\Filament\Resources\TaxonomyResource\Pages\ListTaxonomies;
use Net7\FilamentTaxonomies\Filament\Resources\TaxonomyResource\Pages\CreateTaxonomy;
use Net7\FilamentTaxonomies\Filament\Resources\TaxonomyResource\Pages\EditTaxonomy;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Grid;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;

use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Str;
use Net7\FilamentTaxonomies\Enums\TaxonomyStates;
use Net7\FilamentTaxonomies\Enums\TaxonomyTypes;
use Net7\FilamentTaxonomies\Filament\Resources\TaxonomyResource\Pages;
use Net7\FilamentTaxonomies\Models\Taxonomy;
use BackedEnum;
use Filament\Schemas\Schema;

class TaxonomyResource extends Resource
{
    protected static ?string $model = Taxonomy::class;

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-squares-2x2';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
                Section::make([
                    TextInput::make('name')
                        ->required()
                        ->unique(Taxonomy::class, 'name', ignoreRecord: true)
                        ->live(onBlur: true)
                        ->afterStateUpdated(function (Get $get, Set $set, ?string $state) {
                            if ($state) {
                                $set('slug', Str::slug($state));
                            }
                        }),
                    TextInput::make('slug')
                        ->disabled()
                        ->dehydrated()
                        ->helperText('Auto-generated from name'),
                    Textarea::make('description'),
                ]),
                Section::make([
                    Select::make('state')
                        ->options(TaxonomyStates::options())
                        ->required(),
                    Select::make('type')
                        ->options(TaxonomyTypes::options())
                        ->required(),
                ])->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name'),
                TextColumn::make('description')->limit(50),
                TextColumn::make('state')
                    ->badge()
                    ->formatStateUsing(fn ($state) => $state instanceof TaxonomyStates ? $state->getLabel() : $state)
                    ->icon(fn ($state) => $state instanceof TaxonomyStates ? $state->getIcon() : null)
                    ->color(fn ($state) => $state instanceof TaxonomyStates ? $state->getColor() : 'gray'),
                TextColumn::make('type')
                    ->badge()
                    ->formatStateUsing(fn ($state) => $state instanceof TaxonomyTypes ? $state->getLabel() : $state)
                    ->icon(fn ($state) => $state instanceof TaxonomyTypes ? $state->getIcon() : null)
                    ->color(fn ($state) => $state instanceof TaxonomyTypes ? $state->getColor() : 'gray'),
                TextColumn::make('terms_count')->counts('terms'),
            ])
            ->filters([
                //
            ])
            ->recordActions([
                ActionGroup::make([
                    EditAction::make(),
                    DeleteAction::make(),
                ]),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            TermsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListTaxonomies::route('/'),
            'create' => CreateTaxonomy::route('/create'),
            'edit' => EditTaxonomy::route('/{record}/edit'),
        ];
    }
}
