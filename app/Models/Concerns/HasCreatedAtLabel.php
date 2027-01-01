<?php

namespace App\Models\Concerns;

/**
 * Creation date in the Brazilian format, for the lists of the panel.
 *
 * The model needs "created_at_label" in $appends.
 */
trait HasCreatedAtLabel
{
    public function getCreatedAtLabelAttribute(): string
    {
        return $this->created_at?->format('d/m/Y H:i') ?? '';
    }
}
