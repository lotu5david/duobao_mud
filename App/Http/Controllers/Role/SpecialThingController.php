<?php

namespace App\Http\Controllers\Role;

use App\Libs\Attrs\FlushRoleAttrs;
use App\Libs\Helpers;
use Workerman\Connection\TcpConnection;
use Workerman\Protocols\Http\Request;

/**
 * 特殊物品
 *
 */
class SpecialThingController
{
    /**
     * 首页
     *
     * @param TcpConnection $connection
     * @param Request       $request
     *
     * @return bool|null
     */
    public function index(TcpConnection $connection, Request $request)
    {
        $sql = <<<SQL
SELECT * FROM `role_djs` WHERE `role_id` = $request->roleId;
SQL;

        $djs = Helpers::queryFetchAll($sql);

        if (is_array($djs)) {
            foreach ($djs as $dj) {
                $dj->row = ShopController::$djs[$dj->dj_id];
                $dj->viewUrl = 'Role/SpecialThing/view/' . $dj->id;
                if ($dj->dj_id == 7 and $dj->map_id != 0) {
                    /**
                     * 传送石
                     *
                     */
                    $map = Helpers::getMapRowByMapId($dj->map_id);
                    $dj->row['name'] = $dj->row['name'] . '【' . Helpers::getRegion($map->region_id) . '-' . $map->name . '】' . '传送';
                    $dj->viewUrl = 'Role/SpecialThing/chuansongshi/' . $dj->id;
                }
            }
        }
        return $connection->send(\cache_response($request, \view('Role/SpecialThing/index.twig', [
            'request' => $request,
            'djs'     => $djs,
        ])));
    }


    /**
     * 查看道具
     *
     * @param TcpConnection $connection
     * @param Request       $request
     * @param int           $role_dj_id
     *
     * @return bool|null
     */
    public function view(TcpConnection $connection, Request $request, int $role_dj_id)
    {
        $sql = <<<SQL
SELECT * FROM `role_djs` WHERE `id` = $role_dj_id;
SQL;

        $dj = Helpers::queryFetchObject($sql);

        if (empty($dj)) {
            return $connection->send(\cache_response($request, \view('Base/message.twig', [
                'request' => $request,
                'message' => Helpers::randomSentence(),
            ])));
        }
        $dj->row = ShopController::$djs[$dj->dj_id];
        if (in_array($dj->dj_id, [1, 2, 3, 4, 5, 6, 7, 17, 18, 19, 20, 21, 22, 23,])) {
            $dj->useUrl = 'Role/SpecialThing/use/' . $role_dj_id;
        }
        return $connection->send(\cache_response($request, \view('Role/SpecialThing/view.twig', [
            'request' => $request,
            'dj'      => $dj,
        ])));
    }


    /**
     * 补金石
     *
     * @param TcpConnection $connection
     * @param Request       $request
     * @param int           $role_dj_id
     * @param int           $role_thing_id
     *
     * @return bool|null
     */
    public function bujinshi(TcpConnection $connection, Request $request, int $role_dj_id, int $role_thing_id)
    {
        $sql = <<<SQL
SELECT * FROM `role_djs` WHERE `id` = $role_dj_id;
SQL;

        $dj = Helpers::queryFetchObject($sql);

        if (empty($dj)) {
            return $connection->send(\cache_response($request, \view('Base/message.twig', [
                'request' => $request,
                'message' => Helpers::randomSentence(),
            ])));
        }

        $dj->row = ShopController::$djs[$dj->dj_id];
        $sql = <<<SQL
SELECT * FROM `role_things` WHERE `id` = $role_thing_id;
SQL;

        $role_thing = Helpers::queryFetchObject($sql);
        if (empty($role_thing)) {
            return $connection->send(\cache_response($request, \view('Base/message.twig', [
                'request' => $request,
                'message' => Helpers::randomSentence(),
            ])));
        }
        $role_thing->row = Helpers::getThingRowByThingId($role_thing->thing_id);
        $role_thing->statusString = str_repeat('*', $role_thing->status);
        $role_thing->fixUrl = 'Role/SpecialThing/bujinshiPost/' . $role_dj_id . '/' . $role_thing_id;
        return $connection->send(\cache_response($request, \view('Role/SpecialThing/bujinshiPost.twig', [
            'request'    => $request,
            'dj'         => $dj,
            'role_thing' => $role_thing,
        ])));
    }


