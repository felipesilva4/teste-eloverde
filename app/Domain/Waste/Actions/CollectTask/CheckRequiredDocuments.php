<?php

namespace App\Domain\Waste\Actions\CollectTask;

use App\Domain\Document\Models\Document;
use Illuminate\Support\Collection;

class CheckRequiredDocuments
{
    /**
     * @param  Collection<int, Document>  $documents
     * @param  Collection<int, int>  $requiredTypeIds
     * @return list<string>
     */
    public function blockers(Collection $documents, Collection $requiredTypeIds): array
    {
        $documentsByType = $documents->groupBy('document_type_id');
        $today = today();
        $blockers = [];

        foreach ($requiredTypeIds as $typeId) {
            $documentsOfType = $documentsByType->get($typeId);

            if ($documentsOfType === null) {
                $blockers[] = 'missing_required_documents';

                continue;
            }

            $currentDocuments = $documentsOfType->reject(
                fn (Document $document): bool => $document->expires_at?->lt($today) ?? false,
            );

            if ($currentDocuments->contains('status', Document::STATUS_VALID)) {
                continue;
            }

            if ($currentDocuments->count() < $documentsOfType->count()) {
                $blockers[] = 'expired_required_documents';
            }

            if ($documentsOfType->contains(fn (Document $document): bool => $document->status !== Document::STATUS_VALID)) {
                $blockers[] = 'invalid_required_documents';
            }
        }

        return array_values(array_unique($blockers));
    }
}
