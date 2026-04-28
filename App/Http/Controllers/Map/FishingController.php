<?php

namespace App\Http\Controllers\Map;

use App\Libs\Helpers;
use Workerman\Connection\TcpConnection;
use Workerman\Protocols\Http\Request;

/**
 * 钓鱼
 *
 */
class FishingController
{
    /**
     * 钓鱼首页
     *
     * @param TcpConnection $connection
     * @param Request       $request
     *
     * @return bool|null
     */
    public function index(TcpConnection $connection, Request $request)
    {
        $role_attrs = Helpers::getRoleAttrsByRoleId($request->roleId);
        if ($role_attrs->weaponThingId != 29) {
            return $connection->send(\cache_response($request, \view('Base/message.twig', [
                'request' => $request,
                'message' => '你没有携带鱼竿，不能钓鱼，你可以到西边的商店里购买一根鱼竿。',
            ])));
        }
        if ($role_attrs->weaponDurability < 1) {
            return $connection->send(\cache_response($request, \view('Base/message.twig', [
                'request' => $request,
                'message' => '你的鱼竿已经损坏，不能钓鱼，你可以修理或者到西边的商店里购买一根鱼竿。',
            ])));
        }

        return $connection->send(\cache_response($request, \view('Map/Fishing/index.twig', [
            'request' => $request,
        ])));
    }


    /**
     * 开始钓鱼
     *
     * @param TcpConnection $connection
     * @param Request       $request
     *
     * @return bool|null
     */
    public function start(TcpConnection $connection, Request $request)
    {
        $role_attrs = Helpers::getRoleAttrsByRoleId($request->roleId);
        if ($role_attrs->weaponThingId != 29) {
            return $connection->send(\cache_response($request, \view('Base/message.twig', [
                'request' => $request,
                'message' => '你没有携带鱼竿，不能钓鱼，你可以到西边的商店里购买一根鱼竿。',
            ])));
        }
        if ($role_attrs->weaponDurability < 1) {
            return $connection->send(\cache_response($request, \view('Base/message.twig', [
                'request' => $request,
                'message' => '你的鱼竿已经损坏，不能钓鱼，你可以修理或者到西边的商店里购买一根鱼竿。',
            ])));
        }

        $role_attrs->startFishingTimestamp = time();
        Helpers::setRoleAttrsByRoleId($request->roleId, $role_attrs);
        return $this->view($connection, $request);
    }


    /**
     * 空钩
     *
     * @var array|string[]
     */
    public static array $kong = [
        '你猛的一提杆，发现什么也没钓到。',
        '你猛的一提杆，钓到了一条鳄鱼，吓了你一大跳。',
    ];

    /**
     * 可爱三件套
     *
     * @var array|string[]
     */
    public static array $san = [
        '你猛的一提杆，钓到了一个红肚兜，真晦气。',
        '你猛的一提杆，钓到了一个破草帽，真晦气。',
        '你猛的一提杆，钓到了一个猪头，真晦气。',
    ];

    /**
     * 普通鱼
     *
     * @var array|string[]
     */
    public static array $pu = [
        '你猛的一提杆，钓到了一条草鱼，卖给鱼贩子得到了$M。',
        '你猛的一提杆，钓到了一条鲶鱼，卖给鱼贩子得到了$M。',
        '你猛的一提杆，钓到了一条鲢鱼，卖给鱼贩子得到了$M。',
        '你猛的一提杆，钓到了一条鲤鱼，卖给鱼贩子得到了$M。',
        '你猛的一提杆，钓到了一条青鱼，卖给鱼贩子得到了$M。',
        '你猛的一提杆，钓到了一条鳊鱼，卖给鱼贩子得到了$M。',
        '你猛的一提杆，钓到了一条鲈鱼，卖给鱼贩子得到了$M。',
    ];

    /**
     * 鲤鱼
     *
     * @var array|string[]
     */
    public static array $li = [
        '你猛的一提杆，钓到了一条红色大鲤鱼，卖给鱼贩子得到了$M。',
    ];

