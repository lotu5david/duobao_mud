<?php

namespace App\Http\Controllers\Map;

use App\Libs\Helpers;
use Workerman\Connection\TcpConnection;
use Workerman\Protocols\Http\Request;

/**
 * 钱庄
 *
 */
class BankController
{
    /**
     * 查旬存款
     *
     * @param TcpConnection $connection
     * @param Request $request
     * @param int $npc_id
     *
     * @return bool|null
     */
    public function check(TcpConnection $connection, Request $request, int $npc_id = 0)
    {
        if ($npc_id == 0) {
            $message = '悄悄告诉你：';
        } else {
            $npc = Helpers::getNpcRowByNpcId($npc_id);
            $message = $npc->name . '悄悄告诉你：';
        }
        if ($request->roleRow->bank_balance > 0) {
            $message .= '您在敝商号共存有' . Helpers::getHansMoney($request->roleRow->bank_balance) . '。';
        } else {
            $message .= '您在敝商号尚未存过钱。';
        }
        return $connection->send(\cache_response($request, \view('Map/Bank/check.twig', [
            'request' => $request,
            'message' => $message,
        ])));
    }


    /**
     * 存款首页
     *
     * @param TcpConnection $connection
     * @param Request $request
     *
     * @return bool|null
     */
    public function saveIndex(TcpConnection $connection, Request $request)
    {
        $sql = <<<SQL
SELECT `id`, `number` FROM `role_things` WHERE `role_id` = $request->roleId AND `thing_id` = 213;
SQL;

        $role_thing = Helpers::queryFetchObject($sql);
        if ($role_thing) {
            $bag_money = $role_thing->number;
        } else {
            $bag_money = 0;
        }
        return $connection->send(\cache_response($request, \view('Map/Bank/saveIndex.twig', [
            'request' => $request,
            'bag_money' => $bag_money,
        ])));
    }


    /**
     * 存钱询问界面
     *
     * @param TcpConnection $connection
     * @param Request $request
     * @param int $money_kind
     *
     * @return bool|null
     */
    public function save(TcpConnection $connection, Request $request, int $money_kind = 1)
    {
        if ($money_kind == 1) {
            $unit = '两黄金';
            $save_post_url = 'Map/Bank/savePost/1';
        } elseif ($money_kind == 2) {
            $unit = '两白银';
            $save_post_url = 'Map/Bank/savePost/2';
        } else {
            $unit = '文铜钱';
            $save_post_url = 'Map/Bank/savePost/3';
        }
        $sql = <<<SQL
SELECT `id`, `number` FROM `role_things` WHERE `role_id` = $request->roleId AND `thing_id` = 213;
SQL;

        $role_thing = Helpers::queryFetchObject($sql);
        if ($role_thing) {
            if ($money_kind == 1) {
                $bag_money = intdiv($role_thing->number, 10000) * 10000;
            } elseif ($money_kind == 2) {
                $bag_money = intdiv($role_thing->number % 10000, 100) * 100;
            } else {
                $bag_money = $role_thing->number % 100;
            }
        } else {
            $bag_money = 0;
        }
        return $connection->send(\cache_response($request, \view('Map/Bank/save.twig', [
            'request' => $request,
            'bag_money' => $bag_money,
            'savePostUrl' => $save_post_url,
            'unit' => $unit,
        ])));
    }


