<?php
/**
 * 用户部分
 * Created by PhpStorm.
 * User: 苏异
 * Date: 2020/5/1
 * Time: 15:28
 */

namespace Controllers\Appapi;


class MemberController extends ControllerBase
{

    //微信授权登录、注册、个人中心、更新用户信息、余额明细、提现申请、会员中心、
    //开通会员和续费-下单、开通会员和续费-支付、系统配置、我的特惠圈、获取用户手机号

    //用户注册登录逻辑整理：首先调用auth，判断用户是否注册，已经注册了就返回token，前端判断；
    //没有注册，没有返回token，走注册流程和接口，然后获取手机号、绑定手机号。



    /**
     * 根据code获取openid和session_key
     */
    public function authAction()
    {
        $key = \Setting::$applet_key;
        $setting = \Setting::getSetting($key,false);
        $apiurl = 'https://api.weixin.qq.com/sns/jscode2session?appid=%s&secret=%s&js_code=%s&grant_type=authorization_code';
        $params = $this->request->getJsonRawBody(true);
        $url = sprintf($apiurl, $setting['AppID'], $setting['AppSecret'], $params['code']);
        $curl = new \Curl();
        /* @var $res {'session_key': 'fdsfs', 'expire_in': 7200, 'openid': 'fdsfds'} */
        $res = $curl->get($url);
        $opendata = json_decode($res, true);
        if (isset($opendata['errcode'])) {
            \AjaxOutput::error($opendata['errmsg']);
        }

        $member = \Member::findFirst("openid = '{$opendata['openid']}'");
        if($member){
            if($member->token){
                $this->cache->delete($member->token);
            }
            //用户已经注册，重新生成token
            $token = $this->token($opendata['openid']);
            $member->token = $token;
            $res = $member->save();
            if($res === false){
                \AjaxOutput::error('token保存失败');
            }
            $this->cache->save($token,$member->userid);
            $data = ['token'=>$token,'data'=>$opendata,'phone'=>$member->phone];
            \AjaxOutput::success($data);
        }else{
            \AjaxOutput::success(['data'=>$opendata]);
        }
    }

    /**
     * 获取用户的微信信息并注册
     */
    public function registerAction()
    {
        $key = \Setting::$applet_key;
        $setting = \Setting::getSetting($key,false);
        $params = $this->request->getJsonRawBody(true);
        require APP_PATH . $GLOBALS['config']['application']['libraryDir'] . 'AES/Decode.php';
        $userInfo = \Decrypte::decrypt($setting['AppID'], $params);
        $userInfo = json_decode($userInfo, true);
        $invite_userid = $params['invite_userid'];

        $parents = \Member::findFirst("openid = '{$userInfo['openId']}'");
        if ($parents) {
            \AjaxOutput::success(
                [
                    'data' => $parents->toArray()
                ]
            );
        }
        $this->db->begin();
        $save = [];
        $save['nickname'] = $userInfo['nickName'];
        $save['openid'] = $userInfo['openId'];
        $save['avatar'] = $userInfo['avatarUrl'];
        $save['regtime'] = time();
        $save['regip'] = \IP::getClientIP();
        $model = new \Member();
        $res = $model->save($save);
        if ($res) {
            $save['userid'] = $model->userid;
        }else{
            $this->db->rollback();
            \AjaxOutput::error('注册失败');
        }
        if($invite_userid){
            $res = \Member::invite($save['userid'],$invite_userid);
            if(!$res){
                $this->db->rollback();
                \AjaxOutput::error('分享失败');
            }
        }
        $this->db->commit();
        //注册后自动登录
        $member = \Member::findFirst("openid = '{$userInfo['openId']}'");
        $token = $this->token($userInfo['openId']);
        $member->token = $token;
        $res = $member->save();
        if($res === false){
            \AjaxOutput::error('token保存失败');
        }
        $this->cache->save($token,$member->userid);
        $data = ['token'=>$token];
        \AjaxOutput::success($data);
    }

