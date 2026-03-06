<?php

namespace App\Services;

use Illuminate\Support\Facades\Redis;

class BoardStorage
{
    private const TILES_KEY = 'dev_incentives:board:tiles';
    private const NEXT_ID_KEY = 'dev_incentives:board:next_id';

    public function __construct(
        private string $connection = 'default'
    ) {}

    public function all(): array
    {
        $redis = Redis::connection($this->connection);
        $raw = $redis->get(self::TILES_KEY);
        if (!$raw) {
            return [];
        }
        $decoded = json_decode($raw, true);
        return is_array($decoded) ? $decoded : [];
    }

    public function add(array $tile): string
    {
        $redis = Redis::connection($this->connection);
        $id = (string) $redis->incr(self::NEXT_ID_KEY);
        if ((int) $id === 1) {
            $redis->set(self::NEXT_ID_KEY, 1);
        }
        $tile['id'] = $id;
        $tile['created_at'] = now()->toIso8601String();
        $tiles = $this->all();
        $tiles[] = $tile;
        $redis->set(self::TILES_KEY, json_encode($tiles));
        return $id;
    }

    public function addMany(array $newTiles): void
    {
        if (empty($newTiles)) {
            return;
        }
        $redis = Redis::connection($this->connection);
        $tiles = $this->all();
        $now = now()->toIso8601String();
        foreach ($newTiles as $t) {
            $id = (string) $redis->incr(self::NEXT_ID_KEY);
            $t['id'] = $id;
            $t['created_at'] = $now;
            $tiles[] = $t;
        }
        $redis->set(self::TILES_KEY, json_encode($tiles));
    }

    public function remove(string $id): bool
    {
        $tiles = $this->all();
        $before = count($tiles);
        $tiles = array_values(array_filter($tiles, fn ($t) => ($t['id'] ?? '') !== $id));
        if (count($tiles) === $before) {
            return false;
        }
        Redis::connection($this->connection)->set(self::TILES_KEY, json_encode($tiles));
        return true;
    }

    public function get(string $id): ?array
    {
        foreach ($this->all() as $tile) {
            if (($tile['id'] ?? '') === $id) {
                return $tile;
            }
        }
        return null;
    }
}
