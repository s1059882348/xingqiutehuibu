<?php

/**
 * Created by PhpStorm.
 * User: 苏异
 * Date: 2020/5/2
 * Time: 20:39
 */
use Phalcon\Mvc\Model\Transaction\Failed as TxFailed;
use Phalcon\Mvc\Model\Transaction\Manager as TxManager;

class Shop extends \Phalcon\Mvc\Model
{

    public $id;
    public $name;
    public $category_id;
    public $thumb;
    public $type;
    public $lon_lat;
    public $stat;
    public $created;
    public $createdby;
    public $updated;
    public $updatedby;
    public $is_show;
    public $images;
    public $phone;
    public $legal_person_name;
    public $admin_id;
    public $intro1;
    public $intro2;
    public $address;

    public function getSource()
    {
        return 'xm_shop';
    }

    static $default_lon_lat = [104.06, 30.67];//默认用户的经纬度


    //列表
    static function adminGetList($params)
    {
        $where = "stat in (1,2)";
        if ($params['keyword']) {
            $where .= " and (name like '%{$params['keyword']}%' or phone like '%{$params['keyword']}%')";
        }
        if ($params['stat']) {
            $where .= " and stat = {$params['stat']}";
        }
        $list = self::find([
            'conditions' => $where,
            'order' => 'updated desc',
            'offset' => ($params['page'] - 1) * $params['pcount'],
            'limit' => $params['pcount'],
        ])->toArray();
        $sum = self::count($where);
        $data = ['data' => $list, 'sum' => $sum];
        return $data;
    }

    //单个
    static function  adminGetOne($id)
    {
        $re = self::findFirstById($id);
        if ($re) {
            $data = $re->toArray();
        } else {
            $data = array();
        }
        return $data;
    }

    //改变状态
    static function changeStatus($ids, $status)
    {
        $list = self::find([
            'id in ({ids:array})',
            'bind' => [
                'ids' => $ids,
            ],
        ]);
        try {
            $manager = new TxManager();
            $transaction = $manager->get();
            foreach ($list as $item) {
                $item->stat = $status;
                $res = $item->save();
                if ($res === false) {
                    $transaction->rollback("操作失败");
                }
                //删除商家的同时也删除商家活动
                if($status == 3){
                    $activity = \ShopActivity::find("shop_id = {$item->id} and status < 3")->toArray();
                    if($activity){
                        $actids = array_column($activity,'id');
                        \ShopActivity::changeStatus($actids,3);
                    }
                }
            }

            $transaction->commit();
        } catch (Exception $e) {
            \AjaxOutput::error($e->getMessage(), 1);
        }
    }

    //保存
    static function adminSave($params)
    {
        try {
            $manager = new TxManager();
            $transaction = $manager->get();

            if ($params['id']) {
                $model = self::findFirst('id=' . $params['id']);
                if (!$model) {
                    $transaction->rollback("商家不存在");
                }
                $res = $model->save($params);
                if ($res === false) {
                    $transaction->rollback("保存失败");
                }
                $admin = \AdminUser::findFirst("id = {$model->admin_id}");
                if (!$admin) {
                    $transaction->rollback("商家账号不存在");
                }
                if ($admin->name != $params['username']) {
                    $check = \AdminUser::checkname($params['username']);
                    if ($check) {
                        $transaction->rollback("登录账号已被使用");
                    }
                }
                $admin->name = $params['username'];
                if ($params['password']) {
                    $pwd = md5(\AdminUser::$salt . $params['password']);
                    $admin->pwd = $pwd;
                }
                $res = $admin->save();
                if ($res === false) {
                    $transaction->rollback("保存失败");
                }

                $shop_id = $res ? $params['id'] : false;
            } else {
                $check = \AdminUser::checkname($params['name']);
                if ($check) {
                    $transaction->rollback("登录账号已被使用");
                }
                $admin = new \AdminUser();
                $admindata = [
                    'role' => \AclGroup::$default_shop_role,
                    'name' => $params['username'],
                    'pwd' => md5(\AdminUser::$salt . $params['password']),
                ];
                $res = $admin->save($admindata);
                if ($res === false) {
                    $transaction->rollback("保存失败");
                }
                $params['admin_id'] = $admin->id;
                $model = new self();
                unset($params['id']);
                $res = $model->save($params);
                if ($res === false) {
                    $transaction->rollback("保存失败");
                }

                $shop_id = $res ? $model->id : false;
            }
            $transaction->commit();
            return $shop_id;
        } catch (Exception $e) {
            \AjaxOutput::error($e->getMessage(), 1);
        }
    }

