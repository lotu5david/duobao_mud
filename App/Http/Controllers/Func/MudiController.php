<?php

namespace App\Http\Controllers\Func;

use App\Http\Controllers\Map\IndexController;
use App\Libs\Attrs\FlushRoleAttrs;
use App\Libs\Helpers;
use Workerman\Connection\TcpConnection;
use Workerman\Protocols\Http\Request;

/**
 * 墓地
 *
 */
class MudiController
{
    /**
     * 推石门
     *
     * @param TcpConnection $connection
     * @param Request       $request
     *
     * @return bool|null
     */
    public function pushStone(TcpConnection $connection, Request $request)
    {
        /**
         * 获取队列
         *
         */
        $push_stone_state = cache()->get('push_stone_state');
        if ($push_stone_state) {
            return $connection->send(\cache_response($request, \view('Base/message.twig', [
                'request' => $request,
                'message' => '石门已经被推开，请大侠抓紧时间进入。',
            ])));
        }
        $pipeline = cache()->pipeline();
        $pipeline->lRem('push_stone_pushers', $request->roleId, 0);
        $pipeline->lPush('push_stone_pushers', $request->roleId);
        $pipeline->expire('push_stone_pushers', 2);
        $pipeline->set('role_push_stone_' . $request->roleId, microtime(true));
        $pipeline->expire('role_push_stone_' . $request->roleId, 2);
        $pipeline->exec();
        $pushers = cache()->lRange('push_stone_pushers', 0, 2);
        if (count($pushers) >= 3) {
            $timestamps = cache()->mget([
                'role_push_stone_' . $pushers[0],
                'role_push_stone_' . $pushers[1],
                'role_push_stone_' . $pushers[2],
            ]);
            if (empty($timestamps[0]) or empty($timestamps[1]) or empty($timestamps[2])) {
                return $connection->send(\cache_response($request, \view('Base/message.twig', [
                    'request' => $request,
                    'message' => '你试着推了推巨石，巨石纹丝不动，只得作罢，看来一人之力终究是不行，还是得多找几个帮手来。',
                ])));
            }

            /**
             * 打开石门
             *
             */
            cache()->set('push_stone_state', true);
            cache()->expire('push_stone_state', 60);
            return $connection->send(\cache_response($request, \view('Base/message.twig', [
                'request' => $request,
                'message' => '你站在石前，双掌发力推动巨石，只听得巨石吱吱连声，缓缓向后移去，现出一道门户来。',
            ])));
        }
        return $connection->send(\cache_response($request, \view('Base/message.twig', [
            'request' => $request,
            'message' => '你试着推了推巨石，巨石纹丝不动，只得作罢，看来一人之力终究是不行，还是得多找几个帮手来。',
        ])));
    }


    /**
     * 躺进棺材
     *
     * @param TcpConnection $connection
     * @param Request       $request
     *
     * @return bool|null
     */
    public function lie(TcpConnection $connection, Request $request)
    {
        $messages = [
            '你躺进棺材中，把棺板合上，顿时一片黑暗，似乎与红尘隔绝了，摸索中你发觉棺板内壁题着有字，' .
            '细细摸来好像一头写着「玉女心经，技压全真。重阳一生，不输与人」十六个大字，' .
            '另一头好像是些图形类符号。不过字迹已被人故意刮掉。突然间，摸到棺角上竟似有一块凸起的机关。',
            '你手握机关，轻轻向下扭动，忽然间棺底吱吱作响，裂开了一个大洞，你向洞中落了下去。',
        ];
        cache()->rPush('role_messages_' . $request->roleId, ...$messages);
        return (new IndexController())->delivery($connection, $request, 82);
    }


    /**
     * 睡寒玉床
     *
     * @param TcpConnection $connection
     * @param Request       $request
     *
     * @return bool|null
     */
    public function sleep(TcpConnection $connection, Request $request)
    {
        $role_attrs = Helpers::getRoleAttrsByRoleId($request->roleId);
        if ($role_attrs->hp < 100) {
            return $connection->send(\cache_response($request, \view('Base/message.twig', [
                'request' => $request,
                'message' => '你躺上寒玉床，只觉冰冷刺骨，“啊”地一声狼狈不堪地跳了起来。',
            ])));
        }

        $sql = <<<SQL
SELECT * FROM `role_skills` WHERE `role_id` = $request->roleId AND `skill_id` = 3;
SQL;

        $role_skill = Helpers::queryFetchObject($sql);
        if (!is_object($role_skill)) {
            return $connection->send(\cache_response($request, \view('Base/message.twig', [
                'request' => $request,
                'message' => Helpers::randomSentence(),
            ])));
        }
        $role_skill->row = Helpers::getSkillRowBySkillId(3);
        if ($role_skill->lv < 60) {
            return $connection->send(\cache_response($request, \view('Base/message.twig', [
                'request' => $request,
                'message' => '你躺上寒玉床，只觉冰冷刺骨，“啊”地一声狼狈不堪地跳了起来。',
            ])));
        }
        if ($role_skill->lv >= 160) {
            return $connection->send(\cache_response($request, \view('Base/message.twig', [
                'request' => $request,
                'message' => '你躺上寒玉床，只觉得平平常常，毫无作用。',
            ])));
        }

        /**
         * 减少气血
         *
         */
        $role_attrs->hp -= 100;
        $role_attrs->hp = $role_attrs->hp < 0 ? 0 : $role_attrs->hp;
        Helpers::setRoleAttrsByRoleId($request->roleId, $role_attrs);

        /**
         * 提升技能等级
         *
         */
        $role_skill->is_base = true;
        $experience = $role_skill->experience;
        $lv = $role_skill->lv;
        $up_exp = Helpers::getSkillExp($role_skill);
        $experience += intval($up_exp / 1000);
        $sql = '';
        $upgraded = false;
        if ($experience >= $up_exp) {
            $experience -= $up_exp;
            $lv += 1;
            $role_skill->lv = $lv;
            $up_exp = Helpers::getSkillExp($role_skill);
            $upgraded = true;
        }
        $sql .= <<<SQL
UPDATE `role_skills` SET `experience` = $experience, `lv` = $lv WHERE `id` = $role_skill->id;
SQL;

        Helpers::execSql($sql);
        if ($upgraded) {
            FlushRoleAttrs::fromRoleSkillByRoleId($request->roleId);
        }
        return $connection->send(\cache_response($request, \view('Func/Mudi/upgrade.twig', [
            'request'    => $request,
            'role_skill' => $role_skill,
            'lv'         => $lv,
            'percent'    => sprintf('%.1f', $experience / $up_exp * 100),
        ])));
    }
}
