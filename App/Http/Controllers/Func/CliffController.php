<?php

namespace App\Http\Controllers\Func;

use App\Libs\Attrs\FlushRoleAttrs;
use App\Libs\Helpers;
use Workerman\Connection\TcpConnection;
use Workerman\Protocols\Http\Request;

/**
 * 悬崖
 *
 */
class CliffController
{
    /**
     * A 悬崖底 爬崖
     *
     * @param TcpConnection $connection
     * @param Request       $request
     *
     * @return bool|null
     */
    public function aClimb(TcpConnection $connection, Request $request)
    {
        /**
         * 获取个人属性
         *
         */
        $role_attrs = Helpers::getRoleAttrsByRoleId($request->roleId);
        if ($role_attrs->mp < 100) {
            return $connection->send(\cache_response($request, \view('Base/message.twig', [
                'request' => $request,
                'message' => '你内力枯竭，运不了轻功。',
            ])));
        }

        /**
         * 获取轻功技能
         *
         */
        $sql = <<<SQL
SELECT * FROM `role_skills` WHERE `role_id` = $request->roleId AND `skill_id` = 6;
SQL;

        $role_skill = Helpers::queryFetchObject($sql);
        if (!is_object($role_skill)) {
            return $connection->send(\cache_response($request, \view('Base/message.twig', [
                'request' => $request,
                'message' => Helpers::randomSentence(),
            ])));
        }
        $role_skill->row = Helpers::getSkillRowBySkillId(6);
        if ($role_skill->lv < 60) {
            return $connection->send(\cache_response($request, \view('Base/message.twig', [
                'request' => $request,
                'message' => '四面光溜溜的崖陡如壁，你轻功不够，怎么爬也爬不上去。',
            ])));
        }
        if ($role_skill->lv >= 90) {
            return $connection->send(\cache_response($request, \view('Func/Cliff/aLookAround.twig', [
                'request' => $request,
            ])));
        }

        if (Helpers::getProbability(1, 10)) {
            $role_attrs->hp -= 100;
            $role_attrs->hp = $role_attrs->hp < 0 ? 0 : $role_attrs->hp;
            Helpers::setRoleAttrsByRoleId($request->roleId, $role_attrs);
            cache()->del('role_climb_count_' . $request->roleId);
            return $connection->send(\cache_response($request, \view('Base/messages.twig', [
                'request'  => $request,
                'messages' => [
                    '你提了一口真气，双手发劲，脚下连点，踏着悬崖上突出的石头，纵身向上攀越。',
                    '你觉得一口真气用尽，轻功渐渐不济，慌乱之中，从悬崖上跌了下来，摔了个鼻青脸肿。',
                ],
            ])));
        }

        /**
         * 减少内力
         *
         */
        $role_attrs->mp -= 100;
        $role_attrs->mp = $role_attrs->mp < 0 ? 0 : $role_attrs->mp;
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
        $upgraded = false;
        if ($experience >= $up_exp) {
            $experience -= $up_exp;
            $lv += 1;
            $role_skill->lv = $lv;
            $up_exp = Helpers::getSkillExp($role_skill);
            $upgraded = true;
        }
        $sql = <<<SQL
UPDATE `role_skills` SET `experience` = $experience, `lv` = $lv WHERE `id` = $role_skill->id;
SQL;

        Helpers::execSql($sql);
        if ($upgraded) {
            FlushRoleAttrs::fromRoleSkillByRoleId($request->roleId);
        }
        $count = cache()->incr('role_climb_count_' . $request->roleId);
        if ($count >= 10) {
            cache()->del('role_climb_count_' . $request->roleId);
            $around_url = 'Map/Index/delivery/749';
        } else {
            $around_url = 'Func/Cliff/aClimb';
        }
        return $connection->send(\cache_response($request, \view('Func/Cliff/aClimb.twig', [
            'request'    => $request,
            'lv'         => $lv,
            'percent'    => sprintf('%.1f', $experience / $up_exp * 100),
            'around_url' => $around_url,
        ])));
    }


