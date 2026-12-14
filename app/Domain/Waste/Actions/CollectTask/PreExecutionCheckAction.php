<?php

namespace App\Domain\Waste\Actions\CollectTask;

use App\Domain\Document\Repositories\DocumentTypeRepository;
use App\Domain\Waste\DTO\CollectTask\PreExecutionCheckResultDTO;
use App\Domain\Waste\Models\CollectTask;
use App\Domain\Waste\Repositories\CollectTaskRepository;
use Illuminate\Support\Collection;

class PreExecutionCheckAction
{
    public function __construct(
        private readonly CollectTaskRepository $collectTaskRepository,
        private readonly DocumentTypeRepository $documentTypeRepository,
        private readonly CheckRequiredDocuments $checkRequiredDocuments,
        private readonly FindDuplicateCollectTasks $findDuplicateCollectTasks,
    ) {}

    public function execute(Collection $collectTaskIds): Collection
    {
        $collectTasks = $this->collectTaskRepository->findForPreExecutionCheck($collectTaskIds)
            ->keyBy('id');

        if ($collectTasks->isEmpty()) {
            return collect();
        }

        $requiredTypeIds = $this->documentTypeRepository->requiredIds();
        $relatedIds = $this->findDuplicateCollectTasks->relatedIds($collectTasks);

        return $collectTasks
            ->map(fn (CollectTask $task): PreExecutionCheckResultDTO => $this->check(
                $task,
                $requiredTypeIds,
                $relatedIds[$task->id] ?? null,
            ))
            ->sortBy(fn (PreExecutionCheckResultDTO $result): array => [
                $result->priority !== 'high',
                $result->can_execute,
                $collectTasks->get($result->collect_task_id)->scheduled_to,
                $result->collect_task_id,
            ])
            ->values();
    }

    private function check(CollectTask $task, Collection $requiredTypeIds, ?int $relatedId): PreExecutionCheckResultDTO
    {
        $invalidState = $task->state !== CollectTask::STATE_PROGRAMMING;
        $documentBlockers = $this->checkRequiredDocuments->blockers($task->wasteGenerationPoint->documents, $requiredTypeIds);
        $duplicate = $relatedId !== null;
        $blockers = [
            ...($invalidState ? ['invalid_state'] : []),
            ...$documentBlockers,
            ...($duplicate ? ['duplicate_collect_for_same_day'] : []),
        ];

        $actions = array_values(array_filter([
            $invalidState ? 'fix_state' : null,
            $documentBlockers !== [] ? 'review_documents' : null,
            $duplicate ? 'review_or_merge' : null,
        ]));

        return new PreExecutionCheckResultDTO(
            collect_task_id: $task->id,
            can_execute: $blockers === [],
            priority: $task->is_urgent ? 'high' : 'normal',
            blockers: $blockers,
            suggested_action: match (count($actions)) {
                0 => 'execute',
                1 => $actions[0],
                default => 'manual_review',
            },
            related_collect_task_id: $relatedId,
        );
    }
}
