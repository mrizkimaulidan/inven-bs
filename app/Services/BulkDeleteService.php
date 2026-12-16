<?php

namespace App\Services;

use App\AuditableModel;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class BulkDeleteService
{
    public function __construct(
        private readonly LogService $logService,
    ) {}

    /**
     * Delete the selected records and preserve per-model audit events when available.
     *
     * @param  class-string<Model>  $modelClass
     * @param  list<string>  $recordIds
     */
    public function delete(string $modelClass, array $recordIds): int
    {
        if (is_a($modelClass, User::class, true) && auth()->id() !== null) {
            $currentUserId = (string) auth()->id();
            $recordIds = array_values(array_filter(
                $recordIds,
                static fn (string $id): bool => $id !== $currentUserId,
            ));
        }

        if ($recordIds === []) {
            return 0;
        }

        return DB::transaction(function () use ($modelClass, $recordIds): int {
            if (is_a($modelClass, AuditLog::class, true)) {
                $deletedIds = $modelClass::query()
                    ->whereIn('id', $recordIds)
                    ->pluck('id')
                    ->all();

                if ($deletedIds === []) {
                    return 0;
                }

                $deletedCount = $modelClass::query()
                    ->whereIn('id', $deletedIds)
                    ->delete();

                if ($deletedCount > 0) {
                    $this->logService->log(
                        event: 'audit_log.bulk_deleted',
                        description: 'Audit Logs Bulk Deleted',
                        properties: [
                            'deleted_count' => $deletedCount,
                            'deleted_ids' => $deletedIds,
                        ],
                        logName: 'audit',
                    );
                }

                return $deletedCount;
            }

            if (is_a($modelClass, AuditableModel::class, true)) {
                $records = $modelClass::query()
                    ->whereIn('id', $recordIds)
                    ->get();
                $deletedCount = 0;

                foreach ($records as $record) {
                    if ($record->delete()) {
                        $deletedCount++;
                    }
                }

                return $deletedCount;
            }

            return $modelClass::query()
                ->whereIn('id', $recordIds)
                ->delete();
        });
    }
}
