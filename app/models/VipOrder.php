<?php

/**
 * Created by PhpStorm.
 * User: 苏异
 * Date: 2020/5/6
 * Time: 10:42
 */
class VipOrder extends \Phalcon\Mvc\Model
{
    public $id;
    public $userid;
    public $order_sn;
    public $payment_type;
    public $payment_amount;
    public $payment_status;
    public $payment_return;
    public $created;
    public $paymented;
    public $term;
    public $ship_id;

    public function getSource(){
        return 'xm_vip_order';
    }


    //列表
    static function adminGetList($params){
        $where = "payment_status = 2";
        if($params['userid']){
            $where .= " and userid = {$params['userid']}";
        }

        $list = self::find([
            'conditions' => $where,
            'order'=>'paymented desc',
            'offset' => ($params['page'] - 1) * $params['pcount'],
            'limit' => $params['pcount'],
        ])->toArray();
        $sum = self::count($where);
        if($list[0]['id']){
            self::handleRows($list);
        }else{
            $list = [];
        }
        $data = ['data'=>$list,'sum'=>$sum];
        return $data;
    }

    protected function handleRows(&$rows){
        $vip_term_time = Field::getDic('vip_term_time');
        for($i=0;$i<count($rows);$i++){
            //付费结束时间
            $rows[$i]['overed'] = $rows[$i]['paymented'] + $vip_term_time[$rows[$i]['term']];
            $rows[$i]['over_time'] = date('Y-m-d H:i:s',$rows[$i]['overed']);
            //周期累计优惠金额
            $where = "userid = {$rows[$i]['userid']} and status=5 and is_vip=1 and completed between {$rows[$i]['paymented']} and {$rows[$i]['overed']}";
            $amount = \ShopOrder::sum([
                'column'=>'vip_amount',
                'conditions'=>$where,
            ]);
            if($amount){
                $rows[$i]['sum_money'] = $amount;
            }else{
                $rows[$i]['sum_money'] = 0;
            }
        }
    }

}