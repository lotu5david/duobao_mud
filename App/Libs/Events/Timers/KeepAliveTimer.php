<?php

namespace App\Libs\Events\Timers;

/**
 * 保持活跃
 *
 */
class KeepAliveTimer
{
    public static function hook()
    {
        try {
            $_st = db()->prepare("SELECT `id` FROM `settings` WHERE `id` = 1;");
            $_st->execute();
            $_st->closeCursor();
        } catch (\Exception $e) {
            try {
                \App\Core\Components\DB::reconnect();
                $_st = db()->prepare("SELECT `id` FROM `settings` WHERE `id` = 1;");
                $_st->execute();
                $_st->closeCursor();
            } catch (\Exception $retryException) {
                error_log('[KeepAlive DB Error] ' . $retryException->getMessage());
            }
        }
        try {
            cache()->ping();
        } catch (\Exception $e) {
            try {
                \App\Core\Components\Cache::reconnect();
            } catch (\Exception $retryException) {
                error_log('[KeepAlive Redis Error] ' . $retryException->getMessage());
            }
        }
    }
}
