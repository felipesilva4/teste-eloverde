<?php

namespace App\Domain\Waste\Actions\CollectTask;

use App\Domain\Waste\Models\CollectTask;
use App\Domain\Waste\Repositories\CollectTaskRepository;
use Illuminate\Database\Eloquent\Collection;

class FindDuplicateCollectTasks
{
    public function __construct(private readonly CollectTaskRepository $collectTaskRepository) {}

    /**
     * @param  Collection<int, CollectTask>  $collectTasks
     * @return array<int, int>
     */
    public function relatedIds(Collection $collectTasks): array
    {
        $candidates = $this->collectTaskRepository->findDuplicateCandidates($collectTasks->modelKeys())
            ->groupBy($this->groupKey(...));

        $relatedIds = [];

        foreach ($collectTasks as $collectTask) {
            $relatedTask = $candidates->get($this->groupKey($collectTask))?->first(
                fn (CollectTask $candidate): bool => $candidate->id !== $collectTask->id,
            );

            if ($relatedTask !== null) {
                $relatedIds[$collectTask->id] = $relatedTask->id;
            }
        }

        return $relatedIds;
    }

    private function groupKey(CollectTask $collectTask): string
    {
        $wasteIds = $collectTask->items->pluck('waste_id')->unique()->sort()->implode(',');

        return implode(':', [$collectTask->waste_generation_point_id, $collectTask->scheduled_to->toDateString(), $wasteIds]);
    }
}
