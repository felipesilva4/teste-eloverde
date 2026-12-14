<?php

namespace App\Domain\Waste\Repositories;

use App\Domain\Waste\Models\CollectTask;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;

class CollectTaskRepository
{
    /**
     * @param  Collection<int, int|string>  $collectTaskIds
     * @return EloquentCollection<int, CollectTask>
     */
    public function findForPreExecutionCheck(Collection $collectTaskIds): EloquentCollection
    {
        return CollectTask::query()
            ->with(['items', 'wasteGenerationPoint.documents'])
            ->whereIntegerInRaw('id', $collectTaskIds)
            ->get();
    }

    /**
     * Returns tasks at the same generation point and on the same day as a requested task,
     * ordered by scheduled time and ID.
     *
     * @param  list<int>  $collectTaskIds
     * @return EloquentCollection<int, CollectTask>
     */
    public function findDuplicateCandidates(array $collectTaskIds): EloquentCollection
    {
        return CollectTask::query()
            ->with('items')
            ->whereExists(function (Builder $query) use ($collectTaskIds): void {
                $query->selectRaw('1')
                    ->from('collect_tasks as requested')
                    ->whereIntegerInRaw('requested.id', $collectTaskIds)
                    ->whereColumn('requested.waste_generation_point_id', 'collect_tasks.waste_generation_point_id')
                    ->whereRaw('DATE(requested.scheduled_to) = DATE(collect_tasks.scheduled_to)');
            })
            ->orderBy('scheduled_to')
            ->orderBy('id')
            ->get();
    }
}