    //个人中心
    public function personalAction(){
        $params = $this->request->getJsonRawBody(true);
        $params['token'];
        $userid = $this->getUserid($params['token']);
        $member = \Member::findFirst('userid = '.$userid);
        if(!$member){
            \AjaxOutput::error('用户不存在');
        }
        $member = $member->toArray();
        $data = [
            'userid'=>$member['userid'],
            'openid'=>$member['openid'],
            'nickname'=>$member['nickname'],
            'avatar'=>$member['avatar'],
            'finance'=>$member['finance'],
            'level'=>$member['level'],
            'meituan_name'=>$member['meituan_name'],
            'elem_name'=>$member['elem_name'],
        ];
        //佣金-分销，返现-优惠
        $sql = "SELECT sum(money) as num FROM xm_finance WHERE userid={$userid} and rtype=2";
        $list_num = \Func::dbFetchAll($sql);
        $data['brokerage']=$list_num[0]['num']?:0;
        $sql = "SELECT sum(money) as num FROM xm_finance WHERE userid={$userid} and rtype=1";
        $list_num = \Func::dbFetchAll($sql);
        $data['cash']=$list_num[0]['num']?:0;
        $obj['data'] = $data;
        \AjaxOutput::success($obj);
    }

    //更新用户信息
    public function updateMemberInfoAction(){
        $params = $this->request->getJsonRawBody(true);
        $params['token'];//登录token
        $params['nickname'];//昵称
        $params['avatar'];//头像
        $params['meituan_name'];//美团用户名
        $params['elem_name'];//饿了么用户名
        $userid = $this->getUserid($params['token']);
        $data['userid'] = $userid;
        $member = \Member::findFirst("userid = {$userid}");
        if(!$member){
            \AjaxOutput::error('用户信息错误');
        }
        if($params['nickname']){
            //昵称检查
            if (mb_strlen($params['nickname'], 'UTF8') > 10) {
                \AjaxOutput::error('昵称最多10个字');
            }
            //昵称输入验证，防止XSS注入 只允许传入汉字、字母、数字、下划线
            $match = preg_match('/^(?!_|\s\')[A-Za-z0-9_\x80-\xff\s\']+$/',$params['nickname']);
            if (!$match) {
                \AjaxOutput::error('昵称输入不符合规则');
            }
            $data['nickname'] = $params['nickname'];
        }
        if($params['avatar']){
            $data['avatar'] = $params['avatar'];
        }
        if($params['meituan_name']){
            if($member->meituan_name){
                \AjaxOutput::error('用户名只能修改一次');
            }else{
                $data['meituan_name'] = $params['meituan_name'];
            }
        }
        if($params['elem_name']){
            if($member->elem_name){
                \AjaxOutput::error('用户名只能修改一次');
            }else{
                $data['elem_name'] = $params['elem_name'];
            }
        }
        $res = $member->save($data);
        if($res === false){
            \AjaxOutput::error('保存失败');
        }
        \AjaxOutput::success();
    }

    //余额明细
    public function financeAction(){
        $params = $this->request->getJsonRawBody(true);
        $params['token'];//登录token
        $userid = $this->getUserid($params['token']);
        $params['month'];//月份，格式：2020-04
        if(!$params['month']){
            \AjaxOutput::error('缺少month参数');
        }
        $params['userid'] = $userid;
        $params['month'] .= '-01';
        $list = \Finance::getList($params);
        $data = [];
        if($list){
            foreach($list as $key=>$value){
                if($value['rtype'] == 1){
                    $data[$key]['shop_name'] = $value['shop_name'];//商家名称
                }else{
                    $data[$key]['shop_name'] = '佣金';
                }
                $data[$key]['create_time'] = $value['create_time'];//时间
                if($value['type'] == 1){
                    $data[$key]['money'] = $value['money'];//金额
                }else{
                    $data[$key]['money'] = '-'.$value['money'];//金额
                }
            }
        }
        $obj['data'] = $data;
        \AjaxOutput::success($obj);
    }

