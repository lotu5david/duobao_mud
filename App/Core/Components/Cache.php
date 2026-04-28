<?php

namespace App\Core\Components;

use App\Core\Configs\CacheConfig;
use Redis;

/**
 * Cache 缓存 单例
 */
class Cache
{
    /**
     * 缓存实例 / Redis 实例
     *
     * @var Redis|null
     */
    protected static ?Redis $instance = null;


    /**
     * 获取缓存实例 单例
     *
     * @return Redis
     */
    public static function getInstance(): Redis
    {
        if (static::$instance === null) {
            static::$instance = self::connect();
        }
        return static::$instance;
    }

    public static function reconnect(): void
    {
        static::$instance = self::connect();
    }

    private static function connect(): Redis
    {
        $redis = new Redis();
        $redis->connect(CacheConfig::HOST, CacheConfig::PORT);
        $redis->select(CacheConfig::DATABASE_NUM);
        $redis->setOption(Redis::OPT_SERIALIZER, Redis::SERIALIZER_PHP);
        return $redis;
    }
}
