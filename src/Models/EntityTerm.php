<?php

namespace Net7\FilamentTaxonomies\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Net7\FilamentTaxonomies\Observers\EntityTermObserver;

#[ObservedBy([EntityTermObserver::class])]
class EntityTerm extends Model
{
    protected $fillable = [
        'entity_type',
        'entity_id',
        'type',
        'taxonomy_id',
        'term_id',
    ];

    public function entity()
    {
        return $this->morphTo();
    }

    public function term()
    {
        return $this->belongsTo(Term::class);
    }

    public function taxonomy()
    {
        return $this->belongsTo(Taxonomy::class, 'taxonomy_id');
    }
}
