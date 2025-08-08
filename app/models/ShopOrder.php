<?php

/**
 * Created by PhpStorm.
 * User: 苏异
 * Date: 2020/5/4
 * Time: 16:23
 */
use Phalcon\Mvc\Model\Transaction\Failed as TxFailed;
use Phalcon\Mvc\Model\Transaction\Manager as TxManager;

class ShopOrder extends \Phalcon\Mvc\Model
{

    public $id;
    public $userid;
    public $activity_id;
    public $order_sn;
    public $amount;
    public $is_vip;
    public $vip_amount;
    public $status;
    public $third_name;
    public $third_order_sn;
    public $third_amount;
    public $third_order_image;
    public $third_comment_image;
    public $created;
    public $commented;
    public $completed;
    public $point_money;
    public $reason;


    public function getSource()
    {
        return 'xm_shop_order';
    }

    static $order_status = [
        1=>'已抢单',
        2=>'待初审',
        3=>'待评价',
        4=>'待评审',
        5=>'已完成',
        6=>'已关闭',
        7=>'已取消',
    ];//订单状态

    //列表
    static function adminGetList($params){
        $columns = "o.*,s.name,m.nickname";
        $where = "o.id > 0";
        if($params['keyword']){
            $where .= " and (o.order_sn like '%{$params['keyword']}%' or s.name like '%{$params['keyword']}%' or m.nickname like '%{$params['keyword']}%')";
        }
        if($params['status']){
            $where .= " and o.status = {$params['status']}";
        }
        if($params['create_time1']){
            $create_time1 = strtotime($params['create_time1']);
            $where .= " and o.created > {$create_time1}";
        }
        if($params['create_time2']){
            $create_time2 = strtotime($params['create_time2'])+3600;
            $where .= " and o.created < {$create_time2}";
        }
        if($params['complete_time1']){
            $complete_time1 = strtotime($params['complete_time1']);
            $where .= " and o.completed > {$complete_time1}";
        }
        if($params['complete_time2']){
            $complete_time2 = strtotime($params['complete_time2']);
            $where .= " and o.created < {$complete_time2}";
        }
        $order = 'o.created desc';
        if($params['page']>0 && $params['pcount']>0){
            $limit = 'LIMIT '.($params['page']-1)*$params['pcount'].','.$params['pcount'];
        }else{
            $limit = '';
        }
        $sql = "SELECT {$columns} FROM xm_shop_order AS o LEFT JOIN xm_shop_activity AS a ON o.activity_id = a.id
LEFT JOIN xm_shop AS s ON a.shop_id = s.id LEFT JOIN xm_member AS m ON o.userid = m.userid
WHERE {$where} ORDER BY {$order} {$limit}";
        $list = \Func::dbFetchAll($sql);
        $sqlnum = "SELECT count(o.id) as num FROM xm_shop_order AS o LEFT JOIN xm_shop_activity AS a ON o.activity_id = a.id
LEFT JOIN xm_shop AS s ON a.shop_id = s.id LEFT JOIN xm_member AS m ON o.userid = m.userid
WHERE {$where}";
        $sum = \Func::dbFetchAll($sqlnum);
        $sum = $sum[0]['num'];
        self::handleRows($list);
        $data = ['data'=>$list,'sum'=>$sum];
        return $data;
    }

    protected function handleRows(&$rows){
        for($i=0;$i<count($rows);$i++){
            $rows[$i]['status_name'] = self::$order_status[$rows[$i]['status']];
            if($rows[$i]['is_vip'] == 1){
                $rows[$i]['vip_amount'] = 0;
                $rows[$i]['shangjia_fanxian'] = $rows[$i]['amount'];
            }else{
                $rows[$i]['shangjia_fanxian'] = $rows[$i]['amount']+$rows[$i]['vip_amount'];
            }
            if($rows[$i]['created']){
                $rows[$i]['create_time'] = date('Y-m-d H:i:s', $rows[$i]['created']);
            }else{
                $rows[$i]['create_time'] = '-';
            }
            if($rows[$i]['completed']){
                $rows[$i]['complete_time'] = date('Y-m-d H:i:s', $rows[$i]['completed']);
            }else{
                $rows[$i]['complete_time'] = '-';
            }
        }
    }

