<?php

namespace App\Http\Controllers\Map;

use App\Libs\Attrs\FlushRoleAttrs;
use App\Libs\Helpers;
use Workerman\Connection\TcpConnection;
use Workerman\Protocols\Http\Request;

/**
 * 集气门 存修为
 *
 */
class ExperienceController
{
    /**
     * 存修首页
     *
     * @param TcpConnection $connection
     * @param Request $request
     *
     * @return bool|null
     */
    public function save(TcpConnection $connection, Request $request)
    {
        $role_attrs = Helpers::getRoleAttrsByRoleId($request->roleId);
        $hold_experience = intdiv($role_attrs->experience, 1000);
        if ($role_attrs->maxSkillLv < 180) {
            $experience = $hold_experience - 5832;
        } else {
            $experience = $hold_experience - pow($role_attrs->maxSkillLv / 10, 3);
            if ($experience > 0) {
                $experience = intval($experience);
            } else {
                $experience = 0;
            }
        }
        if ($experience < 0) {
            $experience = 0;
        }
        $experience = Helpers::getHansNumber($experience) . '年';
        return $connection->send(\cache_response($request, \view('Map/Experience/save.twig', [
            'request' => $request,
            'experience' => $experience,
        ])));
    }


    /**
     * 取修首页
     *
     * @param TcpConnection $connection
     * @param Request $request
     *
     * @return bool|null
     */
    public function withdraw(TcpConnection $connection, Request $request)
    {
        if ($request->roleRow->saved_experience < 1) {
            return $connection->send(\cache_response($request, \view('Base/message.twig', [
                'request' => $request,
                'message' => '你从没有积蓄过修行，何来取回一说。',
            ])));
        }
        $experience = Helpers::getHansNumber($request->roleRow->saved_experience) . '年';
        return $connection->send(\cache_response($request, \view('Map/Experience/withdraw.twig', [
            'request' => $request,
            'experience' => $experience,
        ])));
    }