    public static function getShopList()
    {
        $list = self::find([
            'conditions' => 'stat = 1',
            'order' => 'updated desc',
        ])->toArray();
        if (!$list) {
            return [];
        } else {
            return array_column($list, 'name', 'id');
        }
    }

    //商家列表
    static function getList($params)
    {
        $columns = "s.*,(6371  * ACOS(
          COS(RADIANS({$params['lat']})) * COS(RADIANS( SUBSTRING_INDEX(s.lon_lat,',',-1) )) * COS(RADIANS( SUBSTRING_INDEX(s.lon_lat,',',1) ) - RADIANS({$params['lng']})) + SIN(RADIANS({$params['lat']})) * SIN(RADIANS( SUBSTRING_INDEX(s.lon_lat,',',-1) ))
        )) AS distance,a.id as activity_id,a.*";
        $where = "s.stat=1 and a.status=1 and a.a_status=2";
        $bind = [];
        if ($params['is_show']) {
            $where .= " and s.is_show=:is_show";
            $bind[':is_show'] = $params['is_show'];
        }
        if ($params['keyword']) {
            $where .= " and s.name like :keyword";
            $bind[':keyword'] = "%" . $params['keyword'] . "%";
        }
        if ($params['cateid']) {
            $where .= " and s.category_id = :cateid";
            $bind[':cateid'] = $params['cateid'];
        }
        $order = 'distance asc';
        $limit = ($params['page'] - 1) * $params['pcount'] . ',' . $params['pcount'];
        $sql = "SELECT {$columns} FROM xm_shop AS s LEFT JOIN xm_shop_activity AS a ON s.id = a.shop_id
WHERE {$where} ORDER BY {$order} LIMIT {$limit}";
        $list = \Func::dbFetchAll($sql, $bind);
        return self::shopListData($list);
    }

    static function shopListData($list)
    {
        $data = [];
        if ($list) {
            foreach ($list as $key => $value) {
                $data[$key]['id'] = $value['id'];
                $data[$key]['activity_id'] = $value['activity_id'];
                $data[$key]['name'] = $value['name'];
                $data[$key]['thumb'] = $value['thumb'];
                $data[$key]['type'] = $value['type'];
                if ($value['ended']) {
                    $data[$key]['end_time'] = date('Y-m-d H:i:s', $value['ended']);
                } else {
                    $data[$key]['end_time'] = '';
                }
                if ($value['distance'] < 1) {
                    $data[$key]['juli'] = round($value['distance'] * 1000, 2) . 'm';
                } else {
                    $data[$key]['juli'] = round($value['distance'], 2) . 'km';
                }
                $data[$key]['stock'] = $value['stock'];
                $data[$key]['vip_youhui'] = self::vipMaxPerfer($value);
            }
        }
        return $data;
    }

    //vip会员最高优惠
    static function vipMaxPerfer($activity)
    {
        if ($activity['rule_type'] == 1) {

            $youhui = $activity['rule_return_money'];
        } else {
            $youhui = $activity['rule_money'];
        }
        return $youhui;
    }

    //vip会员优惠(全额)
    static function vipPerfer($activity, $third_amount)
    {
        $amount = 0;
        if ($activity['rule_type'] == 1) {
            if ($third_amount >= $activity['rule_pass_money']) {
                $amount = $activity['rule_return_money'];
            } else {
                $amount = \Func::getShort($third_amount*$activity['rule_unmoney']/100,2);
            }
        }
        if ($activity['rule_type'] == 2) {
            $amount = $activity['rule_money'];
        }
        return $amount;
    }




}