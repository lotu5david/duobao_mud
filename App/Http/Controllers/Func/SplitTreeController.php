<?php

namespace App\Http\Controllers\Func;

use App\Libs\Attrs\FlushRoleAttrs;
use App\Libs\Helpers;
use Workerman\Connection\TcpConnection;
use Workerman\Protocols\Http\Request;

/**
 * 劈树
 *
 */
class SplitTreeController
{
    /**
     * 劈 一棵小树
     *
     * @param TcpConnection $connection
     * @param Request       $request
     *
     * @return bool|null
     */
    public function splitSmallTree(TcpConnection $connection, Request $request)
    {
        $count = cache()->incr('role_split_tree_' . $request->roleId);
        if ($count > 20) {
            return $connection->send(\cache_response($request, \view('Base/message.twig', [
                'request' => $request,
                'message' => '你一声暴喝，一掌猛力向前拍出，顿时只听“咔嚓”一声巨响，小树应声而断。',
            ])));
        }
        $role_attrs = Helpers::getRoleAttrsByRoleId($request->roleId);
        if ($role_attrs->weaponKind !== 0 and $role_attrs->weaponKind !== 3) {
            return $connection->send(\cache_response($request, \view('Base/message.twig', [
                'request' => $request,
                'message' => '你拿着武器怎么能练习好基本拳脚？',
            ])));
        }

        if ($role_attrs->jingshen < 20) {
            return $connection->send(\cache_response($request, \view('Base/message.twig', [
                'request' => $request,
                'message' => '你正欲一掌劈向小树，忽觉异常疲惫，你可能需要稍作休息。',
            ])));
        }

        /**
         * 获取基本拳脚
         *
         */
        $sql = <<<SQL
SELECT * FROM `role_skills` WHERE `role_id` = $request->roleId AND `skill_id` = 5;
SQL;

        $role_skill = Helpers::queryFetchObject($sql);
        if (!is_object($role_skill)) {
            return $connection->send(\cache_response($request, \view('Base/message.twig', [
                'request' => $request,
                'message' => Helpers::randomSentence(),
            ])));
        }
        $role_skill->row = Helpers::getSkillRowBySkillId(5);
        if ($role_skill->lv < 60) {
            return $connection->send(\cache_response($request, \view('Base/message.twig', [
                'request' => $request,
                'message' => '你运足内力聚于双掌之上，猛的出掌击向小树，小树纹丝不动。你感觉你的拳脚功夫太差了，需要先找其他办法进行提升。',
            ])));
        }
        if ($role_skill->lv >= 90) {
            return $connection->send(\cache_response($request, \view('Base/message.twig', [
                'request' => $request,
                'message' => '你一声暴喝，一掌猛力向前拍出，顿时只听“咔嚓”一声巨响，小树应声而断。',
            ])));
        }

        /**
         * 减少精力
         *
         */
        $role_attrs->jingshen -= 20;
        $role_attrs->jingshen = $role_attrs->jingshen < 0 ? 0 : $role_attrs->jingshen;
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
        cache()->expire('role_split_tree_' . $request->roleId, 5);
        return $connection->send(\cache_response($request, \view('Func/SplitTree/smallTreeSucceed.twig', [
            'request' => $request,
            'lv'      => $lv,
            'percent' => sprintf('%.1f', $experience / $up_exp * 100),
        ])));
    }


    /**
     * 劈 一棵大树
     *
     * @param TcpConnection $connection
     * @param Request       $request
     *
     * @return bool|null
     */
    public function splitBigTree(TcpConnection $connection, Request $request)
    {
        $count = cache()->incr('role_split_tree_' . $request->roleId);
        if ($count > 20) {
            return $connection->send(\cache_response($request, \view('Base/message.twig', [
                'request' => $request,
                'message' => '你一声暴喝，一掌猛力向前拍出，顿时只听“咔嚓”一声巨响，大树应声而断。',
            ])));
        }
        $role_attrs = Helpers::getRoleAttrsByRoleId($request->roleId);
        if ($role_attrs->weaponKind !== 0 and $role_attrs->weaponKind !== 3) {
            return $connection->send(\cache_response($request, \view('Base/message.twig', [
                'request' => $request,
                'message' => '你拿着武器怎么能练习好基本拳脚？',
            ])));
        }

        if ($role_attrs->jingshen < 20) {
            return $connection->send(\cache_response($request, \view('Base/message.twig', [
                'request' => $request,
                'message' => '你正欲一掌劈向大树，忽觉异常疲惫，你可能需要稍作休息。',
            ])));
        }

        /**
         * 获取基本拳脚
         *
         */
        $sql = <<<SQL
SELECT * FROM `role_skills` WHERE `role_id` = $request->roleId AND `skill_id` = 5;
SQL;

        $role_skill = Helpers::queryFetchObject($sql);
        if (!is_object($role_skill)) {
            return $connection->send(\cache_response($request, \view('Base/message.twig', [
                'request' => $request,
                'message' => Helpers::randomSentence(),
            ])));
        }
        $role_skill->row = Helpers::getSkillRowBySkillId(5);
        if ($role_skill->lv < 90) {
            return $connection->send(\cache_response($request, \view('Base/message.twig', [
                'request' => $request,
                'message' => '你运足内力聚于双掌之上，猛的出掌击向大树，大树纹丝不动。你感觉你的拳脚功夫太差了，需要先找其他办法进行提升。',
            ])));
        }
        if ($role_skill->lv >= 120) {
            return $connection->send(\cache_response($request, \view('Base/message.twig', [
                'request' => $request,
                'message' => '你一声暴喝，一掌猛力向前拍出，顿时只听“咔嚓”一声巨响，大树应声而断。',
            ])));
        }

        /**
         * 减少精力
         *
         */
        $role_attrs->jingshen -= 20;
        $role_attrs->jingshen = $role_attrs->jingshen < 0 ? 0 : $role_attrs->jingshen;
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
        cache()->expire('role_split_tree_' . $request->roleId, 5);
        return $connection->send(\cache_response($request, \view('Func/SplitTree/bigTreeSucceed.twig', [
            'request' => $request,
            'lv'      => $lv,
            'percent' => sprintf('%.1f', $experience / $up_exp * 100),
        ])));
    }


