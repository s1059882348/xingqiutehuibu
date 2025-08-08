<?php

/**
 * Created by PhpStorm.
 * User: 苏异
 * Date: 2020/5/14
 * Time: 17:07
 */
class WithdrawOrder extends \Phalcon\Mvc\Model
{

    public $id;
    public $userid;
    public $order_sn;
    public $payment_amount;
    public $payment_status;
    public $payment_return;
    public $created;
    public $paymented;
    public $withdraw_id;


    public function getSource()
    {
        return 'xm_withdraw_order';
    }


    //打钱
    static function daqian($withdraw){
        $data = [
            'userid'=>$withdraw['userid'],
            'order_sn'=>\Func::orderNo(),
            'payment_amount'=>$withdraw['amount'],
            'payment_status'=>1,
            'created'=>time(),
            'withdraw_id'=>$withdraw['id'],
        ];

        $model = new self();
        $res = $model->save($data);
        if($res === false){
            return false;
        }
        $member = Member::findFirst("userid = {$withdraw['userid']}");
        if(!$member){
            return false;
        }
        $result = self::enterprise($data['order_sn'],$member->openid,$withdraw['amount']*100);
        if(!$result){
            return false;
        }
        $savedata = [
            'payment_return'=>json_encode($result),
        ];
        if($result['return_code'] == 'SUCCESS'  &&  $result['result_code'] == 'SUCCESS'){
            $savedata['payment_status'] = 2;
            $savedata['paymented'] = strtotime($result['payment_time']);
            $flag = true;
        }else{
            $savedata['payment_status'] = 3;
            $flag = false;
        }
        $order = self::findFirst("id = {$model->id}");
        $order->save($savedata);
        return $flag;
    }

    //企业付款
    static function enterprise($order_sn,$openid,$amount){
        $key = \Setting::$wechat_pay_key;
        $wechat_config = \Setting::getSetting($key,false);
        require_once APP_PATH . $GLOBALS['config']['application']['libraryDir'] . 'WxPay/Wxpay.php';
        $Wxpay = new Wxpay($wechat_config);
        $params['order_sn'] = $order_sn;//订单号
        $params['openid'] = $openid;
        $params['amount'] = $amount;
        $result  = $Wxpay->enterprisePayment($params);
        return $result;
    }


}