    /**
     * B 小平台 爬崖
     *
     * @param TcpConnection $connection
     * @param Request       $request
     *
     * @return bool|null
     */
    public function bClimb(TcpConnection $connection, Request $request)
    {
        /**
         * 获取个人属性
         *
         */
        $role_attrs = Helpers::getRoleAttrsByRoleId($request->roleId);
        if ($role_attrs->mp < 100) {
            return $connection->send(\cache_response($request, \view('Func/Cliff/bFailed.twig', [
                'request' => $request,
                'message' => '你内力枯竭，运不了轻功。',
            ])));
        }

        /**
         * 获取轻功技能
         *
         */
        $sql = <<<SQL
SELECT * FROM `role_skills` WHERE `role_id` = $request->roleId AND `skill_id` = 6;
SQL;

        $role_skill = Helpers::queryFetchObject($sql);
        if (!is_object($role_skill)) {
            return $connection->send(\cache_response($request, \view('Base/message.twig', [
                'request' => $request,
                'message' => Helpers::randomSentence(),
            ])));
        }
        $role_skill->row = Helpers::getSkillRowBySkillId(6);
        if ($role_skill->lv < 90) {
            return $connection->send(\cache_response($request, \view('Func/Cliff/bFailed.twig', [
                'request' => $request,
                'message' => '四面光溜溜的崖陡如壁，你轻功不够，怎么爬也爬不上去。',
            ])));
        }
        if ($role_skill->lv >= 120) {
            return $connection->send(\cache_response($request, \view('Func/Cliff/bLookAround.twig', [
                'request' => $request,
            ])));
        }

        if (Helpers::getProbability(1, 10)) {
            $role_attrs->hp -= 100;
            $role_attrs->hp = $role_attrs->hp < 0 ? 0 : $role_attrs->hp;
            Helpers::setRoleAttrsByRoleId($request->roleId, $role_attrs);
            cache()->del('role_climb_count_' . $request->roleId);
            return $connection->send(\cache_response($request, \view('Func/Cliff/bFailed.twig', [
                'request' => $request,
                'message' => '你提了一口真气，双手发劲，脚下连点，踏着悬崖上突出的石头，纵身向上攀越。<br/>你觉得一口真气用尽，轻功渐渐不济，慌乱之中，从悬崖上跌了下来，摔了个鼻青脸肿。',
            ])));
        }

        /**
         * 减少内力
         *
         */
        $role_attrs->mp -= 100;
        $role_attrs->mp = $role_attrs->mp < 0 ? 0 : $role_attrs->mp;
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
        $upgraded = false;
        if ($experience >= $up_exp) {
            $experience -= $up_exp;
            $lv += 1;
            $role_skill->lv = $lv;
            $up_exp = Helpers::getSkillExp($role_skill);
            $upgraded = true;
        }
        $sql = <<<SQL
UPDATE `role_skills` SET `experience` = $experience, `lv` = $lv WHERE `id` = $role_skill->id;
SQL;

        Helpers::execSql($sql);
        if ($upgraded) {
            FlushRoleAttrs::fromRoleSkillByRoleId($request->roleId);
        }
        $count = cache()->incr('role_climb_count_' . $request->roleId);
        if ($count >= 10) {
            cache()->del('role_climb_count_' . $request->roleId);
            $around_url = 'Map/Index/delivery/748';
        } else {
            $around_url = 'Func/Cliff/bClimb';
        }
        return $connection->send(\cache_response($request, \view('Func/Cliff/bClimb.twig', [
            'request'    => $request,
            'lv'         => $lv,
            'percent'    => sprintf('%.1f', $experience / $up_exp * 100),
            'around_url' => $around_url,
        ])));
    }