    /**
     * 取出修为
     *
     * @param TcpConnection $connection
     * @param Request $request
     *
     * @return bool|null
     */
    public function withdrawPost(TcpConnection $connection, Request $request)
    {
        if (!cache()->set('lock_role_exp_' . $request->roleId, 'ok', ['NX', 'EX' => 3])) {
            return $connection->send(\cache_response($request, \view('Base/message.twig', [
                'request' => $request,
                'message' => '每三秒钟只能操作一次',
            ])));
        }
        if ($request->roleRow->saved_experience < 1) {
            return $connection->send(\cache_response($request, \view('Base/message.twig', [
                'request' => $request,
                'message' => '你从没有积蓄过修行，何来取回一说。',
            ])));
        }
        if (strtoupper($request->method()) !== 'POST') {
            return $connection->send(\cache_response($request, \view('Base/message.twig', [
                'request' => $request,
                'message' => Helpers::randomSentence(),
            ])));
        }
        $year = trim($request->post('year'));
        if (!is_numeric($year)) {
            return $connection->send(\cache_response($request, \view('Base/message.twig', [
                'request' => $request,
                'message' => Helpers::randomSentence(),
            ])));
        }
        $year = intval($year);
        if ($year < 1) {
            return $connection->send(\cache_response($request, \view('Base/message.twig', [
                'request' => $request,
                'message' => Helpers::randomSentence(),
            ])));
        }
        if ($year > $request->roleRow->saved_experience) {
            return $connection->send(\cache_response($request, \view('Base/message.twig', [
                'request' => $request,
                'message' => '你可以取出的修为不足' . Helpers::getHansNumber($year) . '年。',
            ])));
        }
        $role_attrs = Helpers::getRoleAttrsByRoleId($request->roleId);

        $locker = 'role_experience_lock_' . $request->roleId;
        $token = microtime(true) . mt_rand(111111, 999999);
        $r = lock()->set($locker, $token, ['NX', 'PX' => 300,]);
        if (!$r) {
            return $connection->send(\cache_response($request, \view('Base/message.twig', [
                'request' => $request,
                'message' => '暂时无法取修',
            ])));
        }

        /**
         * 增加玩家修为
         *
         */
        $now_d = (int)($role_attrs->experience / 1000);
        $role_attrs->experience += $year * 1000;

        /**
         * 减少玩家存修
         *
         */
        $now_c = $request->roleRow->saved_experience;
        $request->roleRow->saved_experience -= $year;

        /**
         * 保存玩家数据
         *
         */
        Helpers::setRoleRowByRoleId($request->roleId, $request->roleRow);
        Helpers::setRoleAttrsByRoleId($request->roleId, $role_attrs);
        $sql = <<<SQL
UPDATE `roles` SET `saved_experience` = `saved_experience` - $year, `experience` = $role_attrs->experience WHERE `id` = $request->roleId;
SQL;


        Helpers::execSql($sql);

        FlushRoleAttrs::Update($role_attrs, $request->roleId);
        lock()->evalSha("if redis.call('get', KEYS[1]) == ARGV[1] then
redis.call('del', KEYS[1]) end", [$locker, $token,], 1);

        loglog(LOG_EXPERIENCE, '取出修为', [
            '玩家' => $request->roleRow->name,
            '当前带修' => $now_d,
            '当前存修' => $now_c,
            '取出修为' => $year,
            '剩余带修' => (int)($role_attrs->experience / 1000),
            '剩余存修' => $request->roleRow->saved_experience,
        ]);
        return $connection->send(\cache_response($request, \view('Base/message.twig', [
            'request' => $request,
            'message' => '你取回了' . Helpers::getHansNumber($year) . '年的修行。',
        ])));
    }


    /**
     * 存入修为
     *
     * @param TcpConnection $connection
     * @param Request $request
     *
     * @return bool|null
     */
    public function savePost(TcpConnection $connection, Request $request)
    {
        if (!cache()->set('lock_role_exp_' . $request->roleId, 'ok', ['NX', 'EX' => 3])) {
            return $connection->send(\cache_response($request, \view('Base/message.twig', [
                'request' => $request,
                'message' => '每三秒钟只能操作一次',
            ])));
        }
        $role_attrs = Helpers::getRoleAttrsByRoleId($request->roleId);
        $hold_experience = intdiv($role_attrs->experience, 1000);
        if ($role_attrs->maxSkillLv < 180) {
            $experience = $hold_experience - 5832;
        } else {
            $experience = $hold_experience - pow($role_attrs->maxSkillLv / 10, 3);
            if ($experience > 0) {
                $experience = intval($experience);
            } else {
                $experience = 0;
            }
        }
        if ($experience < 0) {
            $experience = 0;
        }
        if (strtoupper($request->method()) !== 'POST') {
            return $connection->send(\cache_response($request, \view('Base/message.twig', [
                'request' => $request,
                'message' => Helpers::randomSentence(),
            ])));
        }
        $year = trim($request->post('year'));
        if (!is_numeric($year)) {
            return $connection->send(\cache_response($request, \view('Base/message.twig', [
                'request' => $request,
                'message' => Helpers::randomSentence(),
            ])));
        }
        $year = intval($year);
        if ($year < 1) {
            return $connection->send(\cache_response($request, \view('Base/message.twig', [
                'request' => $request,
                'message' => Helpers::randomSentence(),
            ])));
        }
        if ($year > $experience) {
            return $connection->send(\cache_response($request, \view('Base/message.twig', [
                'request' => $request,
                'message' => '你可以积蓄的修为不足' . Helpers::getHansNumber($year) . '年。',
            ])));
        }

        $locker = 'role_experience_lock_' . $request->roleId;
        $token = microtime(true) . mt_rand(111111, 999999);
        $r = lock()->set($locker, $token, ['NX', 'PX' => 300,]);
        if (!$r) {
            return $connection->send(\cache_response($request, \view('Base/message.twig', [
                'request' => $request,
                'message' => '暂时无法存修',
            ])));
        }
        /**
         * 玩家减少修为
         *
         */
        $now_d = (int)($role_attrs->experience / 1000);
        $role_attrs->experience -= $year * 1000;

        /**
         * 增加玩家存修
         *
         */
        $now_c = $request->roleRow->saved_experience;
        $request->roleRow->saved_experience += $year;

        /**
         * 保存玩家数据
         *
         */
        Helpers::setRoleAttrsByRoleId($request->roleId, $role_attrs);
        Helpers::setRoleRowByRoleId($request->roleId, $request->roleRow);
        $sql = <<<SQL
UPDATE `roles` SET `saved_experience` = `saved_experience` + $year, `experience` = $role_attrs->experience WHERE `id` = $request->roleId;
SQL;


        Helpers::execSql($sql);

        FlushRoleAttrs::Update($role_attrs, $request->roleId);
        lock()->evalSha("if redis.call('get', KEYS[1]) == ARGV[1] then
redis.call('del', KEYS[1]) end", [$locker, $token,], 1);

        loglog(LOG_EXPERIENCE, '存入修为', [
            '玩家' => $request->roleRow->name,
            '当前带修' => $now_d,
            '当前存修' => $now_c,
            '存入修为' => $year,
            '剩余带修' => (int)($role_attrs->experience / 1000),
            '剩余存修' => $request->roleRow->saved_experience,
        ]);
        return $connection->send(\cache_response($request, \view('Base/message.twig', [
            'request' => $request,
            'message' => '你共积蓄了' . Helpers::getHansNumber($year) . '年的修行。',
        ])));
    }


    /**
     * 查询存修
     *
     * @param TcpConnection $connection
     * @param Request $request
     *
     * @return bool|null
     */
    public function check(TcpConnection $connection, Request $request)
    {
        if ($request->roleRow->saved_experience > 0) {
            $experience = Helpers::getHansNumber($request->roleRow->saved_experience) . '年';
        }
        return $connection->send(\cache_response($request, \view('Map/Experience/check.twig', [
            'request' => $request,
            'experience' => $experience ?? null,
        ])));
    }
}