    /**
     * 提交存款
     *
     * @param TcpConnection $connection
     * @param Request $request
     * @param int $money_kind
     *
     * @return bool|null
     */
    public function savePost(TcpConnection $connection, Request $request, int $money_kind = 1)
    {
        if (!cache()->set('lock_role_bank_' . $request->roleId, 'ok', ['NX', 'EX' => 10])) {
            return $connection->send(\cache_response($request, \view('Base/message.twig', [
                'request' => $request,
                'message' => '每十秒钟只能操作一次',
            ])));
        }
        if (strtoupper($request->method()) !== 'POST') {
            return $connection->send(\cache_response($request, \view('Base/message.twig', [
                'request' => $request,
                'message' => Helpers::randomSentence(),
            ])));
        }
        $number = trim($request->post('number'));
        if (!is_numeric($number)) {
            return $connection->send(\cache_response($request, \view('Base/message.twig', [
                'request' => $request,
                'message' => Helpers::randomSentence(),
            ])));
        }
        $number = intval($number);
        if ($number < 1) {
            return $connection->send(\cache_response($request, \view('Base/message.twig', [
                'request' => $request,
                'message' => Helpers::randomSentence(),
            ])));
        }
        if ($money_kind == 1) {
            $tong_number = $number * 10000;
        } elseif ($money_kind == 2) {
            $tong_number = $number * 100;
        } else {
            $tong_number = $number;
        }
        $sql = <<<SQL
SELECT `id`, `number` FROM `role_things` WHERE `role_id` = $request->roleId AND `thing_id` = 213;
SQL;

        $role_thing = Helpers::queryFetchObject($sql);
        if ($role_thing) {
            $bag_money = $role_thing->number;
        } else {
            $bag_money = 0;
        }

        if ($tong_number > $bag_money) {
            if ($money_kind == 1) {
                $message = '你身上带的黄金不够！';
            } elseif ($money_kind == 2) {
                $message = '你身上带的白银不够！';
            } else {
                $message = '你身上带的铜钱不够！';
            }
            return $connection->send(\cache_response($request, \view('Base/message.twig', [
                'request' => $request,
                'message' => $message,
            ])));
        }

        /**
         * 存入
         *
         */
        $request->roleRow->bank_balance += $tong_number;
        Helpers::setRoleRowByRoleId($request->roleId, $request->roleRow);
        $sql = <<<SQL
UPDATE `roles` SET `bank_balance` = `bank_balance` + $tong_number WHERE `id` = $request->roleId;
SQL;


        /**
         * 减少背包
         *
         */
        if ($tong_number < $bag_money) {
            $sql .= <<<SQL
UPDATE `role_things` SET `number` = `number` - $tong_number WHERE `id` = $role_thing->id;
SQL;

        } else {
            $sql .= <<<SQL
DELETE FROM `role_things` WHERE `id` = $role_thing->id;
SQL;

        }

        Helpers::execSql($sql);


        if ($money_kind == 1) {
            $message = '你拿出' . Helpers::getHansNumber($number) . '两黄金，存入了钱庄。';
        } elseif ($money_kind == 2) {
            $message = '你拿出' . Helpers::getHansNumber($number) . '两白银，存入了钱庄。';
        } else {
            $message = '你拿出' . Helpers::getHansNumber($number) . '文铜钱，存入了钱庄。';
        }
        cache()->set('role_flush_weight_' . $request->roleId, true);
        return $connection->send(\cache_response($request, \view('Base/message.twig', [
            'request' => $request,
            'message' => $message,
        ])));
    }


    /**
     * 取款首页
     *
     * @param TcpConnection $connection
     * @param Request $request
     *
     * @return bool|null
     */
    public function withdrawIndex(TcpConnection $connection, Request $request)
    {
        return $connection->send(\cache_response($request, \view('Map/Bank/withdrawIndex.twig', [
            'request' => $request,
            'balance' => $request->roleRow->bank_balance,
        ])));
    }


    /**
     * 取钱询问界面
     *
     * @param TcpConnection $connection
     * @param Request $request
     * @param int $money_kind
     *
     * @return bool|null
     */
    public function withdraw(TcpConnection $connection, Request $request, int $money_kind = 1)
    {
        if ($money_kind == 1) {
            $unit = '两黄金';
            $withdraw_post_url = 'Map/Bank/withdrawPost/1';
        } elseif ($money_kind == 2) {
            $unit = '两白银';
            $withdraw_post_url = 'Map/Bank/withdrawPost/2';
        } else {
            $unit = '文铜钱';
            $withdraw_post_url = 'Map/Bank/withdrawPost/3';
        }

        return $connection->send(\cache_response($request, \view('Map/Bank/withdraw.twig', [
            'request' => $request,
            'balance' => $request->roleRow->bank_balance,
            'withdrawPostUrl' => $withdraw_post_url,
            'unit' => $unit,
        ])));
    }


