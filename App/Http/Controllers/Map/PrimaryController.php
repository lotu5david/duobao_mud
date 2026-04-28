<?php

namespace App\Http\Controllers\Map;

use App\Libs\Helpers;
use Twig\Error\LoaderError;
use Twig\Error\RuntimeError;
use Twig\Error\SyntaxError;
use Workerman\Connection\TcpConnection;
use Workerman\Protocols\Http\Request;

/**
 * 新手功能
 */
class PrimaryController
{
    /**
     * 取名字
     *
     * @param TcpConnection $connection
     * @param Request       $request
     *
     * @return bool|null
     * @throws LoaderError
     * @throws RuntimeError
     * @throws SyntaxError
     */
    public function name(TcpConnection $connection, Request $request)
    {
        if ($request->roleRow->name != '无名氏') {
            return $connection->send(\cache_response($request, \view('Base/message.twig', [
                'request' => $request,
                'message' => '你已经有名字了，不要来捣乱！',
            ])));
        }

        if (strtoupper($request->method()) != 'POST') {
            return $connection->send(\cache_response($request, \view('Map/Primary/name.twig', [
                'request' => $request,
            ])));
        }

        $name = trim($request->post('name'));
        if (!preg_match('#^[\x{4e00}-\x{9fa5}]{2,6}$#u', $name)) {
            return $connection->send(\cache_response($request, \view('Map/Primary/name.twig', [
                'request' => $request,
                'message' => '名字只能为2~6位中文组成！',
            ])));
        }

        $words = ['返回', '返回游戏', '状态', '选项', '环顾四方', '宝箱', '我能做什么', '返回首页', '鬼魂',];
        foreach ($words as $word) {
            if (mb_strpos($name, $word) !== false) {
                return $connection->send(\cache_response($request, \view('Map/Primary/name.twig', [
                    'request' => $request,
                    'message' => '名字不能带有混淆的文字！',
                ])));
            }
        }

        // 查询重复

        $sql = <<<SQL
SELECT `id` FROM `npcs` WHERE `name` = '$name';
SQL;

        $id = Helpers::queryFetchObject($sql);
        if ($id) {
            return $connection->send(\cache_response($request, \view('Map/Primary/name.twig', [
                'request' => $request,
                'message' => '名字与NPC重复！',
            ])));
        }

        $sql = <<<SQL
SELECT `id` FROM `things` WHERE `name` = '$name';
SQL;

        $id = Helpers::queryFetchObject($sql);
        if ($id) {
            return $connection->send(\cache_response($request, \view('Map/Primary/name.twig', [
                'request' => $request,
                'message' => '名字与物品重复！',
            ])));
        }

        $sql = <<<SQL
SELECT `id` FROM `maps` WHERE `name` = '$name';
SQL;

        $id = Helpers::queryFetchObject($sql);
        if ($id) {
            return $connection->send(\cache_response($request, \view('Map/Primary/name.twig', [
                'request' => $request,
                'message' => '名字与地图重复！',
            ])));
        }

        $sql = <<<SQL
SELECT `id` FROM `xinfas` WHERE `name` = '$name';
SQL;

        $id = Helpers::queryFetchObject($sql);
        if ($id) {
            return $connection->send(\cache_response($request, \view('Map/Primary/name.twig', [
                'request' => $request,
                'message' => '名字与心法重复！',
            ])));
        }

        $sql = <<<SQL
SELECT `id` FROM `roles` WHERE `name` = '$name';
SQL;

        $id = Helpers::queryFetchObject($sql);
        if ($id) {
            return $connection->send(\cache_response($request, \view('Map/Primary/name.twig', [
                'request' => $request,
                'message' => '名字与其他玩家重复！',
            ])));
        }

        // 取名
        $sql = <<<SQL
UPDATE `roles` SET `name` = '$name' WHERE `id` = $request->roleId;
SQL;

        Helpers::execSql($sql);


        // 更新
        $request->roleRow->name = $name;
        Helpers::setRoleRowByRoleId($request->roleId, $request->roleRow);

        return $connection->send(\cache_response($request, \view('Map/Primary/gender.twig', [
            'request' => $request,
        ])));
    }


    /**
     * 选择性别
     *
     * @param TcpConnection $connection
     * @param Request       $request
     * @param int           $gender
     *
     * @return bool|null
     * @throws LoaderError
     * @throws RuntimeError
     * @throws SyntaxError
     */
    public function gender(TcpConnection $connection, Request $request, int $gender = 0)
    {
        if ($gender == 0) {
            return $connection->send(\cache_response($request, \view('Map/Primary/gender.twig', [
                'request' => $request,
            ])));
        } elseif ($gender == 1) {
            $gender = '男';
            $appearance = '你生得虎背熊腰，健壮有力，英姿勃发。';
        } else {
            $gender = '女';
            $appearance = '你生得眉目如画，肌肤胜雪，真可谓闭月羞花。';
        }
        // 更改性别
        $sql = <<<SQL
UPDATE `roles` SET `gender` = '$gender', `appearance` = '$appearance' WHERE `id` = $request->roleId;
SQL;

        Helpers::execSql($sql);


        // 更新
        $request->roleRow->gender = $gender;
        Helpers::setRoleRowByRoleId($request->roleId, $request->roleRow);

        return $connection->send(\cache_response($request, \view('Base/message.twig', [
            'request' => $request,
            'message' => '你身份信息已创建！' . $request->roleRow->name . '！' . $request->roleRow->gender . '！',
        ])));
    }


    /**
     * 新手宝典
     *
     * @param TcpConnection $connection
     * @param Request       $request
     *
     * @return bool|null
     * @throws LoaderError
     * @throws RuntimeError
     * @throws SyntaxError
     */
    public function help(TcpConnection $connection, Request $request)
    {
        return $connection->send(\cache_response($request, \view('Map/Primary/help.twig', [
            'request' => $request,
        ])));
    }
}
