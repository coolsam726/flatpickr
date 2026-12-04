<?php

use Coolsam\Flatpickr\Forms\Components\Flatpickr;
use Coolsam\Flatpickr\Tests\TestCase;
use Filament\Schemas\Schema;

uses(TestCase::class)->in(__DIR__);

/**
 * Filament 4.0.0 resolves typed closure parameters through the parent schema,
 * so rules can only be evaluated on a field that has a container.
 */
function validationRulesFor(Flatpickr $component): array
{
    Schema::make()
        ->components([$component])
        ->getComponents(withActions: false, withHidden: true);

    return $component->getValidationRules();
}