    /**
     * 劈 参天古树
     *
     * @param TcpConnection $connection
     * @param Request       $request
     *
     * @return bool|null
     */
    public function splitOldTree(TcpConnection $connection, Request $request)
    {
        $count = cache()->incr('role_split_tree_' . $request->roleId);
        if ($count > 20) {
            return $connection->send(\cache_response($request, \view('Base/message.twig', [
                'request' => $request,
                'message' => '你一声暴喝，一掌猛力向前拍出，顿时只听“咔嚓”一声巨响，古树应声而断。',
            ])));
        }
        $role_attrs = Helpers::getRoleAttrsByRoleId($request->roleId);
        if ($role_attrs->weaponKind !== 0 and $role_attrs->weaponKind !== 3) {
            return $connection->send(\cache_response($request, \view('Base/message.twig', [
                'request' => $request,
                'message' => '你拿着武器怎么能练习好基本拳脚？',
            ])));
        }

        if ($role_attrs->jingshen < 20) {
            return $connection->send(\cache_response($request, \view('Base/message.twig', [
                'request' => $request,
                'message' => '你正欲一掌劈向古树，忽觉异常疲惫，你可能需要稍作休息。',
            ])));
        }

        /**
         * 获取基本拳脚
         *
         */
        $sql = <<<SQL
SELECT * FROM `role_skills` WHERE `role_id` = $request->roleId AND `skill_id` = 5;
SQL;

        $role_skill = Helpers::queryFetchObject($sql);
        if (!is_object($role_skill)) {
            return $connection->send(\cache_response($request, \view('Base/message.twig', [
                'request' => $request,
                'message' => Helpers::randomSentence(),
            ])));
        }
        $role_skill->row = Helpers::getSkillRowBySkillId(5);
        if ($role_skill->lv < 120) {
            return $connection->send(\cache_response($request, \view('Base/message.twig', [
                'request' => $request,
                'message' => '你运足内力聚于双掌之上，猛的出掌击向古树，古树纹丝不动。你感觉你的拳脚功夫太差了，需要先找其他办法进行提升。',
            ])));
        }
        if ($role_skill->lv >= 150) {
            return $connection->send(\cache_response($request, \view('Base/message.twig', [
                'request' => $request,
                'message' => '你一声暴喝，一掌猛力向前拍出，顿时只听“咔嚓”一声巨响，古树应声而断。',
            ])));
        }

        /**
         * 减少精力
         *
         */
        $role_attrs->jingshen -= 20;
        $role_attrs->jingshen = $role_attrs->jingshen < 0 ? 0 : $role_attrs->jingshen;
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
        cache()->expire('role_split_tree_' . $request->roleId, 5);
        return $connection->send(\cache_response($request, \view('Func/SplitTree/oldTreeSucceed.twig', [
            'request' => $request,
            'lv'      => $lv,
            'percent' => sprintf('%.1f', $experience / $up_exp * 100),
        ])));
    }


    /**
     * 一棵小树
     *
     * @param TcpConnection $connection
     * @param Request       $request
     *
     * @return bool|null
     */
    public function viewSmallTree(TcpConnection $connection, Request $request)
    {
        return $connection->send(\cache_response($request, \view('Func/SplitTree/smallTree.twig', [
            'request' => $request,
        ])));
    }


    /**
     * 一棵大树
     *
     * @param TcpConnection $connection
     * @param Request       $request
     *
     * @return bool|null
     */
    public function viewBigTree(TcpConnection $connection, Request $request)
    {
        return $connection->send(\cache_response($request, \view('Func/SplitTree/bigTree.twig', [
            'request' => $request,
        ])));
    }


    /**
     * 参天古树
     *
     * @param TcpConnection $connection
     * @param Request       $request
     *
     * @return bool|null
     */
    public function viewOldTree(TcpConnection $connection, Request $request)
    {
        return $connection->send(\cache_response($request, \view('Func/SplitTree/oldTree.twig', [
            'request' => $request,
        ])));
    }
}
