<?php

namespace App\Http\Controllers\Func;

use App\Libs\Attrs\FlushRoleAttrs;
use App\Libs\Helpers;
use Workerman\Connection\TcpConnection;
use Workerman\Protocols\Http\Request;

/**
 * 练功房
 *
 */
class LiangongController
{
    /**
     * 贪
     *
     * @param TcpConnection $connection
     * @param Request       $request
     *
     * @return bool|null
     */
    public function tan(TcpConnection $connection, Request $request)
    {
        $role_attrs = Helpers::getRoleAttrsByRoleId($request->roleId);
        // if ($role_attrs->weaponRoleThingId === 0) {
        //     return $connection->send(\cache_response($request, \view('Base/message.twig', [
        //         'request' => $request,
        //         'message' => '没有武器怎么能练好基本招架呢？',
        //     ])));
        // }

        if ($role_attrs->hp < 100) {
            return $connection->send(\cache_response($request, \view('Base/message.twig', [
                'request' => $request,
                'message' => '你气血不足，面色苍白，如何继续练功？',
            ])));
        }

        $sql = <<<SQL
SELECT * FROM `role_skills` WHERE `role_id` = $request->roleId AND `skill_id` = 4;
SQL;

        $role_skill = Helpers::queryFetchObject($sql);
        if (!is_object($role_skill)) {
            return $connection->send(\cache_response($request, \view('Base/message.twig', [
                'request' => $request,
                'message' => Helpers::randomSentence(),
            ])));
        }
        $role_skill->row = Helpers::getSkillRowBySkillId(4);
        if ($role_skill->lv < 60) {
            return $connection->send(\cache_response($request, \view('Base/messages.twig', [
                'request'  => $request,
                'messages' => [
                    '黑暗中，突然耳边传来“嗤嗤”的破空之声！',
                    '原来是练功房中的机关发射出的暗器。',
                    '你根本来不及反应就被打中了，看来你的基本招架武功还不够火候，不适合在这里修炼。',
                ],
            ])));
        }
        if ($role_skill->lv >= 75) {
            return $connection->send(\cache_response($request, \view('Base/messages.twig', [
                'request'  => $request,
                'messages' => [
                    '黑暗中，突然耳边传来“嗤嗤”的破空之声！',
                    '你眼疾手快，不慌不忙地躲过了所有暗器。',
                    '转瞬间，又是一轮暗器飞射而出，你依旧漫不经心地躲过了所有暗器……',
                    '看来你的招架已有小成，这里已经不适合你修炼了。',
                ],
            ])));
        }

        if (Helpers::getProbability(1, 3)) {
            return $connection->send(\cache_response($request, \view('Func/Liangong/tanFailed.twig', [
                'request' => $request,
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
        return $connection->send(\cache_response($request, \view('Func/Liangong/tan.twig', [
            'request'    => $request,
            'role_skill' => $role_skill,
            'lv'         => $lv,
            'percent'    => sprintf('%.1f', $experience / $up_exp * 100),
        ])));
    }


    /**
     * 色
     *
     * @param TcpConnection $connection
     * @param Request       $request
     *
     * @return bool|null
     */
    public function se(TcpConnection $connection, Request $request)
    {
        $role_attrs = Helpers::getRoleAttrsByRoleId($request->roleId);
        // if ($role_attrs->weaponRoleThingId === 0) {
        //     return $connection->send(\cache_response($request, \view('Base/message.twig', [
        //         'request' => $request,
        //         'message' => '没有武器怎么能练好基本招架呢？',
        //     ])));
        // }

        if ($role_attrs->hp < 100) {
            return $connection->send(\cache_response($request, \view('Base/message.twig', [
                'request' => $request,
                'message' => '你气血不足，面色苍白，如何继续练功？',
            ])));
        }

        $sql = <<<SQL
SELECT * FROM `role_skills` WHERE `role_id` = $request->roleId AND `skill_id` = 4;
SQL;

        $role_skill = Helpers::queryFetchObject($sql);
        if (!is_object($role_skill)) {
            return $connection->send(\cache_response($request, \view('Base/message.twig', [
                'request' => $request,
                'message' => Helpers::randomSentence(),
            ])));
        }
        $role_skill->row = Helpers::getSkillRowBySkillId(4);
        if ($role_skill->lv < 75) {
            return $connection->send(\cache_response($request, \view('Base/messages.twig', [
                'request'  => $request,
                'messages' => [
                    '黑暗中，突然耳边传来“嗤嗤”的破空之声！',
                    '原来是练功房中的机关发射出的暗器。',
                    '你根本来不及反应就被打中了，看来你的基本招架武功还不够火候，不适合在这里修炼。',
                ],
            ])));
        }
        if ($role_skill->lv >= 90) {
            return $connection->send(\cache_response($request, \view('Base/messages.twig', [
                'request'  => $request,
                'messages' => [
                    '黑暗中，突然耳边传来“嗤嗤”的破空之声！',
                    '你眼疾手快，不慌不忙地躲过了所有暗器。',
                    '转瞬间，又是一轮暗器飞射而出，你依旧漫不经心地躲过了所有暗器……',
                    '看来你的招架已有小成，这里已经不适合你修炼了。',
                ],
            ])));
        }

        if (Helpers::getProbability(1, 3)) {
            return $connection->send(\cache_response($request, \view('Func/Liangong/seFailed.twig', [
                'request' => $request,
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
        return $connection->send(\cache_response($request, \view('Func/Liangong/se.twig', [
            'request'    => $request,
            'role_skill' => $role_skill,
            'lv'         => $lv,
            'percent'    => sprintf('%.1f', $experience / $up_exp * 100),
        ])));
    }


    /**
     * 妒
     *
     * @param TcpConnection $connection
     * @param Request       $request
     *
     * @return bool|null
     */
    public function du(TcpConnection $connection, Request $request)
    {
        $role_attrs = Helpers::getRoleAttrsByRoleId($request->roleId);
        // if ($role_attrs->weaponRoleThingId === 0) {
        //     return $connection->send(\cache_response($request, \view('Base/message.twig', [
        //         'request' => $request,
        //         'message' => '没有武器怎么能练好基本招架呢？',
        //     ])));
        // }

        if ($role_attrs->hp < 100) {
            return $connection->send(\cache_response($request, \view('Base/message.twig', [
                'request' => $request,
                'message' => '你气血不足，面色苍白，如何继续练功？',
            ])));
        }

        $sql = <<<SQL
SELECT * FROM `role_skills` WHERE `role_id` = $request->roleId AND `skill_id` = 4;
SQL;

        $role_skill = Helpers::queryFetchObject($sql);
        if (!is_object($role_skill)) {
            return $connection->send(\cache_response($request, \view('Base/message.twig', [
                'request' => $request,
                'message' => Helpers::randomSentence(),
            ])));
        }
        $role_skill->row = Helpers::getSkillRowBySkillId(4);
        if ($role_skill->lv < 90) {
            return $connection->send(\cache_response($request, \view('Base/messages.twig', [
                'request'  => $request,
                'messages' => [
                    '黑暗中，突然耳边传来“嗤嗤”的破空之声！',
                    '原来是练功房中的机关发射出的暗器。',
                    '你根本来不及反应就被打中了，看来你的基本招架武功还不够火候，不适合在这里修炼。',
                ],
            ])));
        }
        if ($role_skill->lv >= 105) {
            return $connection->send(\cache_response($request, \view('Base/messages.twig', [
                'request'  => $request,
                'messages' => [
                    '黑暗中，突然耳边传来“嗤嗤”的破空之声！',
                    '你眼疾手快，不慌不忙地躲过了所有暗器。',
                    '转瞬间，又是一轮暗器飞射而出，你依旧漫不经心地躲过了所有暗器……',
                    '看来你的招架已有小成，这里已经不适合你修炼了。',
                ],
            ])));
        }

        if (Helpers::getProbability(1, 3)) {
            return $connection->send(\cache_response($request, \view('Func/Liangong/duFailed.twig', [
                'request' => $request,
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
        return $connection->send(\cache_response($request, \view('Func/Liangong/du.twig', [
            'request'    => $request,
            'role_skill' => $role_skill,
            'lv'         => $lv,
            'percent'    => sprintf('%.1f', $experience / $up_exp * 100),
        ])));
    }


    /**
     * 嗔
     *
     * @param TcpConnection $connection
     * @param Request       $request
     *
     * @return bool|null
     */
    public function chen(TcpConnection $connection, Request $request)
    {
        $role_attrs = Helpers::getRoleAttrsByRoleId($request->roleId);
        // if ($role_attrs->weaponRoleThingId === 0) {
        //     return $connection->send(\cache_response($request, \view('Base/message.twig', [
        //         'request' => $request,
        //         'message' => '没有武器怎么能练好基本招架呢？',
        //     ])));
        // }

        if ($role_attrs->hp < 100) {
            return $connection->send(\cache_response($request, \view('Base/message.twig', [
                'request' => $request,
                'message' => '你气血不足，面色苍白，如何继续练功？',
            ])));
        }

        $sql = <<<SQL
SELECT * FROM `role_skills` WHERE `role_id` = $request->roleId AND `skill_id` = 4;
SQL;

        $role_skill = Helpers::queryFetchObject($sql);
        if (!is_object($role_skill)) {
            return $connection->send(\cache_response($request, \view('Base/message.twig', [
                'request' => $request,
                'message' => Helpers::randomSentence(),
            ])));
        }
        $role_skill->row = Helpers::getSkillRowBySkillId(4);
        if ($role_skill->lv < 130) {
            return $connection->send(\cache_response($request, \view('Base/messages.twig', [
                'request'  => $request,
                'messages' => [
                    '黑暗中，突然耳边传来“嗤嗤”的破空之声！',
                    '原来是练功房中的机关发射出的暗器。',
                    '你根本来不及反应就被打中了，看来你的基本招架武功还不够火候，不适合在这里修炼。',
                ],
            ])));
        }
        if ($role_skill->lv >= 150) {
            return $connection->send(\cache_response($request, \view('Base/messages.twig', [
                'request'  => $request,
                'messages' => [
                    '黑暗中，突然耳边传来“嗤嗤”的破空之声！',
                    '你眼疾手快，不慌不忙地躲过了所有暗器。',
                    '转瞬间，又是一轮暗器飞射而出，你依旧漫不经心地躲过了所有暗器……',
                    '看来你的招架已有小成，这里已经不适合你修炼了。',
                ],
            ])));
        }

        if (Helpers::getProbability(1, 3)) {
            return $connection->send(\cache_response($request, \view('Func/Liangong/chenFailed.twig', [
                'request' => $request,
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
        return $connection->send(\cache_response($request, \view('Func/Liangong/chen.twig', [
            'request'    => $request,
            'role_skill' => $role_skill,
            'lv'         => $lv,
            'percent'    => sprintf('%.1f', $experience / $up_exp * 100),
        ])));
    }


    /**
     * 欲
     *
     * @param TcpConnection $connection
     * @param Request       $request
     *
     * @return bool|null
     */
    public function yu(TcpConnection $connection, Request $request)
    {
        $role_attrs = Helpers::getRoleAttrsByRoleId($request->roleId);
        // if ($role_attrs->weaponRoleThingId === 0) {
        //     return $connection->send(\cache_response($request, \view('Base/message.twig', [
        //         'request' => $request,
        //         'message' => '没有武器怎么能练好基本招架呢？',
        //     ])));
        // }

        if ($role_attrs->hp < 100) {
            return $connection->send(\cache_response($request, \view('Base/message.twig', [
                'request' => $request,
                'message' => '你气血不足，面色苍白，如何继续练功？',
            ])));
        }

        $sql = <<<SQL
SELECT * FROM `role_skills` WHERE `role_id` = $request->roleId AND `skill_id` = 4;
SQL;

        $role_skill = Helpers::queryFetchObject($sql);
        if (!is_object($role_skill)) {
            return $connection->send(\cache_response($request, \view('Base/message.twig', [
                'request' => $request,
                'message' => Helpers::randomSentence(),
            ])));
        }
        $role_skill->row = Helpers::getSkillRowBySkillId(4);
        if ($role_skill->lv < 105) {
            return $connection->send(\cache_response($request, \view('Base/messages.twig', [
                'request'  => $request,
                'messages' => [
                    '黑暗中，突然耳边传来“嗤嗤”的破空之声！',
                    '原来是练功房中的机关发射出的暗器。',
                    '你根本来不及反应就被打中了，看来你的基本招架武功还不够火候，不适合在这里修炼。',
                ],
            ])));
        }
        if ($role_skill->lv >= 130) {
            return $connection->send(\cache_response($request, \view('Base/messages.twig', [
                'request'  => $request,
                'messages' => [
                    '黑暗中，突然耳边传来“嗤嗤”的破空之声！',
                    '你眼疾手快，不慌不忙地躲过了所有暗器。',
                    '转瞬间，又是一轮暗器飞射而出，你依旧漫不经心地躲过了所有暗器……',
                    '看来你的招架已有小成，这里已经不适合你修炼了。',
                ],
            ])));
        }

        if (Helpers::getProbability(1, 3)) {
            return $connection->send(\cache_response($request, \view('Func/Liangong/yuFailed.twig', [
                'request' => $request,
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
        return $connection->send(\cache_response($request, \view('Func/Liangong/yu.twig', [
            'request'    => $request,
            'role_skill' => $role_skill,
            'lv'         => $lv,
            'percent'    => sprintf('%.1f', $experience / $up_exp * 100),
        ])));
    }
}
