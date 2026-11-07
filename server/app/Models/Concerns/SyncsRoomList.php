<?php

namespace App\Models\Concerns;

use App\Models\Room;

/**
 * Keeps a room pivot table in step with a legacy '-' separated list of room ids
 * (e.g. "12-13-14") that is still stored in a column and sent to the apps/Firebase.
 * The model must define $roomListColumn and a rooms() belongsToMany relation.
 */
trait SyncsRoomList
{
    public static function parseRoomIds($value): array
    {
        $ids = [];
        foreach (explode('-', (string) $value) as $part) {
          $part = trim($part);
          if (ctype_digit($part) && (int) $part > 0) {
            $ids[] = (int) $part;
          }
        }
        return array_values(array_unique($ids));
    }

    protected static function bootSyncsRoomList()
    {
        static::saved(function ($model) {
          $column = $model->roomListColumn;
          if (!$model->wasRecentlyCreated && !$model->wasChanged($column)) {
            return;
          }
          $ids = static::parseRoomIds($model->{$column});
          $existing = count($ids) > 0 ? Room::whereIn('id', $ids)->pluck('id')->all() : [];
          $model->rooms()->sync($existing);
        });
    }
}
