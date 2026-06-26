<?php

namespace app\model;

use think\facade\Db;

class Settings
{
    protected static string $table = 'settings';

    public static function get(string $key, string $default = ''): string
    {
        $row = Db::name(static::$table)->where('key', $key)->find();
        return $row ? ($row['value'] ?? $default) : $default;
    }

    public static function set(string $key, string $value): bool
    {
        $exists = Db::name(static::$table)->where('key', $key)->find();
        if ($exists) {
            return Db::name(static::$table)->where('key', $key)->update(['value' => $value]) !== false;
        }
        return Db::name(static::$table)->insert(['key' => $key, 'value' => $value]) > 0;
    }

    public static function getAll(): array
    {
        $rows = Db::name(static::$table)->select()->toArray();
        $result = [];
        foreach ($rows as $row) {
            $result[$row['key']] = $row['value'];
        }
        return $result;
    }
}
