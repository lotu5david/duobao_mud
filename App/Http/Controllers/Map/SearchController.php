<?php

namespace App\Http\Controllers\Map;

use App\Libs\Helpers;
use Twig\Error\LoaderError;
use Twig\Error\RuntimeError;
use Twig\Error\SyntaxError;
use Workerman\Connection\TcpConnection;
use Workerman\Protocols\Http\Request;

/**
 * 搜索
 */
class SearchController
{
    /**
     * 搜索描述
     *
     * @var array|string[]
     */
    public static array $searchDescriptions = [
        '你在这里摸索，看有没有什么值钱的东西。',
        '你探下身子，轻轻在周围的地面上敲击了几下。',
        '你叹了口气，继续东张西望的查看。',
        '你咦了一声，弯下腰在地上拨拉什么东西。',
        '你开始在这里摸索，看有没有什么值钱的东西。',
    ];

    /**
     * 书籍
     *
     * 刀法精要 204
     * 剑术指南 235
     * 拳脚入门 210
     * 丝罗巾 207
     * 招架要旨 194
     * 玉佩 197
     * 基本杖法 236 -
     * 扇法指南 237 -
     * 斧法精要 238 -
     * 基本棒法 243 -
     *
     * @var array|int[]
     */
    public static array $books = [204, 235, 210, 207, 194, 197,];


    /**
     * 首页
     *
     * @param TcpConnection $connection
     * @param Request       $request
     *
     * @return bool|null
     * @throws LoaderError
     * @throws RuntimeError
     * @throws SyntaxError
     */
    public function index(TcpConnection $connection, Request $request)
    {
        /**
         * 判断精神值是否足够
         */
        $role_attrs = Helpers::getRoleAttrsByRoleId($request->roleId);
        if ($role_attrs->jingshen < 50) {
            return $connection->send(\cache_response($request, \view('Base/message.twig', [
                'request' => $request,
                'message' => '你突然感到一阵晕眩，精神有些恍惚，先去客栈休息休息再来吧。',
            ])));
        }

        $role_attrs->jingshen -= 50;
        Helpers::setRoleAttrsByRoleId($request->roleId, $role_attrs);

        if (Helpers::getProbability(20, 100)) {
            $book = self::$books[array_rand(self::$books)];
            $thing = Helpers::getThingRowByThingId($book);
            $result_description = '你突然发现了一' . $thing->unit . $thing->name . '，赶忙揣进怀里。';

            /**
             * 给予秘籍
             */
            $sql = <<<SQL
INSERT INTO `role_things` (`role_id`, `thing_id`, `number`) VALUES ($request->roleId, $book, 1);
SQL;


            Helpers::execSql($sql);

        } else {
            $result_description = '可是你找了半天，结果还是一无所获，只得放弃。';
        }


        return $connection->send(\cache_response($request, \view('Map/Search/index.twig', [
            'request'            => $request,
            'search_description' => self::$searchDescriptions[array_rand(self::$searchDescriptions)],
            'result_description' => $result_description,
        ])));
    }
}