    //提现申请
    public function withdrawAction(){
        $params = $this->request->getJsonRawBody(true);
        $params['token'];//登录token
        $userid = $this->getUserid($params['token']);
        $params['money'];//金额

        $key = \Setting::$withdraw_rule_key;
        $setting = \Setting::getSetting($key,false);
        if($setting['start_money']){
            if($params['money'] < $setting['start_money']){
                \AjaxOutput::error('提现金额未达到最低金额');
            }
        }
        //提现金额要整数
        if(!preg_match("/^[1-9][0-9]*$/" ,$params['money'])){
            \AjaxOutput::error('提现金额请输入整数');
        }
        $member = \Member::findFirst("userid = {$userid}");
        if(!$member){
            \AjaxOutput::error('用户信息错误');
        }
        if($params['money'] > $member->finance){
            \AjaxOutput::error('余额不足');
        }
        $key = \Setting::$vip_member_key;
        $setting2 = \Setting::getSetting($key,false);
        if($setting2['avoid_service_fee'] == 1){
            $fee = 0;//手续费
        }else{
            if($setting['service_fee_type'] == 1){
                $fee = $setting['service_fee'];//手续费
            }else{
                $fee = \Func::getShort($params['money']*$setting['service_fee_percent']/100,2);//手续费
            }
        }

        $data = [
            'userid'=>$userid,
            'amount'=>$params['money'],
            'fee'=>$fee,
            'created'=>time(),
        ];
        \Withdraw::add($data);
        \AjaxOutput::success(['error_msg'=>'提交成功']);
    }

    //会员中心
    public function memberShipAction(){
        $params = $this->request->getJsonRawBody(true);
        $params['token'];//登录token
        $userid = $this->getUserid($params['token']);
        $params['page'] = (int)$params['page']?:1;//页码
        $params['pcount'] = intval($params['pcount'])?:10;//页数
        $member = \Member::findFirst(["userid = :userid:",'bind'=>['userid'=>$userid]]);
        if(!$member){
            \AjaxOutput::error('用户信息错误');
        }
        $member = $member->toArray();
        $data = [
            'level'=>$member['level'],
        ];
        $shipparams = ['page'=>1,'pcount'=>100];
        $shiplist = \MemberShip::adminGetList($shipparams);
        $data['ship_list'] = $shiplist['data'];
        if($member['level'] == 2){
            if($member['vip_ended']){
                $data['vip_end_time'] = date('Y-m-d H:i:s',$member['vip_ended']);
            }else{
                $data['vip_end_time'] = '';
            }
            $where = "o.userid = :userid and o.status = 5 and o.is_vip=1";
            $bind = [':userid'=>$userid];
            $order = 'o.created desc';
            $limit = ($params['page']-1)*$params['pcount'].','.$params['pcount'];
            $sql = "SELECT o.* FROM xm_shop_order AS o LEFT JOIN xm_shop_activity AS a ON o.activity_id = a.id LEFT JOIN xm_shop AS s ON a.shop_id = s.id WHERE {$where} ORDER BY {$order} LIMIT {$limit};";
            $list = \Func::dbFetchAll($sql,$bind);
            $order_data = [];
            if($list){
                foreach($list as $key=>$value){
                    $order_data[$key]['complet_time'] = date('Y-m-d H:i:s',$value['completed']);
                    $order_data[$key]['vip_amount'] = $value['vip_amount'];
                }
            }
            $data['list']=$order_data;
            $sql = "SELECT sum(o.vip_amount) as num FROM xm_shop_order AS o WHERE {$where}";
            $list_num = \Func::dbFetchAll($sql,$bind);
            $data['all_vip_amount']=$list_num[0]['num']?:0;
        }

        $obj['data'] = $data;
        \AjaxOutput::success($obj);
    }


    //开通会员和续费-下单
    public function addVipAction(){
        $params = $this->request->getJsonRawBody(true);
        $params['token'];//登录token
        $userid = $this->getUserid($params['token']);
        $params['ship_id'];//权益周期id
        $ship = \MemberShip::findFirst(["id = :id: and stat = 1",'bind'=>['id'=>$params['ship_id']]]);
        if(!$ship){
            \AjaxOutput::error('会员周期错误');
        }
        $data = [
            'userid'=>$userid,
            'order_sn'=>\Func::orderNo(),
            'payment_amount'=>$ship->price,
            'payment_status'=>1,
            'created'=>time(),
            'term'=>$ship->term,
            'ship_id'=>$params['ship_id'],
        ];
        $model = new \VipOrder();
        $res = $model->save($data);
        if($res === false){
            \AjaxOutput::error('下单失败');
        }
        \AjaxOutput::success(['order_id' => $model->id, 'total_amount' => $data['payment_amount']]);
    }