    //订单取消失效判定
    static function judgeOrderCancel($userid=0,$activity_id=0){
        $where = "status in (1,2,3,4)";
        $bind = [];
        if($userid){
            $where .= " and userid = {$userid}";
        }
        if($activity_id){
            $where .= " and activity_id = :activity_id:";
            $bind['activity_id'] = $activity_id;
        }
        $order = \ShopOrder::find([
            'conditions'=>$where,
            'bind'=>$bind,
        ]);
        if($order){
            $key = \Setting::$system_terrace_key;
            $setting = \Setting::getSetting($key);
            try {
                $manager = new TxManager();
                $transaction = $manager->get();

                foreach($order as $item){
                    $createdjude = (($item->created + $setting['yiqiangdan_cancel_time']*60) < time()  &&  $item->status == 1)?1:0;
                    $commentedkude = (($item->commented + $setting['wait_comment_cancel_time']*3600) < time()  &&  $item->status == 3)?1:0;
                    if($createdjude  ||  $commentedkude){
                        $activity = \ShopActivity::findFirst([
                            "id = :activity_id:",
                            'bind'=>['activity_id'=>$item->activity_id],
                        ]);
                        $activity->stock += 1;
                        $res = $activity->save();
                        if($res === false){
                            $transaction->rollback("份额返还失败");
                        }
                        $item->status = 7;
                        $res = $item->save();
                        if($res === false){
                            $transaction->rollback("操作失败");
                        }
                    }
                }

                $transaction->commit();
            } catch (Exception $e) {
                \AjaxOutput::error($e->getMessage(), 1);
            }
        }
    }

    //订单完成的后续处理
    static function finishOrder($order_id){
        //订单状态修改，用户余额增加，余额明细记录，分销记录，分销金分配
        try {
            $manager = new TxManager();
            $transaction = $manager->get();

            $order = self::findFirst("id = {$order_id}");
            $order->status = 5;
            $order->completed = time();
            $res = $order->save();
            if ($res === false) {
                $transaction->rollback("订单状态修改失败");
            }
            $member = \Member::findFirst("userid = {$order->userid}");
            $member->finance += $order->amount;
            $member->balance += $order->amount;
            $res = $member->save();
            if ($res === false) {
                $transaction->rollback("用户余额增加失败");
            }
            $data = [
                'userid'=>$order->userid,
                'type'=>1,
                'money'=>$order->amount,
                'rid'=>$order_id,
                'rtype'=>1,
                'create_time'=>date('Y-m-d H:i:s'),
            ];
            $model = new Finance();
            $res = $model->save($data);
            if ($res === false) {
                $transaction->rollback("余额明细记录失败");
            }
            $distribution = \Distribution::findFirst("userid = {$order->userid}");
            if($distribution){
                $key = \Setting::$distribution_fee_key;
                $setting = \Setting::getSetting($key);
                if($setting && $setting['is_open'] == 1){
                    if($distribution->oneagents){
                        $money = $order->vip_amount*$setting['one_level']/100;
                        $member = \Member::findFirst("userid = {$distribution->oneagents}");
                        $member->finance += $money;
                        $member->balance += $money;
                        $res = $member->save();
                        if ($res === false) {
                            $transaction->rollback("用户余额增加失败");
                        }
                        $data = [
                            'userid'=>$distribution->oneagents,
                            'type'=>1,
                            'money'=>$money,
                            'rid'=>$order_id,
                            'rtype'=>2,
                            'create_time'=>date('Y-m-d H:i:s'),
                        ];
                        $model = new Finance();
                        $res = $model->save($data);
                        if ($res === false) {
                            $transaction->rollback("余额明细记录失败");
                        }
                    }
                    if($distribution->twoagents){
                        $money = $order->vip_amount*$setting['second_level']/100;
                        $member = \Member::findFirst("userid = {$distribution->twoagents}");
                        $member->finance += $money;
                        $member->balance += $money;
                        $res = $member->save();
                        if ($res === false) {
                            $transaction->rollback("用户余额增加失败");
                        }
                        $data = [
                            'userid'=>$distribution->twoagents,
                            'type'=>1,
                            'money'=>$money,
                            'rid'=>$order_id,
                            'rtype'=>2,
                            'create_time'=>date('Y-m-d H:i:s'),
                        ];
                        $model = new Finance();
                        $res = $model->save($data);
                        if ($res === false) {
                            $transaction->rollback("余额明细记录失败");
                        }
                    }
                }
            }

            $transaction->commit();
        } catch (Exception $e) {
            \AjaxOutput::error($e->getMessage(), 1);
        }
    }