    /**
     * 提交取款
     *
     * @param TcpConnection $connection
     * @param Request $request
     * @param int $money_kind
     *
     * @return bool|null
     */
    public function withdrawPost(TcpConnection $connection, Request $request, int $money_kind = 1)
    {
        if (!cache()->set('lock_role_bank_' . $request->roleId, 'ok', ['NX', 'EX' => 10])) {
            return $connection->send(\cache_response($request, \view('Base/message.twig', [
                'request' => $request,
                'message' => '每十秒钟只能操作一次',
            ])));
        }
        if (strtoupper($request->method()) !== 'POST') {
            return $connection->send(\cache_response($request, \view('Base/message.twig', [
                'request' => $request,
                'message' => Helpers::randomSentence(),
            ])));
        }
        $number = trim($request->post('number'));
        if (!is_numeric($number)) {
            return $connection->send(\cache_response($request, \view('Base/message.twig', [
                'request' => $request,
                'message' => Helpers::randomSentence(),
            ])));
        }
        $number = intval($number);
        if ($number < 1) {
            return $connection->send(\cache_response($request, \view('Base/message.twig', [
                'request' => $request,
                'message' => Helpers::randomSentence(),
            ])));
        }
        if ($money_kind == 1) {
            $tong_number = $number * 10000;
        } elseif ($money_kind == 2) {
            $tong_number = $number * 100;
        } else {
            $tong_number = $number;
        }

        $sql = <<<SQL
SELECT `bank_balance` FROM `roles` WHERE `id` = $request->roleId;
SQL;

        $role = Helpers::queryFetchObject($sql);

        if ($tong_number > $role->bank_balance) {
            if ($money_kind == 1) {
                $message = '你身上带的黄金不够！';
            } elseif ($money_kind == 2) {
                $message = '你身上带的白银不够！';
            } else {
                $message = '你身上带的铜钱不够！';
            }
            return $connection->send(\cache_response($request, \view('Base/message.twig', [
                'request' => $request,
                'message' => $message,
            ])));
        }

        /**
         * 取出
         *
         */
        $request->roleRow->bank_balance -= $tong_number;
        Helpers::setRoleRowByRoleId($request->roleId, $request->roleRow);

        /**
         * 增加背包
         *
         */
        $sql = <<<SQL
SELECT `id`, `number` FROM `role_things` WHERE `role_id` = $request->roleId AND `thing_id` = 213;
SQL;

        $role_thing = Helpers::queryFetchObject($sql);
        if ($role_thing) {
            $sql = <<<SQL
UPDATE `role_things` SET `number` = `number` + $tong_number WHERE `id` = $role_thing->id;
SQL;

        } else {
            $sql = <<<SQL
INSERT INTO `role_things` (`role_id`, `thing_id`, `number`) VALUES ($request->roleId, 213, $tong_number);
SQL;

        }
        $sql .= <<<SQL
UPDATE `roles` SET `bank_balance` = `bank_balance` - $tong_number WHERE `id` = $request->roleId;
SQL;


        Helpers::execSql($sql);


        if ($money_kind == 1) {
            $message = '你从钱庄取出' . Helpers::getHansNumber($number) . '两黄金。';
        } elseif ($money_kind == 2) {
            $message = '你从钱庄取出' . Helpers::getHansNumber($number) . '两白银。';
        } else {
            $message = '你从钱庄取出' . Helpers::getHansNumber($number) . '文铜钱。';
        }
        cache()->set('role_flush_weight_' . $request->roleId, true);
        return $connection->send(\cache_response($request, \view('Base/message.twig', [
            'request' => $request,
            'message' => $message,
        ])));
    }
}