    //开通会员和续费-支付
    public function payAction(){
        $params = $this->request->getJsonRawBody(true);
        $params['token'];//登录token
        $userid = $this->getUserid($params['token']);
        $params['payment_type'] = $params['payment_type']?:'wechat';//支付方式
        $params['order_id'];//订单id
        if (!$params['payment_type']) {
            \AjaxOutput::error('请选择支付方式');
        }
        if (!$params['order_id']) {
            \AjaxOutput::error('订单id必填');
        }

        $order = \VipOrder::findFirst(["id = :id:",'bind'=>['id'=>$params['order_id']]]);
        //剩余支付时间
        $pay_time = 15*60;
        $mistiming = $pay_time - (TIME - $order->created);
        if ($mistiming <= 60) {
            $timeout_express = 0;
            \AjaxOutput::error('时间小于一分钟，请重新下订单');
        } else {
            $timeout_express = $mistiming - 40;
        }

        $key = \Setting::$wechat_pay_key;
        $wechat_config = \Setting::getSetting($key,false);
        require_once APP_PATH . $GLOBALS['config']['application']['libraryDir'] . 'WxPay/Wxpay.php';
        $Wxpay = new \Wxpay($wechat_config);
        $total_fee = $order->payment_amount * 100; //订单总金额，单位为分
        $Wxpay->total_fee = $total_fee;//订单的金额
        $Wxpay->out_trade_no = $order->order_sn;//订单号
        $Wxpay->body = '会员权益';//支付描述信息
        $Wxpay->time_expire = date('YmdHis', time() + $timeout_express);//订单支付的过期时间
        $Wxpay->notify_url = URL_PREFIX.'appapi/member/wxPayNotify';//异步通知URL(更改支付状态)
        $Wxpay->trade_type = "JSAPI";//交易类型
        $member = \Member::findFirst(["userid = :userid:",'bind'=>['userid'=>$userid]]);
        if(!$member){
            \AjaxOutput::error('用户信息错误');
        }
        $member = $member->toArray();
        $params['openid'] = $member['openid'];
        $prepay_id  = $Wxpay->getPrePayId($params);

        $data = $Wxpay->getPaySign($prepay_id);
        $obj['data'] = $data;
        \AjaxOutput::success($obj);
    }


    //微信小程序支付回调
    public function wxPayNotifyAction()
    {
        global $config;
        $url = $config['application']['cacheDir'] . "wxPayNotify.txt";
        file_put_contents($url, date('Y-m-d h:i:s', time()) . '------start----------' . PHP_EOL, FILE_APPEND);
        require_once APP_PATH . $GLOBALS['config']['application']['libraryDir'] . 'WxPay/WxPayHelper.php';
        require_once APP_PATH . $GLOBALS['config']['application']['libraryDir'] . 'WxPay/Wxpay.php';
        $wxPayHelper = new \WxPayHelper();
        $key = \Setting::$wechat_pay_key;
        $wx_config = \Setting::getSetting($key,false);
        $wxPay = new \Wxpay($wx_config);

        $array_data = $wxPay->verifyNotify($url);
        file_put_contents($url, date('Y-m-d h:i:s', time()) . print_r($array_data) . PHP_EOL, FILE_APPEND);
        if ($array_data && $array_data['return_code'] == 'SUCCESS') {
            $order_sn = $array_data['out_trade_no'];
            $transaction_id = $array_data['transaction_id'];
            $total_fee = (int)$array_data['total_fee'];
            file_put_contents($url, date('Y-m-d h:i:s', time()) . '------two----------transaction_id=' . $transaction_id . PHP_EOL, FILE_APPEND);
            $res = $this->afterPaySuccess($order_sn, $array_data, 'wechat');

            $return_data['return_code'] = $array_data['return_code'];
            $return_data['return_msg'] = 'OK';
            $xml_data = $wxPayHelper->arrayToXml($return_data);
            echo $xml_data;
            file_put_contents($url, date('Y-m-d h:i:s', time()) . '------end----------' . PHP_EOL, FILE_APPEND);
        } else {
            file_put_contents($url, '----------------------------------------回调验证失败-----------------------------------------' . PHP_EOL, FILE_APPEND);
        }
//        $this->view->disable();
    }