    /**
     * 补金石
     *
     * @param TcpConnection $connection
     * @param Request       $request
     * @param int           $role_dj_id
     * @param int           $role_thing_id
     *
     * @return bool|null
     */
    public function bujinshiPost(TcpConnection $connection, Request $request, int $role_dj_id, int $role_thing_id)
    {
        $sql = <<<SQL
SELECT * FROM `role_djs` WHERE `id` = $role_dj_id;
SQL;

        $dj = Helpers::queryFetchObject($sql);

        if (empty($dj)) {
            return $connection->send(\cache_response($request, \view('Base/message.twig', [
                'request' => $request,
                'message' => Helpers::randomSentence(),
            ])));
        }

        $dj->row = ShopController::$djs[$dj->dj_id];
        $sql = <<<SQL
SELECT * FROM `role_things` WHERE `id` = $role_thing_id;
SQL;

        $role_thing = Helpers::queryFetchObject($sql);
        if (empty($role_thing)) {
            return $connection->send(\cache_response($request, \view('Base/message.twig', [
                'request' => $request,
                'message' => Helpers::randomSentence(),
            ])));
        }
        $role_thing->row = Helpers::getThingRowByThingId($role_thing->thing_id);
        if ($dj->number <= 1) {
            $sql = <<<SQL
DELETE FROM `role_djs` WHERE `id` = $role_dj_id;
SQL;

        } else {
            $sql = <<<SQL
UPDATE `role_djs` SET `number` = `number` - 1 WHERE `id` = $role_dj_id;
SQL;

        }
        $log = '【使用道具】玩家【' . $request->roleRow->name . '】于【' . date('Y-m-d H:i:s') . '】使用道具【' .
            $dj->row['name'] . '】，修理装备：' . $role_thing->row->name . '（ID:' . $role_thing->id . '）。';
        $sql .= <<<SQL
UPDATE `role_things` SET `durability` = {$role_thing->row->max_durability}, `status` = 4 WHERE `id` = $role_thing_id;
INSERT INTO `role_shop_logs` (`log`) VALUES ('$log');
SQL;

        Helpers::execSql($sql);
        $role_attrs = Helpers::getRoleAttrsByRoleId($request->roleId);
        if (in_array($role_thing_id, [
            $role_attrs->weaponRoleThingId, $role_attrs->armorRoleThingId,
            $role_attrs->clothesRoleThingId, $role_attrs->shoesRoleThingId,
        ])) {
            FlushRoleAttrs::fromRoleEquipmentByRoleId($request->roleId);
        }
        return $connection->send(\cache_response($request, \view('Role/SpecialThing/message.twig', [
            'request' => $request,
            'message' => '你拿起一块补金石叮叮当当一阵敲打，' . $role_thing->row->name . '变得崭新如初。',
        ])));
    }


    /**
     * 补金石（精华）
     *
     * @param TcpConnection $connection
     * @param Request       $request
     * @param int           $role_dj_id
     * @param int           $role_thing_id
     *
     * @return bool|null
     */
    public function bujinshiJinghua(TcpConnection $connection, Request $request, int $role_dj_id, int $role_thing_id)
    {
        $sql = <<<SQL
SELECT * FROM `role_djs` WHERE `id` = $role_dj_id;
SQL;

        $dj = Helpers::queryFetchObject($sql);

        if (empty($dj)) {
            return $connection->send(\cache_response($request, \view('Base/message.twig', [
                'request' => $request,
                'message' => Helpers::randomSentence(),
            ])));
        }

        $dj->row = ShopController::$djs[$dj->dj_id];
        $sql = <<<SQL
SELECT * FROM `role_things` WHERE `id` = $role_thing_id;
SQL;

        $role_thing = Helpers::queryFetchObject($sql);
        if (empty($role_thing)) {
            return $connection->send(\cache_response($request, \view('Base/message.twig', [
                'request' => $request,
                'message' => Helpers::randomSentence(),
            ])));
        }
        $role_thing->row = Helpers::getThingRowByThingId($role_thing->thing_id);
        $role_thing->statusString = str_repeat('*', $role_thing->status);
        $role_thing->fixUrl = 'Role/SpecialThing/bujinshiJinghuaPost/' . $role_dj_id . '/' . $role_thing_id;
        return $connection->send(\cache_response($request, \view('Role/SpecialThing/bujinshiJinghuaPost.twig', [
            'request'    => $request,
            'dj'         => $dj,
            'role_thing' => $role_thing,
        ])));
    }


