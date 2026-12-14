<?php

use App\Domain\Document\Models\Document;
use App\Domain\Waste\Actions\CollectTask\PreExecutionCheckAction;
use App\Domain\Waste\Models\CollectTask;
use Database\Seeders\InterviewChallengeSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->seed(InterviewChallengeSeeder::class);
});

function runPreExecutionCheck(array $collectTaskIds): Collection
{
    return app(PreExecutionCheckAction::class)->execute(Collection::make($collectTaskIds));
}

test('it considers a collect task executable when it is in programming and has valid required documents', function (): void {
    $result = runPreExecutionCheck([1])->first();

    expect($result->collect_task_id)->toBe(1);
    expect($result->can_execute)->toBeTrue();
    expect($result->blockers)->toBe([]);
    expect($result->suggested_action)->toBe('execute');
});

test('it blocks collect tasks that are not in programming state', function (): void {
    $result = runPreExecutionCheck([4])->first();

    expect($result->collect_task_id)->toBe(4);
    expect($result->can_execute)->toBeFalse();
    expect($result->blockers)->toContain('invalid_state');
    expect($result->suggested_action)->toBe('fix_state');
});

test('it blocks collect tasks with missing required documents', function (): void {
    $result = runPreExecutionCheck([2])->first();

    expect($result->collect_task_id)->toBe(2);
    expect($result->can_execute)->toBeFalse();
    expect($result->blockers)->toContain('missing_required_documents');
    expect($result->suggested_action)->toBe('review_documents');
});

test('it blocks collect tasks with expired required documents', function (): void {
    $result = runPreExecutionCheck([3])->first();

    expect($result->collect_task_id)->toBe(3);
    expect($result->can_execute)->toBeFalse();
    expect($result->blockers)->toContain('expired_required_documents');
    expect($result->suggested_action)->toBe('review_documents');
});

test('it blocks collect tasks with invalid required documents', function (): void {
    $result = runPreExecutionCheck([9])->first();

    expect($result->collect_task_id)->toBe(9);
    expect($result->can_execute)->toBeFalse();
    expect($result->blockers)->toContain('invalid_required_documents');
    expect($result->suggested_action)->toBe('review_documents');
});

test('it returns multiple blockers when a collect task has more than one problem', function (): void {
    $result = runPreExecutionCheck([5])->first();

    expect($result->collect_task_id)->toBe(5);
    expect($result->can_execute)->toBeFalse();
    expect($result->blockers)->toContain('invalid_state');
    expect($result->blockers)->toContain('missing_required_documents');
    expect($result->suggested_action)->toBe('manual_review');
});

test('it selects the earliest scheduled duplicate and ignores item order and quantities', function (): void {
    $original = CollectTask::query()->findOrFail(7);
    $earliest = $original->replicate()->fill(['scheduled_to' => '2026-04-17 07:00:00']);
    $earliest->save();
    $earliest->items()->createMany([
        ['waste_id' => 2, 'expected_quantity' => 100],
        ['waste_id' => 1, 'expected_quantity' => 200],
    ]);

    $results = runPreExecutionCheck([7, 8, $earliest->id])->keyBy('collect_task_id');

    expect($results[7]->related_collect_task_id)->toBe($earliest->id)
        ->and($results[8]->related_collect_task_id)->toBe($earliest->id)
        ->and($results[$earliest->id]->related_collect_task_id)->toBe(7);
});

test('it requires the same day, generation point and full waste set', function (): void {
    $original = CollectTask::query()->findOrFail(7);
    CollectTask::query()->findOrFail(8)->delete();

    foreach ([
        [['scheduled_to' => '2026-04-16 23:59:00'], [1, 2]],
        [['waste_generation_point_id' => 1], [1, 2]],
        [[], [1]],
        [[], [1, 2, 3]],
    ] as [$attributes, $wasteIds]) {
        $otherTask = $original->replicate()->fill($attributes);
        $otherTask->save();

        foreach ($wasteIds as $wasteId) {
            $otherTask->items()->create(['waste_id' => $wasteId, 'expected_quantity' => 1]);
        }
    }

    $result = runPreExecutionCheck([7])->first();

    expect($result->can_execute)->toBeTrue()
        ->and($result->related_collect_task_id)->toBeNull();
});

test('it keeps the related task and all blockers when duplication and other problems coexist', function (): void {
    $task = CollectTask::query()->with('wasteGenerationPoint')->findOrFail(8);
    $task->update(['state' => CollectTask::STATE_CONFIRMATION]);
    $task->wasteGenerationPoint->documents()->where('document_type_id', 2)->delete();

    $result = runPreExecutionCheck([8])->first();

    expect($result->blockers)->toBe(['invalid_state', 'missing_required_documents', 'duplicate_collect_for_same_day'])
        ->and($result->suggested_action)->toBe('manual_review')
        ->and($result->related_collect_task_id)->toBe(7);
});

test('it suggests reviewing documents when multiple blockers are all documentary', function (): void {
    $point = CollectTask::query()->findOrFail(3)->wasteGenerationPoint;
    $point->documents()->where('document_type_id', 2)->update(['status' => Document::STATUS_INVALID]);

    $result = runPreExecutionCheck([3])->first();

    expect($result->blockers)->toBe(['expired_required_documents', 'invalid_required_documents'])
        ->and($result->suggested_action)->toBe('review_documents');
});

test('it accepts a valid renewal that expires today and ignores optional documents', function (): void {
    $point = CollectTask::query()->findOrFail(3)->wasteGenerationPoint;
    $point->documents()->create([
        'document_type_id' => 1,
        'status' => Document::STATUS_VALID,
        'expires_at' => today(),
    ]);
    $point->documents()->create([
        'document_type_id' => 3,
        'status' => Document::STATUS_INVALID,
        'expires_at' => today()->subDay(),
    ]);

    expect(runPreExecutionCheck([3])->first()->can_execute)->toBeTrue();
});

test('it accepts a valid required document without an expiration date', function (): void {
    $point = CollectTask::query()->findOrFail(3)->wasteGenerationPoint;
    $point->documents()->where('document_type_id', 1)->update(['expires_at' => null]);

    expect(runPreExecutionCheck([3])->first()->can_execute)->toBeTrue();
});

test('it can rerun the development seed without duplicating or overwriting records', function (): void {
    $task = CollectTask::query()->findOrFail(1);
    $task->update(['state' => CollectTask::STATE_EXECUTION]);
    $itemCount = $task->items()->count();
    $documentCount = $task->wasteGenerationPoint->documents()->count();

    $this->seed(InterviewChallengeSeeder::class);

    expect($task->refresh()->state)->toBe(CollectTask::STATE_EXECUTION)
        ->and($task->items()->count())->toBe($itemCount)
        ->and($task->wasteGenerationPoint->documents()->count())->toBe($documentCount);
});