    /**
     * 支付成功后的业务处理
     * @author
     */
    private function afterPaySuccess($order_sn, $data, $payment_type)
    {
        $this->db->begin();
        //订单状态，记录回调数据，修改用户等级，修改VIP用户有效期
        $order = \VipOrder::findFirst(["order_sn = :order_sn:",'bind'=>['order_sn'=>$order_sn]]);
        if($order->payment_status != 1){
            return false;
        }
        $order->payment_type = $payment_type;
        $order->payment_status = 2;
        $order->payment_return = json_encode($data);
        $order->paymented = TIME;
        $res = $order->save();
        if($res === false){
            $this->db->rollback('订单修改失败');
        }
        $member = \Member::findFirst("userid = {$order->userid}");
        $vip_term_time = \Field::getDic('vip_term_time');
        if($member->level == 1){
            $member->level = 2;
            $member->vip_ended = TIME + $vip_term_time[$order->term];
        }else{
            $member->vip_ended += $vip_term_time[$order->term];
        }
        if(!$member->vip_started){
            $member->vip_started = TIME;//付费开始时间
        }

        $res = $member->save();
        if($res === false){
            $this->db->rollback('用户修改失败');
        }
        $this->db->commit();
    }

    //系统配置
    public function settingAction(){
        $key = \Setting::$system_terrace_key;
        $terrace = \Setting::getSetting($key,false);
        $key = \Setting::$example_image_key;
        $example_image = \Setting::getSetting($key,false);
        $data = [
            'kefu_phone'=>$terrace['kefu_phone'],
            'business_phone'=>$terrace['business_phone'],
            'yiqiangdan_cancel_time'=>$terrace['yiqiangdan_cancel_time'],
            'wait_comment_cancel_time'=>$terrace['wait_comment_cancel_time'],
        ];
        $data = array_merge($data,$example_image);
        $key = \Setting::$withdraw_rule_key;
        $withdraw = \Setting::getSetting($key,false);
        $data['start_money'] = $withdraw['start_money'];
        if($withdraw['service_fee_type'] == 1){
            $data['service_fee'] = $withdraw['service_fee'].'元';//手续费
        }else{
            $data['service_fee'] = $withdraw['service_fee_percent'].'%';//手续费
        }
        $key = \Setting::$share_info_key;
        $share_setting = \Setting::getSetting($key,false);
        $data['share_title'] = $share_setting['title'];
        $data['share_image'] = $share_setting['image'];
        $data['open_vip'] = $terrace['open_vip_process'];
        $key = \Setting::$process_key;
        $process_setting = \Setting::getSetting($key,false);
        $data['special_content'] = $process_setting['special_content'];
        $data['content'] = $process_setting['content'];
        $obj['data'] = $data;
        \AjaxOutput::success($obj);
    }

