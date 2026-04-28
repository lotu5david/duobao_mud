<?php

namespace App\Http\Controllers\Func;

use App\Libs\Helpers;
use Workerman\Connection\TcpConnection;
use Workerman\Protocols\Http\Request;

/**
 * 赌博
 *
 */
class GamblingController
{
    /**
     * 玩一把
     *
     * @param TcpConnection $connection
     * @param Request       $request
     *
     * @return bool|null
     */
    public function play(TcpConnection $connection, Request $request)
    {
        return $connection->send(\cache_response($request, \view('Func/Gambling/play.twig', [
            'request' => $request,
        ])));
    }


    /**
     * 押大小
     *
     * @param TcpConnection $connection
     * @param Request       $request
     * @param int           $select
     *
     * @return bool|null
     */
    public function select(TcpConnection $connection, Request $request, int $select)
    {
        return $connection->send(\cache_response($request, \view('Func/Gambling/select.twig', [
            'request' => $request,
            'bet_url' => 'Func/Gambling/bet/' . $select,
        ])));
    }


    /**
     * 下注
     *
     * @param TcpConnection $connection
     * @param Request       $request
     * @param int           $select
     *
     * @return bool|null
     */
    public function bet(TcpConnection $connection, Request $request, int $select)
    {
        /**
         * 判断输入
         *
         */
        if (strtoupper($request->method() !== 'POST')) {
            return $connection->send(\cache_response($request, \view('Base/message.twig', [
                'request' => $request,
                'message' => '输入有误，金额只能为1-200两黄金。',
            ])));
        }
        $number = $request->post('number');
        if (!is_numeric($number)) {
            return $connection->send(\cache_response($request, \view('Base/message.twig', [
                'request' => $request,
                'message' => '输入有误，金额只能为1-200两黄金。',
            ])));
        }
        $number = intval($number);
        if ($number < 1) {
            return $connection->send(\cache_response($request, \view('Base/message.twig', [
                'request' => $request,
                'message' => '输入有误，金额只能为1-200两黄金。',
            ])));
        }
        if ($number > 200) {
            return $connection->send(\cache_response($request, \view('Base/message.twig', [
                'request' => $request,
                'message' => '输入有误，金额只能为1-200两黄金。',
            ])));
        }
        $number *= 10000;

        /**
         * 判断银行余额
         *
         */
        $role_row = Helpers::getRoleRowByRoleId($request->roleId);
        if ($role_row->bank_balance < $number) {
            return $connection->send(\cache_response($request, \view('Base/message.twig', [
                'request' => $request,
                'message' => '钱庄存款不足，请先将黄金存入钱庄。',
            ])));
        }

        START:

        /**
         * 生成结果
         *
         */
        $results = [];
        $results[] = mt_rand(1, 6);
        $results[] = mt_rand(1, 6);
        $results[] = mt_rand(1, 6);

        /**
         * 计算结果
         */
        $count = array_sum($results);
        if ($count > 10) {
            $result = 1;
        } else {
            $result = 2;
        }

        /**
         * 判断结果
         *
         */
        $messages = [];
        $messages[] = '你押的大小是：' . ($select === 1 ? '大' : '小');
        $messages[] = '你押的金额是：' . Helpers::getHansMoney($number);
        $messages[] = '当前开「' . Helpers::getHansNumber($results[0]) . '」「' . Helpers::getHansNumber($results[1]) . '」「' . Helpers::getHansNumber($results[2]) . '」';
        if (($results[0] === $results[1] and $results[0] === $results[2]) or $result === $select) {
            if (Helpers::getProbability(6, 100)) {
                goto START;
            }
            $messages[] = '你赢了' . Helpers::getHansMoney($number) . '。';
            $messages[] = '赢的钱已存入你的钱庄账户了。';
            $role_row->bank_balance += $number;
            $sql = <<<SQL
UPDATE `roles` SET `bank_balance` = `bank_balance` + $number WHERE `id` = $request->roleId;
SQL;

        } else {
            $messages[] = '你输了' . Helpers::getHansMoney($number) . '。';
            $messages[] = '你的押金已经从你的钱庄账户扣除了。';
            $role_row->bank_balance -= $number;
            $sql = <<<SQL
UPDATE `roles` SET `bank_balance` = `bank_balance` - $number WHERE `id` = $request->roleId;
SQL;

        }

        /**
         * 保存结果
         *
         */
        Helpers::setRoleRowByRoleId($request->roleId, $role_row);
        Helpers::execSql($sql);
        return $connection->send(\cache_response($request, \view('Func/Gambling/messages.twig', [
            'request'  => $request,
            'messages' => $messages,
        ])));
    }


    /**
     * 查看规则
     *
     * @param TcpConnection $connection
     * @param Request       $request
     *
     * @return bool|null
     */
    public function rule(TcpConnection $connection, Request $request)
    {
        return $connection->send(\cache_response($request, \view('Func/Gambling/rule.twig', [
            'request' => $request,
        ])));

    }
}