    /**
     * 秘籍
     *
     * @var array|string[]
     */
    public static array $mi = [
        '你猛的一提杆，钓到了一本传说中高级剑术。', // 202
        '你猛的一提杆，钓到了一本传说中的刀法精要外篇。', // 239
        '你猛的一提杆，钓到了一本传说中的拆招卸力之术。', // 195
        '你猛的一提杆，钓到了一本传说中的石板。', // 198
        '你猛的一提杆，钓到了一本传说中的武穆遗书。', // 211
        '你猛的一提杆，钓到了一本传说中的踏雪无痕。', // 208
    ];

    public static array $miThing = [202, 239, 195, 198, 211, 208];

    /**
     * 荷包
     *
     * @var array|string[]
     */
    public static array $he = [
        '你猛的一提杆，钓到了一个荷包，打开后发现里面有$M。',
    ];


    /**
     * 查看钓鱼结果
     *
     * @param TcpConnection $connection
     * @param Request       $request
     * @param int           $is_fuck
     *
     * @return bool|null
     */
    public function view(TcpConnection $connection, Request $request, int $is_fuck = 0)
    {
        $role_attrs = Helpers::getRoleAttrsByRoleId($request->roleId);
        if ($role_attrs->weaponThingId != 29) {
            return $connection->send(\cache_response($request, \view('Base/message.twig', [
                'request' => $request,
                'message' => '你没有携带鱼竿，不能钓鱼，你可以到西边的商店里购买一根鱼竿。',
            ])));
        }
        if ($role_attrs->weaponDurability < 1) {
            return $connection->send(\cache_response($request, \view('Base/message.twig', [
                'request' => $request,
                'message' => '你的鱼竿已经损坏，不能钓鱼，你可以修理或者到西边的商店里购买一根鱼竿。',
            ])));
        }

        $messages = [];

        if (time() - $role_attrs->startFishingTimestamp >= 12) {
            if ($is_fuck) {
                $experience = mt_rand(1, 4);
                $qianneng = 1;
                $messages[] = '你得到了' . Helpers::getHansExperience($experience) . '修行，' . Helpers::getHansNumber($qianneng) . '点潜能。';

                $role_attrs->experience += $experience;

                if ($role_attrs->qianneng < $role_attrs->maxQianneng) {
                    $role_attrs->qianneng += $qianneng;
                } else {
                    $messages[] = '你的潜能已经满了！';
                }

                Helpers::setRoleAttrsByRoleId($request->roleId, $role_attrs);
                $message = self::$kong[array_rand(self::$kong)];
                return $connection->send(\cache_response($request, \view('Map/Fishing/result.twig', [
                    'request'  => $request,
                    'message'  => $message,
                    'messages' => $messages,
                ])));
            } else {
                $message = '水面风平浪静，浮漂也慢慢没了动静，鱼儿似乎已经把鱼饵吃光了。';
                return $connection->send(\cache_response($request, \view('Map/Fishing/view.twig', [
                    'request'  => $request,
                    'messages' => $messages,
                    'message'  => $message,
                ])));
            }
        } elseif (time() - $role_attrs->startFishingTimestamp >= 10) {
            if ($is_fuck) {
                $status = mt_rand(1, 10000);
                if ($status < 1001) {
                    $experience = mt_rand(1, 4);
                    $qianneng = 1;
                    $message = self::$kong[array_rand(self::$kong)];
                } elseif ($status < 2001) {
                    $experience = mt_rand(4, 10);
                    $qianneng = 1;
                    $role_attrs->weaponDurability -= 1;
                    $message = self::$san[array_rand(self::$san)];
                } elseif ($status < 9901) {
                    $money = mt_rand(1, 15);
                    $sql = <<<SQL
SELECT `id` FROM `role_things` WHERE `role_id` = $request->roleId AND `thing_id` = 213;
SQL;

                    $role_thing = Helpers::queryFetchObject($sql);
                    if ($role_thing) {
                        $sql = <<<SQL
UPDATE `role_things` SET `number` = `number` + $money WHERE `id` = $role_thing->id;
SQL;

                    } else {
                        $sql = <<<SQL
INSERT INTO `role_things` (`role_id`, `thing_id`, `number`) VALUES ($request->roleId, 213, $money);
SQL;

                    }

                    Helpers::execSql($sql);


                    $experience = mt_rand(20, 50);
                    $qianneng = intdiv($experience, 20);
                    $role_attrs->weaponDurability -= 1;
                    $message = preg_replace('/\$M/', Helpers::getHansMoney($money), self::$pu[array_rand(self::$pu)]);
                } elseif ($status < 9903) {
                    $mi = array_rand(self::$mi);
                    $mi_thing_id = self::$miThing[$mi];
                    $sql = <<<SQL
INSERT INTO `role_things` (`role_id`, `thing_id`, `number`) VALUES ($request->roleId, $mi_thing_id, 1);
SQL;


                    Helpers::execSql($sql);

                    $experience = mt_rand(12, 20);
                    $qianneng = 1;
                    $role_attrs->weaponDurability -= 1;
                    $message = self::$mi[$mi];
                } elseif ($status < 9951) {
                    $money = mt_rand(30, 100);
                    $sql = <<<SQL
SELECT `id` FROM `role_things` WHERE `role_id` = $request->roleId AND `thing_id` = 213;
SQL;

                    $role_thing = Helpers::queryFetchObject($sql);
                    if ($role_thing) {
                        $sql = <<<SQL
UPDATE `role_things` SET `number` = `number` + $money WHERE `id` = $role_thing->id;
SQL;

                    } else {
                        $sql = <<<SQL
INSERT INTO `role_things` (`role_id`, `thing_id`, `number`) VALUES ($request->roleId, 213, $money);
SQL;

                    }

                    Helpers::execSql($sql);

                    $experience = mt_rand(100, 200);
                    $qianneng = intdiv($experience, 20);
                    $role_attrs->weaponDurability -= 1;
                    $message = preg_replace('/\$M/', Helpers::getHansMoney($money), self::$li[array_rand(self::$li)]);
                } else {
                    $money = mt_rand(2000, 8000);
                    $sql = <<<SQL
SELECT `id` FROM `role_things` WHERE `role_id` = $request->roleId AND `thing_id` = 213;
SQL;

                    $role_thing = Helpers::queryFetchObject($sql);
                    if ($role_thing) {
                        $sql = <<<SQL
UPDATE `role_things` SET `number` = `number` + $money WHERE `id` = $role_thing->id;
SQL;

                    } else {
                        $sql = <<<SQL
INSERT INTO `role_things` (`role_id`, `thing_id`, `number`) VALUES ($request->roleId, 213, $money);
SQL;

                    }

                    Helpers::execSql($sql);

                    $experience = mt_rand(12, 20);
                    $qianneng = 1;
                    $role_attrs->weaponDurability -= 1;
                    $message = preg_replace('/\$M/', Helpers::getHansMoney($money), self::$he[array_rand(self::$he)]);
                }
                $messages[] = '你得到了' . Helpers::getHansExperience($experience) . '修行，' . Helpers::getHansNumber($qianneng) . '点潜能。';


                $role_attrs->experience += $experience;

                if ($role_attrs->qianneng < $role_attrs->maxQianneng) {
                    $role_attrs->qianneng += $qianneng;
                } else {
                    $messages[] = '你的潜能已经满了！';
                }

                Helpers::setRoleAttrsByRoleId($request->roleId, $role_attrs);
                return $connection->send(\cache_response($request, \view('Map/Fishing/result.twig', [
                    'request'  => $request,
                    'message'  => $message,
                    'messages' => $messages,
                ])));
            } else {
                $message = '湖面水花四溅，浮漂一阵剧烈晃动，好像有鱼儿在咬钩。';
                return $connection->send(\cache_response($request, \view('Map/Fishing/view.twig', [
                    'request'  => $request,
                    'messages' => $messages,
                    'message'  => $message,
                ])));
            }
        } elseif (time() - $role_attrs->startFishingTimestamp >= 7) {
            if ($is_fuck) {
                $status = mt_rand(1, 10000);
                if ($status < 1501) {
                    $experience = mt_rand(1, 4);
                    $qianneng = 1;
                    $message = self::$kong[array_rand(self::$kong)];
                } elseif ($status < 2901) {
                    $experience = mt_rand(4, 10);
                    $qianneng = 1;
                    $role_attrs->weaponDurability -= 1;
                    $message = self::$san[array_rand(self::$san)];
                } elseif ($status < 9901) {
                    $money = mt_rand(1, 15);
                    $sql = <<<SQL
SELECT `id` FROM `role_things` WHERE `role_id` = $request->roleId AND `thing_id` = 213;
SQL;

                    $role_thing = Helpers::queryFetchObject($sql);
                    if ($role_thing) {
                        $sql = <<<SQL
UPDATE `role_things` SET `number` = `number` + $money WHERE `id` = $role_thing->id;
SQL;

                    } else {
                        $sql = <<<SQL
INSERT INTO `role_things` (`role_id`, `thing_id`, `number`) VALUES ($request->roleId, 213, $money);
SQL;

                    }

                    Helpers::execSql($sql);


                    $experience = mt_rand(20, 50);
                    $qianneng = intdiv($experience, 20);
                    $role_attrs->weaponDurability -= 1;
                    $message = preg_replace('/\$M/', Helpers::getHansMoney($money), self::$pu[array_rand(self::$pu)]);
                } elseif ($status < 9903) {
                    $mi = array_rand(self::$mi);
                    $mi_thing_id = self::$miThing[$mi];
                    $sql = <<<SQL
INSERT INTO `role_things` (`role_id`, `thing_id`, `number`) VALUES ($request->roleId, $mi_thing_id, 1);
SQL;


                    Helpers::execSql($sql);

                    $experience = mt_rand(12, 20);
                    $qianneng = 1;
                    $role_attrs->weaponDurability -= 1;
                    $message = self::$mi[$mi];
                } elseif ($status < 9951) {
                    $money = mt_rand(30, 100);
                    $sql = <<<SQL
SELECT `id` FROM `role_things` WHERE `role_id` = $request->roleId AND `thing_id` = 213;
SQL;

                    $role_thing = Helpers::queryFetchObject($sql);
                    if ($role_thing) {
                        $sql = <<<SQL
UPDATE `role_things` SET `number` = `number` + $money WHERE `id` = $role_thing->id;
SQL;

                    } else {
                        $sql = <<<SQL
INSERT INTO `role_things` (`role_id`, `thing_id`, `number`) VALUES ($request->roleId, 213, $money);
SQL;

                    }

                    Helpers::execSql($sql);

                    $experience = mt_rand(100, 200);
                    $qianneng = intdiv($experience, 20);
                    $role_attrs->weaponDurability -= 1;
                    $message = preg_replace('/\$M/', Helpers::getHansMoney($money), self::$li[array_rand(self::$li)]);
                } else {
                    $money = mt_rand(2000, 8000);
                    $sql = <<<SQL
SELECT `id` FROM `role_things` WHERE `role_id` = $request->roleId AND `thing_id` = 213;
SQL;

                    $role_thing = Helpers::queryFetchObject($sql);
                    if ($role_thing) {
                        $sql = <<<SQL
UPDATE `role_things` SET `number` = `number` + $money WHERE `id` = $role_thing->id;
SQL;

                    } else {
                        $sql = <<<SQL
INSERT INTO `role_things` (`role_id`, `thing_id`, `number`) VALUES ($request->roleId, 213, $money);
SQL;

                    }

                    Helpers::execSql($sql);


                    $experience = mt_rand(12, 20);
                    $qianneng = 1;
                    $role_attrs->weaponDurability -= 1;
                    $message = preg_replace('/\$M/', Helpers::getHansMoney($money), self::$he[array_rand(self::$he)]);
                }
                $messages[] = '你得到了' . Helpers::getHansExperience($experience) . '修行，' . Helpers::getHansNumber($qianneng) . '点潜能。';

                $role_attrs->experience += $experience;

                if ($role_attrs->qianneng < $role_attrs->maxQianneng) {
                    $role_attrs->qianneng += $qianneng;
                } else {
                    $messages[] = '你的潜能已经满了！';
                }
                Helpers::setRoleAttrsByRoleId($request->roleId, $role_attrs);
                return $connection->send(\cache_response($request, \view('Map/Fishing/result.twig', [
                    'request'  => $request,
                    'message'  => $message,
                    'messages' => $messages,
                ])));
            } else {
                $message = '水面繁星点点，浮漂时上时下，好像有很多鱼儿在咬钩。';
                return $connection->send(\cache_response($request, \view('Map/Fishing/view.twig', [
                    'request'  => $request,
                    'messages' => $messages,
                    'message'  => $message,
                ])));
            }


        } elseif (time() - $role_attrs->startFishingTimestamp >= 4) {
            if ($is_fuck) {
                $status = mt_rand(1, 10000);
                if ($status < 4001) {
                    $experience = mt_rand(1, 4);
                    $qianneng = 1;
                    $message = self::$kong[array_rand(self::$kong)];
                } elseif ($status < 6901) {
                    $experience = mt_rand(4, 10);
                    $qianneng = 1;
                    $role_attrs->weaponDurability -= 1;
                    $message = self::$san[array_rand(self::$san)];
                } elseif ($status < 9901) {
                    $money = mt_rand(1, 15);
                    $sql = <<<SQL
SELECT `id` FROM `role_things` WHERE `role_id` = $request->roleId AND `thing_id` = 213;
SQL;

                    $role_thing = Helpers::queryFetchObject($sql);
                    if ($role_thing) {
                        $sql = <<<SQL
UPDATE `role_things` SET `number` = `number` + $money WHERE `id` = $role_thing->id;
SQL;

                    } else {
                        $sql = <<<SQL
INSERT INTO `role_things` (`role_id`, `thing_id`, `number`) VALUES ($request->roleId, 213, $money);
SQL;

                    }

                    Helpers::execSql($sql);


                    $experience = mt_rand(20, 50);
                    $qianneng = intdiv($experience, 20);
                    $role_attrs->weaponDurability -= 1;
                    $message = preg_replace('/\$M/', Helpers::getHansMoney($money), self::$pu[array_rand(self::$pu)]);
                } elseif ($status < 9903) {
                    $mi = array_rand(self::$mi);
                    $mi_thing_id = self::$miThing[$mi];
                    $sql = <<<SQL
INSERT INTO `role_things` (`role_id`, `thing_id`, `number`) VALUES ($request->roleId, $mi_thing_id, 1);
SQL;


                    Helpers::execSql($sql);

                    $experience = mt_rand(12, 20);
                    $qianneng = 1;
                    $role_attrs->weaponDurability -= 1;
                    $message = self::$mi[$mi];
                } elseif ($status < 9951) {
                    $money = mt_rand(30, 100);
                    $sql = <<<SQL
SELECT `id` FROM `role_things` WHERE `role_id` = $request->roleId AND `thing_id` = 213;
SQL;

                    $role_thing = Helpers::queryFetchObject($sql);
                    if ($role_thing) {
                        $sql = <<<SQL
UPDATE `role_things` SET `number` = `number` + $money WHERE `id` = $role_thing->id;
SQL;

                    } else {
                        $sql = <<<SQL
INSERT INTO `role_things` (`role_id`, `thing_id`, `number`) VALUES ($request->roleId, 213, $money);
SQL;

                    }

                    Helpers::execSql($sql);

                    $experience = mt_rand(100, 200);
                    $qianneng = intdiv($experience, 20);
                    $role_attrs->weaponDurability -= 1;
                    $message = preg_replace('/\$M/', Helpers::getHansMoney($money), self::$li[array_rand(self::$li)]);
                } else {
                    $money = mt_rand(2000, 8000);
                    $sql = <<<SQL
SELECT `id` FROM `role_things` WHERE `role_id` = $request->roleId AND `thing_id` = 213;
SQL;

                    $role_thing = Helpers::queryFetchObject($sql);
                    if ($role_thing) {
                        $sql = <<<SQL
UPDATE `role_things` SET `number` = `number` + $money WHERE `id` = $role_thing->id;
SQL;

                    } else {
                        $sql = <<<SQL
INSERT INTO `role_things` (`role_id`, `thing_id`, `number`) VALUES ($request->roleId, 213, $money);
SQL;

                    }

                    Helpers::execSql($sql);


                    $experience = mt_rand(12, 20);
                    $qianneng = 1;
                    $role_attrs->weaponDurability -= 1;
                    $message = preg_replace('/\$M/', Helpers::getHansMoney($money), self::$he[array_rand(self::$he)]);
                }
                $messages[] = '你得到了' . Helpers::getHansExperience($experience) . '修行，' . Helpers::getHansNumber($qianneng) . '点潜能。';

                $role_attrs->experience += $experience;

                if ($role_attrs->qianneng < $role_attrs->maxQianneng) {
                    $role_attrs->qianneng += $qianneng;
                } else {
                    $messages[] = '你的潜能已经满了！';
                }
                Helpers::setRoleAttrsByRoleId($request->roleId, $role_attrs);
                return $connection->send(\cache_response($request, \view('Map/Fishing/result.twig', [
                    'request'  => $request,
                    'message'  => $message,
                    'messages' => $messages,
                ])));
            } else {
                $message = '湖面微波荡漾，浮漂轻轻晃动，好像有鱼儿在咬钩。';
                return $connection->send(\cache_response($request, \view('Map/Fishing/view.twig', [
                    'request'  => $request,
                    'messages' => $messages,
                    'message'  => $message,
                ])));
            }
        } else {
            if ($is_fuck) {
                $status = mt_rand(0, 1);
                if ($status === 0) {
                    $experience = mt_rand(1, 4);
                    $message = self::$kong[array_rand(self::$kong)];
                } else {
                    $experience = mt_rand(4, 10);
                    $role_attrs->weaponDurability -= 1;
                    $message = self::$san[array_rand(self::$san)];
                }
//                $qianneng = 1;
//                $messages[] = '你得到了' . Helpers::getHansExperience($experience) . '修行，' . Helpers::getHansNumber($qianneng) . '点潜能。';
                $qianneng = 0;
                $messages[] = '你得到了' . Helpers::getHansExperience($experience) . '修行。';


                $role_attrs->experience += $experience;

//                if ($role_attrs->qianneng < $role_attrs->maxQianneng) {
//                    $role_attrs->qianneng += $qianneng;
//                } else {
//                    $messages[] = '你的潜能已经满了！';
//                }
                Helpers::setRoleAttrsByRoleId($request->roleId, $role_attrs);
                return $connection->send(\cache_response($request, \view('Map/Fishing/result.twig', [
                    'request'  => $request,
                    'message'  => $message,
                    'messages' => $messages,
                ])));
            } else {
                $message = '水面波光粼粼，浮漂一动也不动，似乎没有鱼儿在咬钩。';
                return $connection->send(\cache_response($request, \view('Map/Fishing/view.twig', [
                    'request'  => $request,
                    'messages' => $messages,
                    'message'  => $message,
                ])));
            }
        }
    }
}
