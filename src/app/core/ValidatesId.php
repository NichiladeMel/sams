<?php
declare(strict_types=1);

trait ValidatesId
{
    protected function positiveId(mixed $value): ?int
    {
        $id = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        return $id === false ? null : $id;
    }

    /** Parses each of $keys out of $params as a positive int; null if any is invalid. */
    protected function ids(array $params, array $keys): ?array
    {
        $ids = array_map(fn (string $key) => $this->positiveId($params[$key] ?? null), $keys);
        return in_array(null, $ids, true) ? null : $ids;
    }

    /** Like ids(), but sends the 422 (or $status) response itself when invalid. */
    protected function requireIds(array $params, array $keys, string $message, int $status = 422): ?array
    {
        $ids = $this->ids($params, $keys);
        if ($ids === null) {
            Response::json($status, false, null, $message);
        }
        return $ids;
    }
}