    //我的特惠圈
    public function myTehuiAction(){
        $params = $this->request->getJsonRawBody(true);
        $params['token'];//登录token
        $userid = $this->getUserid($params['token']);
        $params['page'] = intval($params['page'])?:1;//页码
        $params['pcount'] = intval($params['pcount'])?:10;//页数

        $where = "f.userid = :userid and f.rtype = 2";
        $bind = [':userid'=>$userid];
        $order = 'f.create_time desc';
        $limit = ($params['page']-1)*$params['pcount'].','.$params['pcount'];
        $sql = "SELECT f.*,m.nickname,m.avatar FROM xm_finance AS f
 LEFT JOIN xm_shop_order AS so ON so.id = f.rid
 LEFT JOIN xm_member AS m ON m.userid = so.userid
 WHERE {$where} ORDER BY {$order} LIMIT {$limit}";
        $list = \Func::dbFetchAll($sql,$bind);
        $data = [];
        if($list){
            foreach($list as $key=>$value){
                $data[$key]['avatar'] = $value['avatar'];
                $data[$key]['nickname'] = $value['nickname'];
                $data[$key]['money'] = $value['money'];
            }
        }
        $obj['data']=$data;
        //昨日收益、累积收益
        $sql = "SELECT sum(money) as num FROM xm_finance WHERE userid={$userid} and rtype=2 and to_days(now())-to_days(create_time) = 1";
        $list_num = \Func::dbFetchAll($sql);
        $obj['yesterday_income']=$list_num[0]['num']?:0;
        $sql = "SELECT sum(money) as num FROM xm_finance WHERE userid={$userid} and rtype=2";
        $list_num = \Func::dbFetchAll($sql);
        $obj['all_income']=$list_num[0]['num']?:0;
        \AjaxOutput::success($obj);
    }

    //获取用户手机号
    public function phoneAction()
    {
        $key = \Setting::$applet_key;
        $setting = \Setting::getSetting($key,false);
        $params = $this->request->getJsonRawBody(true);
        $params['token'];//登录token
        $userid = $this->getUserid($params['token']);
        require APP_PATH . $GLOBALS['config']['application']['libraryDir'] . 'AES/Decode.php';
        $userInfo = \Decrypte::decrypt($setting['AppID'], $params);
        $userInfo = json_decode($userInfo, true);

        $member = \Member::findFirst("userid = $userid");
        if (!$member) {
            \AjaxOutput::error('用户信息错误');
        }
        $member->phone = $userInfo['phoneNumber'];
        $res = $member->save();
        if($res === false){
            \AjaxOutput::error('保存失败');
        }
        \AjaxOutput::success(['phone'=>$userInfo['phoneNumber']]);
    }

//    //小程序的消息推送的token验证
//    public function verifyTokenAction(){
//        global $config;
//        $url = $config['application']['cacheDir'] . "wxToken.txt";
//        file_put_contents($url, date('Y-m-d h:i:s', time()) . print_r($_GET,true) . PHP_EOL, FILE_APPEND);
//
//        $signature = $_GET["signature"];
//        $timestamp = $_GET["timestamp"];
//        $nonce = $_GET["nonce"];
//
//        $key = \Setting::$applet_key;
//        $setting = \Setting::getSetting($key);
//        $token = $setting['Token'];
//        $tmpArr = array($token, $timestamp, $nonce);
//        sort($tmpArr, SORT_STRING);
//        $tmpStr = implode( $tmpArr );
//        $tmpStr = sha1( $tmpStr );
//
//        if ($tmpStr == $signature ) {
//            echo '';
//            \Phalcon\DI::getDefault()->get('response')->send();
//            exit;
//        } else {
//            return false;
//        }
//    }




    public function testAction(){
//        $token = '865685183602472f2a64226f27857edb';
//        $this->cache->save($token,22);
//        $userid = $this->cache->get($token);
//        var_dump($userid);exit;

//        $config = $this->getDI()->get('config');
//        $redis = new \Redis();
//        if($redis->connect($config->cache->redis->host, $config->cache->redis->port)){
//            if($config->cache->redis->auth){
//                $redis->auth($config->cache->redis->auth);
//            }
//            if($config->cache->redis->index){
//                $redis->select($config->cache->redis->index);
//            }
//
////            $this->redis = $redis;
//
//            $token = '865685183602472f2a64226f27857edb';
//            $userid = $redis->get($token);
//            var_dump($userid);exit;
////            $redis->set($token,23);
////            $userid = $redis->get($token);
////            var_dump($userid);exit;
//        }

//        $tokens = ['e77ddc5da2cd44ea8466205235a1f8d6','34ad8ba50f4e913fa551b5525f4390e4','c567169d9d07f186d28183ad7cb85016',
//            '7bc4f0b379b94371d34ddd4a1393f448','b291deeadd0c92f096e8ca8cd7026ac4'];
//        foreach($tokens as $token){
//            $this->cache->delete($token);
//        }





    }



}