    /**
     * C 半崖
     *
     * @param TcpConnection $connection
     * @param Request       $request
     *
     * @return bool|null
     */
    public function cClimb(TcpConnection $connection, Request $request)
    {
        /**
         * 获取个人属性
         *
         */
        $role_attrs = Helpers::getRoleAttrsByRoleId($request->roleId);
        if ($role_attrs->mp < 100) {
            return $connection->send(\cache_response($request, \view('Func/Cliff/cFailed.twig', [
                'request' => $request,
                'message' => '你内力枯竭，运不了轻功。',
            ])));
        }

        /**
         * 获取轻功技能
         *
         */
        $sql = <<<SQL
SELECT * FROM `role_skills` WHERE `role_id` = $request->roleId AND `skill_id` = 6;
SQL;

        $role_skill = Helpers::queryFetchObject($sql);
        if (!is_object($role_skill)) {
            return $connection->send(\cache_response($request, \view('Base/message.twig', [
                'request' => $request,
                'message' => Helpers::randomSentence(),
            ])));
        }
        $role_skill->row = Helpers::getSkillRowBySkillId(6);
        if ($role_skill->lv < 120) {
            return $connection->send(\cache_response($request, \view('Func/Cliff/cFailed.twig', [
                'request' => $request,
                'message' => '四面光溜溜的崖陡如壁，你轻功不够，怎么爬也爬不上去。',
            ])));
        }
        if ($role_skill->lv >= 150) {
            return $connection->send(\cache_response($request, \view('Func/Cliff/cLookAround.twig', [
                'request' => $request,
            ])));
        }

        if (Helpers::getProbability(1, 10)) {
            $role_attrs->hp -= 100;
            $role_attrs->hp = $role_attrs->hp < 0 ? 0 : $role_attrs->hp;
            Helpers::setRoleAttrsByRoleId($request->roleId, $role_attrs);
            cache()->del('role_climb_count_' . $request->roleId);
            return $connection->send(\cache_response($request, \view('Func/Cliff/cFailed.twig', [
                'request' => $request,
                'message' => '你提了一口真气，双手发劲，脚下连点，踏着悬崖上突出的石头，纵身向上攀越。<br/>你觉得一口真气用尽，轻功渐渐不济，慌乱之中，从悬崖上跌了下来，摔了个鼻青脸肿。',
            ])));
        }

        /**
         * 减少内力
         *
         */
        $role_attrs->mp -= 100;
        $role_attrs->mp = $role_attrs->mp < 0 ? 0 : $role_attrs->mp;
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
        $upgraded = false;
        if ($experience >= $up_exp) {
            $experience -= $up_exp;
            $lv += 1;
            $role_skill->lv = $lv;
            $up_exp = Helpers::getSkillExp($role_skill);
            $upgraded = true;
        }
        $sql = <<<SQL
UPDATE `role_skills` SET `experience` = $experience, `lv` = $lv WHERE `id` = $role_skill->id;
SQL;

        Helpers::execSql($sql);
        if ($upgraded) {
            FlushRoleAttrs::fromRoleSkillByRoleId($request->roleId);
        }
        $count = cache()->incr('role_climb_count_' . $request->roleId);
        if ($count >= 10) {
            cache()->del('role_climb_count_' . $request->roleId);
            $around_url = 'Map/Index/delivery/751';
        } else {
            $around_url = 'Func/Cliff/cClimb';
        }
        return $connection->send(\cache_response($request, \view('Func/Cliff/cClimb.twig', [
            'request'    => $request,
            'lv'         => $lv,
            'percent'    => sprintf('%.1f', $experience / $up_exp * 100),
            'around_url' => $around_url,
        ])));
    }


