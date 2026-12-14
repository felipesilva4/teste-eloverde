<?php

namespace App\Domain\Document\Repositories;

use App\Domain\Document\Models\DocumentType;
use Illuminate\Support\Collection;

class DocumentTypeRepository
{
    /** @return Collection<int, int> */
    public function requiredIds(): Collection
    {
        return DocumentType::query()
            ->where('is_required', true)
            ->orderBy('id')
            ->pluck('id');
    }
}