    /**
     * 补金石（精华）
     *
     * @param TcpConnection $connection
     * @param Request       $request
     * @param int           $role_dj_id
     * @param int           $role_thing_id
     *
     * @return bool|null
     */
    public function bujinshiJinghuaPost(TcpConnection $connection, Request $request, int $role_dj_id, int $role_thing_id)
    {
        $sql = <<<SQL
SELECT * FROM `role_djs` WHERE `id` = $role_dj_id;
SQL;

        $dj = Helpers::queryFetchObject($sql);

        if (empty($dj)) {
            return $connection->send(\cache_response($request, \view('Base/message.twig', [
                'request' => $request,
                'message' => Helpers::randomSentence(),
            ])));
        }

        $dj->row = ShopController::$djs[$dj->dj_id];
        $sql = <<<SQL
SELECT * FROM `role_things` WHERE `id` = $role_thing_id;
SQL;

        $role_thing = Helpers::queryFetchObject($sql);
        if (empty($role_thing)) {
            return $connection->send(\cache_response($request, \view('Base/message.twig', [
                'request' => $request,
                'message' => Helpers::randomSentence(),
            ])));
        }
        $role_thing->row = Helpers::getThingRowByThingId($role_thing->thing_id);
        if ($dj->times <= 1) {
            $sql = <<<SQL
DELETE FROM `role_djs` WHERE `id` = $role_dj_id;
SQL;

        } else {
            $sql = <<<SQL
UPDATE `role_djs` SET `times` = `times` - 1 WHERE `id` = $role_dj_id;
SQL;

        }
        $log = '【使用道具】玩家【' . $request->roleRow->name . '】于【' . date('Y-m-d H:i:s') . '】使用道具【' .
            $dj->row['name'] . '】，修理装备：' . $role_thing->row->name . '（ID:' . $role_thing->id . '）。';
        $sql .= <<<SQL
UPDATE `role_things` SET `durability` = {$role_thing->row->max_durability}, `status` = 4 WHERE `id` = $role_thing_id;
INSERT INTO `role_shop_logs` (`log`) VALUES ('$log');
SQL;

        Helpers::execSql($sql);
        $role_attrs = Helpers::getRoleAttrsByRoleId($request->roleId);
        if (in_array($role_thing_id, [
            $role_attrs->weaponRoleThingId, $role_attrs->armorRoleThingId,
            $role_attrs->clothesRoleThingId, $role_attrs->shoesRoleThingId,
        ])) {
            FlushRoleAttrs::fromRoleEquipmentByRoleId($request->roleId);
        }
        return $connection->send(\cache_response($request, \view('Role/SpecialThing/message.twig', [
            'request' => $request,
            'message' => '你拿起一块补金石（精华）叮叮当当一阵敲打，' . $role_thing->row->name . '变得崭新如初。',
        ])));
    }


    /**
     * 传送石
     *
     * @param TcpConnection $connection
     * @param Request       $request
     * @param int           $role_dj_id
     *
     * @return bool|null
     */
    public function chuansongshi(TcpConnection $connection, Request $request, int $role_dj_id)
    {
        $sql = <<<SQL
SELECT * FROM `role_djs` WHERE `id` = $role_dj_id;
SQL;

        $dj = Helpers::queryFetchObject($sql);

        if (empty($dj)) {
            return $connection->send(\cache_response($request, \view('Base/message.twig', [
                'request' => $request,
                'message' => Helpers::randomSentence(),
            ])));
        }

        $dj->row = ShopController::$djs[$dj->dj_id];
        $map = Helpers::getMapRowByMapId($dj->map_id);
        return $connection->send(\cache_response($request, \view('Role/SpecialThing/chuansongshi.twig', [
            'request' => $request,
            'dj'      => $dj,
            'map'     => $map,
            'region'  => Helpers::getRegion($map->region_id),
            'cs_url'  => 'Role/SpecialThing/chuansongshiPost/' . $role_dj_id,
        ])));
    }


    /**
     * 传送石
     *
     * @param TcpConnection $connection
     * @param Request       $request
     * @param int           $role_dj_id
     *
     * @return bool|null
     */
    public function chuansongshiPost(TcpConnection $connection, Request $request, int $role_dj_id)
    {
        $sql = <<<SQL
SELECT * FROM `role_djs` WHERE `id` = $role_dj_id;
SQL;

        $dj = Helpers::queryFetchObject($sql);

        if (empty($dj)) {
            return $connection->send(\cache_response($request, \view('Base/message.twig', [
                'request' => $request,
                'message' => Helpers::randomSentence(),
            ])));
        }

        $dj->row = ShopController::$djs[$dj->dj_id];
        if ($dj->times <= 1) {
            $sql = <<<SQL
DELETE FROM `role_djs` WHERE `id` = $role_dj_id;
SQL;

        } else {
            $sql = <<<SQL
UPDATE `role_djs` SET `times` = `times` - 1 WHERE `id` = $role_dj_id;
SQL;

        }
        $log = '【使用道具】玩家【' . $request->roleRow->name . '】于【' . date('Y-m-d H:i:s') . '】使用道具【' .
            $dj->row['name'] . '】，剩余' . $dj->times . '次。';
        $sql .= <<<SQL
INSERT INTO `role_shop_logs` (`log`) VALUES ('$log');
SQL;
        Helpers::execSql($sql);
        cache()->rPush('role_messages_' . $request->roleId, '传送石上符文亮起，一阵眩晕，你到达目的地了。');
        return (new \App\Http\Controllers\Map\IndexController())->delivery($connection, $request, $dj->map_id);
    }


