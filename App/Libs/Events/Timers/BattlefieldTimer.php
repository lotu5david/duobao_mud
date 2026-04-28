<?php

namespace App\Libs\Events\Timers;

use App\Libs\Events\Timers\Battlefield\PlayerDuelNPC;
use App\Libs\Events\Timers\Battlefield\PlayerDuelPlayer;
use App\Libs\Events\Timers\Battlefield\PlayerKillNPC;
use App\Libs\Events\Timers\Battlefield\PlayerKillPlayer;
use App\Libs\Helpers;

/**
 * 战场
 *
 */
class BattlefieldTimer
{
    public static function hook()
    {

        // echo "BattlefieldTimer\r\n";

        /**
         * 获取所有战场 key
         *
         */
        $battlefield_keys = [];
        $it = null;
        while (($result = cache()->scan($it, 'role_battlefield_*')) !== false) {
            foreach ($result as $key) {
                $battlefield_keys[] = $key;
            }
        }
        if (empty($battlefield_keys)) {
            return;
        }
        //Helpers::log_message(var_export($battlefield_keys,true));

        /**
         * 单进程循环处理战场
         *
         */
        foreach ($battlefield_keys as $battlefield_key) {

            /**
             * 获取玩家战场状态
             *
             */
            $battlefield = cache()->hMGet($battlefield_key, [
                'id', 'role_id',
                'b1_state', 'b1_object', 'b1_id', 'b1_kind', 'b1_form', 'b1_action',
                'b2_state', 'b2_object', 'b2_id', 'b2_kind', 'b2_form', 'b2_action',
                'b3_state', 'b3_object', 'b3_id', 'b3_kind', 'b3_form', 'b3_action',
                'b4_state', 'b4_object', 'b4_id', 'b4_kind', 'b4_form', 'b4_action',
                'b5_state', 'b5_object', 'b5_id', 'b5_kind', 'b5_form', 'b5_action',
                'b6_state', 'b6_object', 'b6_id', 'b6_kind', 'b6_form', 'b6_action',
                'b7_state', 'b7_object', 'b7_id', 'b7_kind', 'b7_form', 'b7_action',
                'b8_state', 'b8_object', 'b8_id', 'b8_kind', 'b8_form', 'b8_action',
                'b9_state', 'b9_object', 'b9_id', 'b9_kind', 'b9_form', 'b9_action',
                'b10_state', 'b10_object', 'b10_id', 'b10_kind', 'b10_form', 'b10_action',
            ]);
            //Helpers::log_message(var_export($battlefield,true));
            /**
             * 玩家 / NPC 杀戮 / 切磋 玩家 / NPC
             *
             */
            for ($i = 1; $i <= 10; $i++) {

                /**
                 * 判断战场是否存在
                 *
                 */
                if ($battlefield['b' . $i . '_state']) {

                    /**
                     * 判断对战目标
                     *
                     */
                    if ($battlefield['b' . $i . '_object'] === 1) {
                        if ($battlefield['b' . $i . '_kind'] === 1) {
                            PlayerKillPlayer::hook($battlefield, $i);
                        } else {
                            PlayerDuelPlayer::hook($battlefield, $i);
                        }
                    } else {
                        if ($battlefield['b' . $i . '_kind'] === 1) {
                            PlayerKillNPC::hook($battlefield, $i);
                        } else {
                            PlayerDuelNPC::hook($battlefield, $i);
                        }
                    }
                }
            }
        }
    }
}
