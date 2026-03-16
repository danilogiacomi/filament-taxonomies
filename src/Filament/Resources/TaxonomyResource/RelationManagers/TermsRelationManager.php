<?php

namespace Net7\FilamentTaxonomies\Filament\Resources\TaxonomyResource\RelationManagers;

use Filament\Forms\Components\Textarea;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Illuminate\Support\Str;
use Filament\Forms\Components\Select;
use Closure;
use Filament\Tables\Columns\TextColumn;
use Filament\Actions\CreateAction;
use Filament\Actions\ActionGroup;
use Filament\Actions\EditAction;
use Filament\Actions\Action;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\TextInput;
use Filament\Actions\DeleteAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Forms;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;
use Net7\FilamentTaxonomies\Enums\UriTypes;
use Net7\FilamentTaxonomies\Models\Term;
use Filament\Schemas\Schema;

class TermsRelationManager extends RelationManager
{
    protected static string $relationship = 'terms';

    public function form(Schema $schema): Schema
    {
        return $schema->components([
                Textarea::make('name')
                    ->required()
                    ->columnSpanFull()
                    ->maxLength(1000)
                    ->autosize()
                    ->live(onBlur: true)
                    ->afterStateUpdated(function (Get $get, Set $set, ?string $state) {
                        if ($state) {
                            $set('slug', Str::slug($state));
                        }
                    })
                    // ->rules([
                    //     function (Forms\Get $get) {
                    //         return function (string $attribute, $value, \Closure $fail) use ($get) {
                    //             $termId = $get('id');
                    //             $existingTerm = Term::where('name', $value)
                    //                 ->when($termId, fn ($query) => $query->where('id', '!=', $termId))
                    //                 ->whereHas('taxonomies', function ($query) use ($get) {
                    //                     $taxonomyIds = collect($get('taxonomies') ?? [])->pluck('id')->filter();
                    //                     if ($taxonomyIds->isNotEmpty()) {
                    //                         $query->whereIn('taxonomies.id', $taxonomyIds);
                    //                     }
                    //                 })->first();
                    //             if ($existingTerm) {
                    //                 $fail('The name has already been taken inside the current taxonomy.');
                    //             }
                    //         };
                    //     },
                    // ])
                    ,
                Textarea::make('slug')
                    ->columnSpanFull()
                    ->maxLength(1000)
                    ->autosize()
                    ->disabled()
                    ->dehydrated()
                    ->helperText('Auto-generated from name'),
                Select::make('parent_id')
                    ->label('Parent Term')
                    ->columnSpanFull()
                    ->options(function (Get $get) {
                        $currentId = $get('id');

                        // Get all potential parent terms
                        $terms = Term::where('id', '!=', $currentId)->get();

                        // Filter out terms that would create hierarchy level > MAX_HIERARCHY_LEVEL
                        $validParents = $terms->filter(function ($term) {
                            $parentLevel = $term->calculateLevel();

                            return ($parentLevel + 1) < Term::MAX_HIERARCHY_LEVEL;
                        });

                        return $validParents->pluck('name', 'id');
                    })
                    ->searchable()
                    ->nullable()
                    ->preload()
                    ->helperText('Maximum hierarchy depth is '.Term::MAX_HIERARCHY_LEVEL.' levels')
                    ->rules([
                        function () {
                            return function (string $attribute, $value, Closure $fail) {
                                if ($value && request()->route('record')) {
                                    $currentId = request()->route('record');
                                    if ($value == $currentId) {
                                        $fail('A term cannot be its own parent.');
                                    }
                                }

                                // Additional validation for hierarchy level
                                if ($value) {
                                    $parentTerm = Term::find($value);
                                    if ($parentTerm && ($parentTerm->calculateLevel() + 1) >= Term::MAX_HIERARCHY_LEVEL) {
                                        $fail('Selecting this parent would exceed the maximum hierarchy depth of '.Term::MAX_HIERARCHY_LEVEL.' levels.');
                                    }
                                }
                            };
                        },
                    ]),
                Textarea::make('description')
                    ->columnSpanFull(),
                TagsInput::make('aliases')
                    ->label('Aliases')
                    ->placeholder('e.g. Machine Learning, Clinical Trials'),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name')
            ->columns([
                TextColumn::make('name')->wrap(),
                TextColumn::make('description')
                    ->limit(50),
                TextColumn::make('parent.name')
                    ->label('Parent')
                    ->sortable(),
            ])
            ->filters([
                //
            ])
            ->headerActions([
                CreateAction::make()
                    ->after(function (Term $record) {
                        // Regenerate URI after taxonomy relationship is established
                        if ($record->uri_type === UriTypes::internal) {
                            $record->update(['uri' => $record->generateInternalUri()]);
                        }
                    }),
            ])
            ->recordActions([
                ActionGroup::make([
                    EditAction::make(),
                    Action::make('semantic_data')
                        ->label('Manage Semantic Metadata')
                        ->icon('heroicon-o-code-bracket')
                        ->color('info')
                        ->schema([
                            Toggle::make('is_external_uri')
                                ->label('Use External URI')
                                ->helperText('Enable to define a custom external URI instead of auto-generated internal URI')
                                ->live()
                                ->columnSpanFull(),
                            TextInput::make('uri')
                                ->label('URI')
                                ->required()
                                ->url()
                                ->columnSpanFull()
                                ->disabled(fn (Get $get) => ! $get('is_external_uri'))
                                ->helperText('Must not use the same domain as this application')
                                ->rules([
                                    function (Get $get) {
                                        return function (string $attribute, $value, Closure $fail) use ($get) {
                                            if ($get('is_external_uri') && ! empty($value)) {
                                                $appDomain = parse_url(env('APP_URL'), PHP_URL_HOST);
                                                $uriDomain = parse_url($value, PHP_URL_HOST);
                                                if ($uriDomain === $appDomain) {
                                                    $fail('External URI cannot use the same domain as this application.');
                                                }
                                            }
                                        };
                                    },
                                ]),
                            TextInput::make('exact_match_uri')
                                ->label('Exact Match URI')
                                ->url()
                                ->columnSpanFull()
                                ->nullable(),
                        ])
                        ->fillForm(fn (Term $record): array => [
                            'is_external_uri' => $record->uri_type === UriTypes::external,
                            'uri' => $record->uri,
                            'exact_match_uri' => $record->exact_match_uri,
                        ])
                        ->action(function (array $data, Term $record): void {
                            if ($data['is_external_uri']) {
                                $uriType = UriTypes::external;
                                $uri = $data['uri'];
                            } else {
                                $uriType = UriTypes::internal;
                                $uri = $record->generateInternalUri();
                            }

                            $record->update([
                                'uri_type' => $uriType,
                                'uri' => $uri,
                                'exact_match_uri' => $data['exact_match_uri'],
                            ]);
                        }),
                    DeleteAction::make(),
                ])->iconButton(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