    /**
     * 使用道具
     *
     * @param TcpConnection $connection
     * @param Request       $request
     * @param int           $role_dj_id
     *
     * @return bool|null
     */
    public function use(TcpConnection $connection, Request $request, int $role_dj_id)
    {
        $sql = <<<SQL
SELECT * FROM `role_djs` WHERE `id` = $role_dj_id;
SQL;

        $dj = Helpers::queryFetchObject($sql);

        if (empty($dj)) {
            return $connection->send(\cache_response($request, \view('Base/message.twig', [
                'request' => $request,
                'message' => Helpers::randomSentence(),
            ])));
        }
        $dj->row = ShopController::$djs[$dj->dj_id];


        //
        //
        //
        //
        //
        //
        //
        //
        //
        //


        /**
         * 双倍潜能丹
         *
         */
        if ($dj->dj_id == 1) {
            $sql = <<<SQL
SELECT `double_qianneng` FROM `roles` WHERE `id` = $request->roleId;
SQL;

            $double_qianneng = Helpers::queryFetchObject($sql);
            if ($double_qianneng->double_qianneng > time()) {
                $double_qianneng = $double_qianneng->double_qianneng + 3600 * 2;
            } else {
                $double_qianneng = time() + 3600 * 2;
            }
            $request->roleRow->double_qianneng = $double_qianneng;
            Helpers::setRoleRowByRoleId($request->roleId, $request->roleRow);
            $log = '【使用道具】玩家【' . $request->roleRow->name . '】于【' . date('Y-m-d H:i:s') . '】使用道具【' .
                $dj->row['name'] . '】，双倍潜能时间延期至：' . date('Y-m-d H:i:s', $double_qianneng) . '。';
            $sql = <<<SQL
UPDATE `roles` SET `double_qianneng` = $double_qianneng WHERE `id` = $request->roleId;
INSERT INTO `role_shop_logs` (`log`) VALUES ('$log');
SQL;

            if ($dj->number < 2) {
                $sql .= <<<SQL
DELETE FROM `role_djs` WHERE `id` = $role_dj_id;
SQL;

            } else {
                $number = $dj->number - 1;
                $sql .= <<<SQL
UPDATE `role_djs` SET `number` = $number WHERE `id` = $role_dj_id;
SQL;

            }

            Helpers::execSql($sql);

            return $connection->send(\cache_response($request, \view('Role/SpecialThing/message.twig', [
                'request' => $request,
                'message' => '你拿起一颗双倍潜能丹吃了下去，2个小时内战斗可以获得双倍潜能。',
            ])));
        }


        //
        //
        //
        //
        //
        //
        //
        //
        //
        //


        /**
         * 双倍修行丹
         *
         */
        if ($dj->dj_id == 2) {
            $sql = <<<SQL
SELECT `double_experience` FROM `roles` WHERE `id` = $request->roleId;
SQL;

            $double_experience = Helpers::queryFetchObject($sql);
            if ($double_experience->double_experience > time()) {
                $double_experience = $double_experience->double_experience + 3600 * 2;
            } else {
                $double_experience = time() + 3600 * 2;
            }
            $request->roleRow->double_experience = $double_experience;
            Helpers::setRoleRowByRoleId($request->roleId, $request->roleRow);
            $log = '【使用道具】玩家【' . $request->roleRow->name . '】于【' . date('Y-m-d H:i:s') . '】使用道具【' .
                $dj->row['name'] . '】，双倍修为时间延期至：' . date('Y-m-d H:i:s', $double_experience) . '。';
            $sql = <<<SQL
UPDATE `roles` SET `double_experience` = $double_experience WHERE `id` = $request->roleId;
INSERT INTO `role_shop_logs` (`log`) VALUES ('$log');
SQL;

            if ($dj->number < 2) {
                $sql .= <<<SQL
DELETE FROM `role_djs` WHERE `id` = $role_dj_id;
SQL;

            } else {
                $number = $dj->number - 1;
                $sql .= <<<SQL
UPDATE `role_djs` SET `number` = $number WHERE `id` = $role_dj_id;
SQL;

            }

            Helpers::execSql($sql);

            return $connection->send(\cache_response($request, \view('Role/SpecialThing/message.twig', [
                'request' => $request,
                'message' => '你拿起一颗双倍修行丹吃了下去，2个小时内战斗可以获得双倍修行。',
            ])));
        }


        //
        //
        //
        //
        //
        //
        //
        //
        //
        //


        /**
         * 双倍潜能丹（精华）
         *
         */
        if ($dj->dj_id == 3) {
            $sql = <<<SQL
SELECT `double_qianneng` FROM `roles` WHERE `id` = $request->roleId;
SQL;

            $double_qianneng = Helpers::queryFetchObject($sql);
            if ($double_qianneng->double_qianneng > time()) {
                $double_qianneng = $double_qianneng->double_qianneng + 3600 * 12;
            } else {
                $double_qianneng = time() + 3600 * 12;
            }
            $request->roleRow->double_qianneng = $double_qianneng;
            Helpers::setRoleRowByRoleId($request->roleId, $request->roleRow);
            $log = '【使用道具】玩家【' . $request->roleRow->name . '】于【' . date('Y-m-d H:i:s') . '】使用道具【' .
                $dj->row['name'] . '】，双倍潜能时间延期至：' . date('Y-m-d H:i:s', $double_qianneng) . '。';
            $sql = <<<SQL
UPDATE `roles` SET `double_qianneng` = $double_qianneng WHERE `id` = $request->roleId;
INSERT INTO `role_shop_logs` (`log`) VALUES ('$log');
SQL;

            if ($dj->number < 2) {
                $sql .= <<<SQL
DELETE FROM `role_djs` WHERE `id` = $role_dj_id;
SQL;

            } else {
                $number = $dj->number - 1;
                $sql .= <<<SQL
UPDATE `role_djs` SET `number` = $number WHERE `id` = $role_dj_id;
SQL;

            }

            Helpers::execSql($sql);

            return $connection->send(\cache_response($request, \view('Role/SpecialThing/message.twig', [
                'request' => $request,
                'message' => '你拿起一颗双倍潜能丹（精华）吃了下去，12个小时内战斗可以获得双倍潜能。',
            ])));
        }


        //
        //
        //
        //
        //
        //
        //
        //
        //
        //


        /**
         * 双倍修行丹（精华）
         *
         */
        if ($dj->dj_id == 4) {
            $sql = <<<SQL
SELECT `double_experience` FROM `roles` WHERE `id` = $request->roleId;
SQL;

            $double_experience = Helpers::queryFetchObject($sql);
            if ($double_experience->double_experience > time()) {
                $double_experience = $double_experience->double_experience + 3600 * 12;
            } else {
                $double_experience = time() + 3600 * 12;
            }
            $request->roleRow->double_experience = $double_experience;
            Helpers::setRoleRowByRoleId($request->roleId, $request->roleRow);
            $log = '【使用道具】玩家【' . $request->roleRow->name . '】于【' . date('Y-m-d H:i:s') . '】使用道具【' .
                $dj->row['name'] . '】，双倍修为时间延期至：' . date('Y-m-d H:i:s', $double_experience) . '。';
            $sql = <<<SQL
UPDATE `roles` SET `double_experience` = $double_experience WHERE `id` = $request->roleId;
INSERT INTO `role_shop_logs` (`log`) VALUES ('$log');
SQL;

            if ($dj->number < 2) {
                $sql .= <<<SQL
DELETE FROM `role_djs` WHERE `id` = $role_dj_id;
SQL;

            } else {
                $number = $dj->number - 1;
                $sql .= <<<SQL
UPDATE `role_djs` SET `number` = $number WHERE `id` = $role_dj_id;
SQL;

            }

            Helpers::execSql($sql);

            return $connection->send(\cache_response($request, \view('Role/SpecialThing/message.twig', [
                'request' => $request,
                'message' => '你拿起一颗双倍修行丹（精华）吃了下去，12个小时内战斗可以获得双倍修行。',
            ])));
        }

        //
        //
        //
        //
        //
        //
        //
        //
        //
        //

        /**
         * 补金石
         *
         */
        if ($dj->dj_id == 5) {
            /**
             * 获取装备
             *
             */
            $sql = <<<SQL
SELECT * FROM `role_things` WHERE `role_id` = $request->roleId;
SQL;

            $role_things = Helpers::queryFetchAll($sql);
            if (!is_array($role_things)) {
                return $connection->send(\cache_response($request, \view('Role/SpecialThing/message.twig', [
                    'request' => $request,
                    'message' => '你身上没有装备。',
                ])));
            }
            foreach ($role_things as $key => $role_thing) {
                $role_thing->row = Helpers::getThingRowByThingId($role_thing->thing_id);
                if ($role_thing->row->kind !== '装备') {
                    unset($role_things[$key]);
                }
                $role_thing->viewUrl = 'Role/SpecialThing/bujinshi/' . $role_dj_id . '/' . $role_thing->id;
            }
            if (empty($role_things)) {
                return $connection->send(\cache_response($request, \view('Role/SpecialThing/message.twig', [
                    'request' => $request,
                    'message' => '你身上没有装备。',
                ])));
            }
            return $connection->send(\cache_response($request, \view('Role/SpecialThing/bujinshi.twig', [
                'request'     => $request,
                'role_things' => $role_things,
            ])));
        }

        //
        //
        //
        //
        //
        //
        //
        //
        //
        //


        /**
         * 补金石（精华）
         *
         */
        if ($dj->dj_id == 6) {
            /**
             * 获取装备
             *
             */
            $sql = <<<SQL
SELECT * FROM `role_things` WHERE `role_id` = $request->roleId;
SQL;

            $role_things = Helpers::queryFetchAll($sql);
            if (!is_array($role_things)) {
                return $connection->send(\cache_response($request, \view('Role/SpecialThing/message.twig', [
                    'request' => $request,
                    'message' => '你身上没有装备。',
                ])));
            }
            foreach ($role_things as $key => $role_thing) {
                $role_thing->row = Helpers::getThingRowByThingId($role_thing->thing_id);
                if ($role_thing->row->kind !== '装备') {
                    unset($role_things[$key]);
                }
                $role_thing->viewUrl = 'Role/SpecialThing/bujinshiJinghua/' . $role_dj_id . '/' . $role_thing->id;
            }
            if (empty($role_things)) {
                return $connection->send(\cache_response($request, \view('Role/SpecialThing/message.twig', [
                    'request' => $request,
                    'message' => '你身上没有装备。',
                ])));
            }
            return $connection->send(\cache_response($request, \view('Role/SpecialThing/bujinshiJinghua.twig', [
                'request'     => $request,
                'role_things' => $role_things,
            ])));
        }

        //
        //
        //
        //
        //
        //
        //
        //
        //
        //


        /**
         * 传送石
         *
         */
        if ($dj->dj_id == 7) {
            /**
             * 标记地图
             *
             */
            $sql = <<<SQL
UPDATE `role_djs` SET `map_id` = {$request->roleRow->map_id} WHERE `id` = $role_dj_id;
SQL;

            Helpers::execSql($sql);
            $map = Helpers::getMapRowByMapId($request->roleRow->map_id);
            return $connection->send(\cache_response($request, \view('Role/SpecialThing/message.twig', [
                'request' => $request,
                'message' => '你已成功标记当前地图，地点【' . Helpers::getRegion($map->region_id) . '】-【' . $map->name . '】。',
            ])));
        }

        //
        //
        //
        //
        //
        //
        //
        //
        //
        //


        /**
         * 免死金牌
         *
         */
        if ($dj->dj_id == 17) {
            $sql = <<<SQL
SELECT `no_kill`, `no_kill_times` FROM `roles` WHERE `id` = $request->roleId;
SQL;

            $no_kill = Helpers::queryFetchObject($sql);
            if ($no_kill->no_kill > time()) {
                return $connection->send(\cache_response($request, \view('Role/SpecialThing/message.twig', [
                    'request' => $request,
                    'message' => '你的免死金牌效果还在，请勿重复使用。',
                ])));
            }
            if ($no_kill->no_kill - 3600 * 2 < strtotime(date('Y-m-d', time()))) {
                $no_kill_times = 0;
            } else {
                $no_kill_times = $no_kill->no_kill_times;
            }
            if ($no_kill_times >= 3) {
                return $connection->send(\cache_response($request, \view('Role/SpecialThing/message.twig', [
                    'request' => $request,
                    'message' => '你今日已累计使用免死金牌3次，不能再使用了。',
                ])));
            }
            $no_kill = time() + 3600 * 2;
            $no_kill_times += 1;

            $request->roleRow->no_kill = $no_kill;
            $request->roleRow->no_kill_times = $no_kill_times;
            Helpers::setRoleRowByRoleId($request->roleId, $request->roleRow);
            $log = '【使用道具】玩家【' . $request->roleRow->name . '】于【' . date('Y-m-d H:i:s') . '】使用道具【' .
                $dj->row['name'] . '】，免死金牌时间延期至：' . date('Y-m-d H:i:s', $no_kill) . '。';
            $sql = <<<SQL
UPDATE `roles` SET `no_kill` = $no_kill, `no_kill_times` = $no_kill_times WHERE `id` = $request->roleId;
INSERT INTO `role_shop_logs` (`log`) VALUES ('$log');
SQL;

            if ($dj->number < 2) {
                $sql .= <<<SQL
DELETE FROM `role_djs` WHERE `id` = $role_dj_id;
SQL;

            } else {
                $number = $dj->number - 1;
                $sql .= <<<SQL
UPDATE `role_djs` SET `number` = $number WHERE `id` = $role_dj_id;
SQL;

            }

            Helpers::execSql($sql);
            return $connection->send(\cache_response($request, \view('Role/SpecialThing/message.twig', [
                'request' => $request,
                'message' => '你使用了免死金牌，2个小时内可以免遭杀戮。',
            ])));
        }

        //
        //
        //
        //
        //
        //
        //
        //
        //
        //


        /**
         * 双倍心法丹
         *
         */
        if ($dj->dj_id == 18) {
            $sql = <<<SQL
SELECT `double_xinfa` FROM `roles` WHERE `id` = $request->roleId;
SQL;

            $double_xinfa = Helpers::queryFetchObject($sql);
            if ($double_xinfa->double_xinfa > time()) {
                $double_xinfa = $double_xinfa->double_xinfa + 3600 * 2;
            } else {
                $double_xinfa = time() + 3600 * 2;
            }
            $role_attrs = Helpers::getRoleAttrsByRoleId($request->roleId);
            $request->roleRow->double_xinfa = $double_xinfa;
            $role_attrs->double_xinfa = $double_xinfa;
            Helpers::setRoleRowByRoleId($request->roleId, $request->roleRow);
            Helpers::setRoleAttrsByRoleId($request->roleId, $role_attrs);
            $log = '【使用道具】玩家【' . $request->roleRow->name . '】于【' . date('Y-m-d H:i:s') . '】使用道具【' .
                $dj->row['name'] . '】，双倍心法时间延期至：' . date('Y-m-d H:i:s', $double_xinfa) . '。';
            $sql = <<<SQL
UPDATE `roles` SET `double_xinfa` = $double_xinfa WHERE `id` = $request->roleId;
INSERT INTO `role_shop_logs` (`log`) VALUES ('$log');
SQL;

            if ($dj->number < 2) {
                $sql .= <<<SQL
DELETE FROM `role_djs` WHERE `id` = $role_dj_id;
SQL;

            } else {
                $number = $dj->number - 1;
                $sql .= <<<SQL
UPDATE `role_djs` SET `number` = $number WHERE `id` = $role_dj_id;
SQL;

            }

            Helpers::execSql($sql);
            return $connection->send(\cache_response($request, \view('Role/SpecialThing/message.twig', [
                'request' => $request,
                'message' => '你拿起一颗双倍心法丹吃了下去，2个小时内战斗可以获得双倍心法经验。',
            ])));
        }

        //
        //
        //
        //
        //
        //
        //
        //
        //
        //


        /**
         * 双倍心法丹（精华）
         *
         */
        if ($dj->dj_id == 19) {
            $sql = <<<SQL
SELECT `double_xinfa` FROM `roles` WHERE `id` = $request->roleId;
SQL;

            $double_xinfa = Helpers::queryFetchObject($sql);
            if ($double_xinfa->double_xinfa > time()) {
                $double_xinfa = $double_xinfa->double_xinfa + 3600 * 12;
            } else {
                $double_xinfa = time() + 3600 * 12;
            }
            $role_attrs = Helpers::getRoleAttrsByRoleId($request->roleId);
            $request->roleRow->double_xinfa = $double_xinfa;
            $role_attrs->double_xinfa = $double_xinfa;
            Helpers::setRoleRowByRoleId($request->roleId, $request->roleRow);
            Helpers::setRoleAttrsByRoleId($request->roleId, $role_attrs);
            $log = '【使用道具】玩家【' . $request->roleRow->name . '】于【' . date('Y-m-d H:i:s') . '】使用道具【' .
                $dj->row['name'] . '】，双倍心法时间延期至：' . date('Y-m-d H:i:s', $double_xinfa) . '。';
            $sql = <<<SQL
UPDATE `roles` SET `double_xinfa` = $double_xinfa WHERE `id` = $request->roleId;
INSERT INTO `role_shop_logs` (`log`) VALUES ('$log');
SQL;

            if ($dj->number < 2) {
                $sql .= <<<SQL
DELETE FROM `role_djs` WHERE `id` = $role_dj_id;
SQL;

            } else {
                $number = $dj->number - 1;
                $sql .= <<<SQL
UPDATE `role_djs` SET `number` = $number WHERE `id` = $role_dj_id;
SQL;

            }

            Helpers::execSql($sql);
            return $connection->send(\cache_response($request, \view('Role/SpecialThing/message.twig', [
                'request' => $request,
                'message' => '你拿起一颗双倍心法丹（精华）吃了下去，12个小时内战斗可以获得双倍心法经验。',
            ])));
        }

        //
        //
        //
        //
        //
        //
        //
        //
        //
        //


        /**
         * 三倍心法丹
         *
         */
        if ($dj->dj_id == 20) {
            $sql = <<<SQL
SELECT `triple_xinfa` FROM `roles` WHERE `id` = $request->roleId;
SQL;

            $triple_xinfa = Helpers::queryFetchObject($sql);
            if ($triple_xinfa->triple_xinfa > time()) {
                $triple_xinfa = $triple_xinfa->triple_xinfa + 3600 * 2;
            } else {
                $triple_xinfa = time() + 3600 * 2;
            }
            $role_attrs = Helpers::getRoleAttrsByRoleId($request->roleId);
            $request->roleRow->triple_xinfa = $triple_xinfa;
            $role_attrs->triple_xinfa = $triple_xinfa;
            Helpers::setRoleRowByRoleId($request->roleId, $request->roleRow);
            Helpers::setRoleAttrsByRoleId($request->roleId, $role_attrs);
            $log = '【使用道具】玩家【' . $request->roleRow->name . '】于【' . date('Y-m-d H:i:s') . '】使用道具【' .
                $dj->row['name'] . '】，三倍心法时间延期至：' . date('Y-m-d H:i:s', $triple_xinfa) . '。';
            $sql = <<<SQL
UPDATE `roles` SET `triple_xinfa` = $triple_xinfa WHERE `id` = $request->roleId;
INSERT INTO `role_shop_logs` (`log`) VALUES ('$log');
SQL;

            if ($dj->number < 2) {
                $sql .= <<<SQL
DELETE FROM `role_djs` WHERE `id` = $role_dj_id;
SQL;

            } else {
                $number = $dj->number - 1;
                $sql .= <<<SQL
UPDATE `role_djs` SET `number` = $number WHERE `id` = $role_dj_id;
SQL;

            }

            Helpers::execSql($sql);
            return $connection->send(\cache_response($request, \view('Role/SpecialThing/message.twig', [
                'request' => $request,
                'message' => '你拿起一颗三倍心法丹吃了下去，2个小时内战斗可以获得三倍心法经验。',
            ])));
        }

        //
        //
        //
        //
        //
        //
        //
        //
        //
        //


        /**
         * 千年人参
         *
         */
        if ($dj->dj_id == 21) {
            $sql = <<<SQL
SELECT `renshen` FROM `roles` WHERE `id` = $request->roleId;
SQL;

            $renshen = Helpers::queryFetchObject($sql);
            if ($renshen->renshen >= 4) {
                return $connection->send(\cache_response($request, \view('Role/SpecialThing/message.twig', [
                    'request' => $request,
                    'message' => '你服用千年人参的次数已有4次，它对你已经没有效果了。',
                ])));
            }
            $renshen = $renshen->renshen + 1;
            $request->roleRow->renshen = $renshen;
            $role_attrs = Helpers::getRoleAttrsByRoleId($request->roleId);
            $role_attrs->renshen = $renshen;
            Helpers::setRoleAttrsByRoleId($request->roleId, $role_attrs);
            Helpers::setRoleRowByRoleId($request->roleId, $request->roleRow);
            $log = '【使用道具】玩家【' . $request->roleRow->name . '】于【' . date('Y-m-d H:i:s') . '】使用道具【' .
                $dj->row['name'] . '】，千年人参服用次数提升至' . $renshen . '次。';
            $sql = <<<SQL
UPDATE `roles` SET `renshen` = $renshen WHERE `id` = $request->roleId;
INSERT INTO `role_shop_logs` (`log`) VALUES ('$log');
SQL;

            if ($dj->number < 2) {
                $sql .= <<<SQL
DELETE FROM `role_djs` WHERE `id` = $role_dj_id;
SQL;

            } else {
                $number = $dj->number - 1;
                $sql .= <<<SQL
UPDATE `role_djs` SET `number` = $number WHERE `id` = $role_dj_id;
SQL;

            }

            Helpers::execSql($sql);

            return $connection->send(\cache_response($request, \view('Role/SpecialThing/message.twig', [
                'request' => $request,
                'message' => '你拿起一根千年人参吃了下去，脱离战斗后的状态恢复永久提升10%。',
            ])));
        }

        //
        //
        //
        //
        //
        //
        //
        //
        //
        //

        if ($dj->dj_id == 22) {
            $sql = <<<SQL
SELECT `triple_qianneng` FROM `roles` WHERE `id` = $request->roleId;
SQL;

            $triple_qianneng = Helpers::queryFetchObject($sql);
            if ($triple_qianneng->triple_qianneng > time()) {
                $triple_qianneng = $triple_qianneng->triple_qianneng + 3600 * 2;
            } else {
                $triple_qianneng = time() + 3600 * 2;
            }
            $request->roleRow->triple_qianneng = $triple_qianneng;
            Helpers::setRoleRowByRoleId($request->roleId, $request->roleRow);
            $log = '【使用道具】玩家【' . $request->roleRow->name . '】于【' . date('Y-m-d H:i:s') . '】使用道具【' .
                $dj->row['name'] . '】，双倍潜能时间延期至：' . date('Y-m-d H:i:s', $triple_qianneng) . '。';
            $sql = <<<SQL
UPDATE `roles` SET `triple_qianneng` = $triple_qianneng WHERE `id` = $request->roleId;
INSERT INTO `role_shop_logs` (`log`) VALUES ('$log');
SQL;

            if ($dj->number < 2) {
                $sql .= <<<SQL
DELETE FROM `role_djs` WHERE `id` = $role_dj_id;
SQL;

            } else {
                $number = $dj->number - 1;
                $sql .= <<<SQL
UPDATE `role_djs` SET `number` = $number WHERE `id` = $role_dj_id;
SQL;

            }

            Helpers::execSql($sql);

            return $connection->send(\cache_response($request, \view('Role/SpecialThing/message.twig', [
                'request' => $request,
                'message' => '你拿起一颗三倍潜能丹吃了下去，2个小时内战斗可以获得三倍潜能。',
            ])));
        }


        //
        //
        //
        //
        //
        //
        //
        //
        //
        //


        /**
         * 三倍修行丹
         *
         */
        if ($dj->dj_id == 23) {
            $sql = <<<SQL
SELECT `triple_experience` FROM `roles` WHERE `id` = $request->roleId;
SQL;

            $triple_experience = Helpers::queryFetchObject($sql);
            if ($triple_experience->triple_experience > time()) {
                $triple_experience = $triple_experience->triple_experience + 3600 * 2;
            } else {
                $triple_experience = time() + 3600 * 2;
            }
            $request->roleRow->triple_experience = $triple_experience;
            Helpers::setRoleRowByRoleId($request->roleId, $request->roleRow);
            $log = '【使用道具】玩家【' . $request->roleRow->name . '】于【' . date('Y-m-d H:i:s') . '】使用道具【' .
                $dj->row['name'] . '】，双倍修为时间延期至：' . date('Y-m-d H:i:s', $triple_experience) . '。';
            $sql = <<<SQL
UPDATE `roles` SET `triple_experience` = $triple_experience WHERE `id` = $request->roleId;
INSERT INTO `role_shop_logs` (`log`) VALUES ('$log');
SQL;

            if ($dj->number < 2) {
                $sql .= <<<SQL
DELETE FROM `role_djs` WHERE `id` = $role_dj_id;
SQL;

            } else {
                $number = $dj->number - 1;
                $sql .= <<<SQL
UPDATE `role_djs` SET `number` = $number WHERE `id` = $role_dj_id;
SQL;

            }

            Helpers::execSql($sql);

            return $connection->send(\cache_response($request, \view('Role/SpecialThing/message.twig', [
                'request' => $request,
                'message' => '你拿起一颗三倍修行丹吃了下去，2个小时内战斗可以获得三倍修行。',
            ])));
        }

        //
        //
        //

        return $connection->send(\cache_response($request, \view('Role/SpecialThing/message.twig', [
            'request' => $request,
            'message' => '暂时无法使用',
        ])));
    }
}
