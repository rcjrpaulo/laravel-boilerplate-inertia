<?php

namespace App\Models\Concerns;

/**
 * Data de criação no formato brasileiro, para as listas do painel.
 *
 * O model precisa ter "created_at_label" em $appends.
 */
trait HasCreatedAtLabel
{
    public function getCreatedAtLabelAttribute(): string
    {
        return $this->created_at?->format('d/m/Y H:i') ?? '';
    }
}
