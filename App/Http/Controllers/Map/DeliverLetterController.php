<?php

namespace App\Http\Controllers\Map;

use App\Libs\Helpers;
use Workerman\Connection\TcpConnection;
use Workerman\Protocols\Http\Request;

/**
 * 送信
 *
 */
class DeliverLetterController
{
    /**
     * 领取送信任务
     *
     * @param TcpConnection $connection
     * @param Request       $request
     *
     * @return bool|null
     */
    public function receive(TcpConnection $connection, Request $request)
    {
        /**
         * 检查修为
         *
         */
        $role_attrs = Helpers::getRoleAttrsByRoleId($request->roleId);
        if ($role_attrs->experience > 40000) {
            return $connection->send(\cache_response($request, \view('Base/message.twig', [
                'request' => $request,
                'message' => '您已是成名人物，怎敢劳您大驾。',
            ])));
        }

        /**
         * 检查身上有没有书信
         *
         */
        $sql = <<<SQL
SELECT `id` FROM `role_things` WHERE `role_id` = $request->roleId AND `is_letter` = 1;
SQL;

        $role_thing = Helpers::queryFetchObject($sql);

        if ($role_thing) {
            return $connection->send(\cache_response($request, \view('Base/message.twig', [
                'request' => $request,
                'message' => '这位小兄弟，你还有书信没送，快去送信吧！',
            ])));
        }

        /**
         * 设定 地方 和 人物
         *
         */
        $deliver_letter_target = Helpers::getDeliverLetterTarget();
        $sql = <<<SQL
INSERT INTO `role_things` (`role_id`, `is_letter`, `letter_npc_id`, `letter_map_id`) VALUES ($request->roleId, 1, {$deliver_letter_target['npc_id']}, {$deliver_letter_target['map_id']});
SQL;


        Helpers::execSql($sql);


        return $connection->send(\cache_response($request, \view('Map/DeliverLetter/receive.twig', [
            'request' => $request,
            'map'     => Helpers::getMapRowByMapId($deliver_letter_target['map_id']),
            'npc'     => Helpers::getNpcRowByNpcId($deliver_letter_target['npc_id']),
        ])));
    }
}
