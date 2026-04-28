<?php

namespace App\Http\Controllers\Map;

use App\Libs\Helpers;
use Workerman\Connection\TcpConnection;
use Workerman\Protocols\Http\Request;

/**
 * 马车
 *
 */
class CarriageController
{
    /**
     * 传送点
     *
     * @var array|int[]
     */
    public static array $maps = [
        '长安' => 1,
        '成都' => 114,
        '洛阳' => 226,
        '武汉' => 218,
        '上海' => 331,
        '楼兰' => 647,
        '广州' => 397,
        '北京' => 303,
        '拉萨' => 187,
        '大理' => 418,
        '兰州' => 621,
    ];

    /**
     * 定义马车
     *
     * @var array|array[]
     */
    public static array $cityCarriages = [
        1  => ['成都', '洛阳', '武汉', '上海', '楼兰', '广州', '北京', '拉萨', '大理', '兰州',], // 长安
        2  => ['长安', '洛阳', '武汉', '上海', '楼兰', '广州', '北京', '拉萨', '大理', '兰州',], // 成都
        3  => ['长安', '成都', '武汉', '上海', '楼兰', '广州', '北京', '拉萨', '大理', '兰州',], // 洛阳
        4  => ['长安', '成都', '洛阳', '上海', '楼兰', '广州', '北京', '拉萨', '大理', '兰州',], // 武汉
        5  => ['长安', '成都', '洛阳', '武汉', '楼兰', '广州', '北京', '拉萨', '大理', '兰州',], // 上海
        6  => ['长安', '成都', '洛阳', '武汉', '上海', '广州', '北京', '拉萨', '大理', '兰州',], // 楼兰
        7  => ['长安', '成都', '洛阳', '武汉', '上海', '楼兰', '北京', '拉萨', '大理', '兰州',], // 广州
        8  => ['长安', '成都', '洛阳', '武汉', '上海', '楼兰', '广州', '拉萨', '大理', '兰州',], // 北京
        9  => ['长安', '成都', '洛阳', '武汉', '上海', '楼兰', '广州', '北京', '大理', '兰州',], // 拉萨
        10 => ['长安', '成都', '洛阳', '武汉', '上海', '楼兰', '广州', '北京', '拉萨', '兰州',], // 大理
        11 => ['长安', '成都', '洛阳', '武汉', '上海', '楼兰', '广州', '北京', '拉萨', '大理',], // 兰州
    ];


    /**
     * 马车首页
     *
     * @param TcpConnection $connection
     * @param Request       $request
     * @param int           $carriages_id
     *
     * @return bool|null
     */
    public function index(TcpConnection $connection, Request $request, int $carriages_id)
    {
        $city_carriages = self::$cityCarriages[$carriages_id];
        $carriages = [];
        foreach ($city_carriages as $city_carriage) {
            $carriages[] = [
                'city_name' => $city_carriage,
                'ride_url'  => 'Map/Carriage/ride/' . self::$maps[$city_carriage],
            ];
        }
        return $connection->send(\cache_response($request, \view('Map/Carriage/index.twig', [
            'request'   => $request,
            'carriages' => $carriages,
        ])));
    }


    /**
     * 乘坐马车
     *
     * @param TcpConnection $connection
     * @param Request       $request
     * @param int           $map_id
     *
     * @return bool|null
     */
    public function ride(TcpConnection $connection, Request $request, int $map_id)
    {
        /**
         * 查看钱庄余额
         *
         */
        if ($request->roleRow->bank_balance < 4000) {
            return $connection->send(\cache_response($request, \view('Base/message.twig', [
                'request' => $request,
                'message' => '没钱走开，别影响我做生意。',
            ])));
        }

        /**
         * 扣除钱庄银两
         *
         */
        $request->roleRow->bank_balance -= 4000;
        Helpers::setRoleRowByRoleId($request->roleId, $request->roleRow);
        $sql = <<<SQL
UPDATE `roles` SET `bank_balance` = `bank_balance` - 4000 WHERE `id` = $request->roleId;
SQL;


        Helpers::execSql($sql);


        /**
         * 设定乘坐开始时间戳
         *
         */
        $role_attrs = Helpers::getRoleAttrsByRoleId($request->roleId);
        $role_attrs->startCarriageTimestamp = time();
        Helpers::setRoleAttrsByRoleId($request->roleId, $role_attrs);

        return $connection->send(\cache_response($request, \view('Map/Carriage/ride.twig', [
            'request'     => $request,
            'waiting_url' => 'Map/Carriage/waiting/' . $map_id,
        ])));
    }


    /**
     * 乘坐等待
     *
     * @param TcpConnection $connection
     * @param Request       $request
     * @param int           $map_id
     *
     * @return bool|null
     */
    public function waiting(TcpConnection $connection, Request $request, int $map_id)
    {
        /**
         * 获取乘坐开始时间戳
         *
         */
        $role_attrs = Helpers::getRoleAttrsByRoleId($request->roleId);
        if (time() - $role_attrs->startCarriageTimestamp > 5) {
            $city = array_flip(self::$maps)[$map_id];
            $messages = [
                '马车晃晃悠悠，停停走走，不知过了多久……',
                '马车停了下来。',
                '车夫大声说：“到啦，这里就是' . $city . '。”随即掀开车门。',
            ];
            cache()->rPush('role_messages_' . $request->roleId, ...$messages);

            /**
             * 删除地图玩家自身记录、添加自己到新地图玩家记录
             *
             */
            cache()->sRem('map_roles_' . $request->roleRow->map_id, $request->roleId);
            $request->roleRow->map_id = $map_id;
            Helpers::setRoleRowByRoleId($request->roleId, $request->roleRow);
            cache()->sAdd('map_roles_' . $request->roleRow->map_id, $request->roleId);

            return (new IndexController())->index($connection, $request);
        }

        if (time() - $role_attrs->startCarriageTimestamp > 2) {
            return $connection->send(\cache_response($request, \view('Map/Carriage/waiting2.twig', [
                'request'     => $request,
                'waiting_url' => 'Map/Carriage/waiting/' . $map_id,
            ])));
        } else {
            return $connection->send(\cache_response($request, \view('Map/Carriage/waiting.twig', [
                'request'     => $request,
                'waiting_url' => 'Map/Carriage/waiting/' . $map_id,
            ])));
        }
    }
}