    /**
     * D 悬崖
     *
     * @param TcpConnection $connection
     * @param Request       $request
     *
     * @return bool|null
     */
    public function dClimb(TcpConnection $connection, Request $request)
    {
        /**
         * 获取个人属性
         *
         */
        $role_attrs = Helpers::getRoleAttrsByRoleId($request->roleId);
        if ($role_attrs->mp < 100) {
            return $connection->send(\cache_response($request, \view('Func/Cliff/dFailed.twig', [
                'request' => $request,
                'message' => '你内力枯竭，运不了轻功。',
            ])));
        }

        /**
         * 获取轻功技能
         *
         */
        $sql = <<<SQL
SELECT * FROM `role_skills` WHERE `role_id` = $request->roleId AND `skill_id` = 6;
SQL;

        $role_skill = Helpers::queryFetchObject($sql);
        if (!is_object($role_skill)) {
            return $connection->send(\cache_response($request, \view('Base/message.twig', [
                'request' => $request,
                'message' => Helpers::randomSentence(),
            ])));
        }
        $role_skill->row = Helpers::getSkillRowBySkillId(6);
        if ($role_skill->lv >= 150) {
            return $connection->send(\cache_response($request, \view('Func/Cliff/dLookAround.twig', [
                'request' => $request,
            ])));
        }

        if (Helpers::getProbability(1, 10)) {
            $role_attrs->hp -= 100;
            $role_attrs->hp = $role_attrs->hp < 0 ? 0 : $role_attrs->hp;
            Helpers::setRoleAttrsByRoleId($request->roleId, $role_attrs);
            cache()->del('role_climb_count_' . $request->roleId);
            return $connection->send(\cache_response($request, \view('Func/Cliff/dFailed.twig', [
                'request' => $request,
                'message' => '你提了一口真气，双手发劲，脚下连点，踏着悬崖上突出的石头，纵身向上攀越。<br/>你觉得一口真气用尽，轻功渐渐不济，慌乱之中，从悬崖上跌了下来，摔了个鼻青脸肿。',
            ])));
        }

        /**
         * 减少内力
         *
         */
        $role_attrs->mp -= 100;
        $role_attrs->mp = $role_attrs->mp < 0 ? 0 : $role_attrs->mp;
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
        $upgraded = false;
        if ($experience >= $up_exp) {
            $experience -= $up_exp;
            $lv += 1;
            $role_skill->lv = $lv;
            $up_exp = Helpers::getSkillExp($role_skill);
            $upgraded = true;
        }
        $sql = <<<SQL
UPDATE `role_skills` SET `experience` = $experience, `lv` = $lv WHERE `id` = $role_skill->id;
SQL;

        Helpers::execSql($sql);
        if ($upgraded) {
            FlushRoleAttrs::fromRoleSkillByRoleId($request->roleId);
        }
        $count = cache()->incr('role_climb_count_' . $request->roleId);
        if ($count >= 10) {
            cache()->del('role_climb_count_' . $request->roleId);
            $around_url = 'Map/Index/delivery/751';
        } else {
            $around_url = 'Func/Cliff/cClimb';
        }
        return $connection->send(\cache_response($request, \view('Func/Cliff/dClimb.twig', [
            'request'    => $request,
            'lv'         => $lv,
            'percent'    => sprintf('%.1f', $experience / $up_exp * 100),
            'around_url' => $around_url,
        ])));
    }


    /**
     * B 下崖
     *
     * @param TcpConnection $connection
     * @param Request       $request
     *
     * @return bool|null
     */
    public function bDown(TcpConnection $connection, Request $request)
    {
        return $connection->send(\cache_response($request, \view('Func/Cliff/bDown.twig', [
            'request' => $request,
        ])));
    }


    /**
     * C 下崖
     *
     * @param TcpConnection $connection
     * @param Request       $request
     *
     * @return bool|null
     */
    public function cDown(TcpConnection $connection, Request $request)
    {
        return $connection->send(\cache_response($request, \view('Func/Cliff/cDown.twig', [
            'request' => $request,
        ])));
    }


    /**
     * D 下崖
     *
     * @param TcpConnection $connection
     * @param Request       $request
     *
     * @return bool|null
     */
    public function dDown(TcpConnection $connection, Request $request)
    {
        return $connection->send(\cache_response($request, \view('Func/Cliff/dDown.twig', [
            'request' => $request,
        ])));
    }


    /**
     * E 下崖
     *
     * @param TcpConnection $connection
     * @param Request       $request
     *
     * @return bool|null
     */
    public function eDown(TcpConnection $connection, Request $request)
    {
        return $connection->send(\cache_response($request, \view('Func/Cliff/eDown.twig', [
            'request' => $request,
        ])));
    }
}