    //抢单
    static function createOrder($userid,$activity_id){
        try {
            $manager = new TxManager();
            $transaction = $manager->get();

            $activity = \ShopActivity::findFirst([
                "id = :activity_id:",
                'bind'=>['activity_id'=>$activity_id],
            ]);
            $activity->stock -= 1;
            $res = $activity->save();
            if($res === false){
                $transaction->rollback("商家活动份额减少失败");
            }
            $data = [
                'userid'=>$userid,
                'activity_id'=>$activity_id,
                'order_sn'=>\Func::orderNo(),
                'created'=>time(),
            ];
            $model = new \ShopOrder();
            $res = $model->save($data);
            if($res === false){
                $transaction->rollback("抢单失败");
            }

            $transaction->commit();
            return  $model->id;
        } catch (Exception $e) {
            \AjaxOutput::error($e->getMessage(), 1);
        }
    }

    //订单审核
    static function checkOrder($params){
        $order = \ShopOrder::findFirst([
            "id = :id:",
            'bind'=>['id'=>$params['order_id']],
        ]);
        if(!$order){
            \AjaxOutput::error('订单信息错误');
        }
        try {
            $manager = new TxManager();
            $transaction = $manager->get();

            if($params['type']==0 && $params['status']==1){
                $order->status = 3;
                $order->commented = time();
            }
            if($params['type']==0 && $params['status']==0){
                $order->status = 6;
                $order->reason = $params['reason'];
                $activity = \ShopActivity::findFirst([
                    "id = :activity_id:",
                    'bind'=>['activity_id'=>$order->activity_id],
                ]);
                $activity->stock += 1;
                $res = $activity->save();
                if($res === false){
                    $transaction->rollback("份额返还失败");
                }
            }
            if($params['type']==1 && $params['status']==0){
                $order->status = 6;
                $order->reason = $params['reason'];
                $activity = \ShopActivity::findFirst([
                    "id = :activity_id:",
                    'bind'=>['activity_id'=>$order->activity_id],
                ]);
                $activity->stock += 1;
                $res = $activity->save();
                if($res === false){
                    $transaction->rollback("份额返还失败");
                }
            }
            $res = $order->save();
            if($res === false){
                $transaction->rollback("操作失败");
            }

            $transaction->commit();
        } catch (Exception $e) {
            \AjaxOutput::error($e->getMessage(), 1);
        }
        if($params['type']==1 && $params['status']==1){
            \ShopOrder::finishOrder($order->id);
        }
    }

    //用户某天在同一个商家抢单的次数
    static function getOrderNumByShop($userid,$shop_id,$day=1){
        $where = "sa.shop_id = {$shop_id} and so.userid = {$userid} and so.is_vip=1 and so.status in (1,2,3,4,5) and to_days(now()) - to_days(so.created) = ".$day;
        $sql = "SELECT count(so.id) as num FROM xm_shop_order AS so
 LEFT JOIN xm_shop_activity AS sa ON so.activity_id = sa.id
 WHERE {$where}";
        $data = \Func::dbFetchAll($sql);
        $num=$data[0]['num']?:0;//昨天
        return $num;
    }


}