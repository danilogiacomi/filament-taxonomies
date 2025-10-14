<?php

namespace Net7\FilamentTaxonomies\Observers;

use Net7\FilamentTaxonomies\Models\EntityTerm;

class EntityTermObserver
{
    public function updated(EntityTerm $entityTerm)
    {
        $entityTerm->entity->touch();
    }
}