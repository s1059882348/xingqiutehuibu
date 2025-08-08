<?php
/**
 * 商家端
 * Created by PhpStorm.
 * User: 苏异
 * Date: 2020/5/11
 * Time: 18:18
 */

namespace Controllers\Appapi;


class ShopController extends ControllerBase
{

    //登录、退出登录、商家首页、佣金支出、审核列表、订单详情、审核、系统设置

    //登录
    public function loginAction(){
        $params = file_get_contents("php://input");
        $params = json_decode($params,true);
        $params['username'];//账号
        $params['password'];//密码
        if (!$sessionid = \AdminUser::shopLogin($params['username'], $params['password'])) {
            throw new \Exception('账号或密码错误', 1);
        }
        //验证账号角色
        $info = \AdminUser::getShopInfo($sessionid);
        if($info['role'] != \AclGroup::$default_shop_role){
            \AdminUser::shopLogout($sessionid);
            throw new \Exception('不是商家账号，无法登录', 1);
        }
        \AjaxOutput::success(['sessionid'=>$sessionid]);
    }

    //退出登录
    public function loginOutAction(){
        $params = file_get_contents("php://input");
        $params = json_decode($params,true);
        $params['sessionid'];//sessionid
        \AdminUser::shopLogout($params['sessionid']);
        \AjaxOutput::success();
    }

    //商家首页
    public function indexAction()
    {
        //商家信息（名称）、待初审订单数量、待评审订单数量
        $adminid = $this->getAdminid();
        $shop = \Shop::findFirst("admin_id = {$adminid}");
        if (!$shop) {
            \AjaxOutput::error('商家信息错误');
        }
        $data['shop_name'] = $shop->name;
        $sql = "SELECT count(so.id) as num FROM xm_shop_order AS so LEFT JOIN xm_shop_activity AS sa ON sa.id = so.activity_id
 WHERE so.status=2 and sa.shop_id={$shop->id}";
        $list_num = \Func::dbFetchAll($sql);
        $data['num1']=$list_num[0]['num']?:0;
        $sql = "SELECT count(so.id) as num FROM xm_shop_order AS so LEFT JOIN xm_shop_activity AS sa ON sa.id = so.activity_id
 WHERE so.status=4 and sa.shop_id={$shop->id}";
        $list_num = \Func::dbFetchAll($sql);
        $data['num2']=$list_num[0]['num']?:0;
        $obj['data'] = $data;
        \AjaxOutput::success($obj);
    }

    //佣金支出
    public function amountAction(){
        $params = file_get_contents("php://input");
        $params = json_decode($params,true);
        $params['month'];//月份，例如2020-04
        $params['month'] .= '-01';

        $adminid = $this->getAdminid();
        $shop = \Shop::findFirst("admin_id = {$adminid}");
        if (!$shop) {
            \AjaxOutput::error('商家信息错误');
        }
        $shop_id = $shop->id;
        $sql = "SELECT so.* FROM xm_shop_order AS so LEFT JOIN xm_shop_activity AS sa ON sa.id = so.activity_id
 WHERE sa.shop_id = {$shop_id} and so.status=5 and date_format(from_unixtime(so.completed),'%Y-%m')=date_format('".$params['month']."','%Y-%m')";
        $list = \Func::dbFetchAll($sql);
        $data = [];
        if($list){
            foreach($list as $key=>$value){
                $data[$key]['order_sn'] = $value['order_sn'];//订单号
                $data[$key]['third_name'] = $value['third_name'];//用户名
                $data[$key]['complet_time'] = date('Y-m-d H:i:s',$value['completed']);//时间
                $data[$key]['amount'] = $value['amount'];//金额
            }
        }
        $obj['list'] = $data;
        $sum_amount = array_sum(array_column($data,'amount'));
        $point_money = array_sum(array_column($data,'point_money'));
        $obj['point_money']=$point_money?:0;
        $obj['all_money']=\Func::getShort($obj['point_money']+$sum_amount,2);
        \AjaxOutput::success($obj);
    }

    //审核列表
    public function checkListAction(){
        $params = file_get_contents("php://input");
        $params = json_decode($params,true);
        $params['type'] = intval($params['type']);//0初审，1评审
        $params['currentType'] = intval($params['currentType']);//'待审核', '已审核', '已驳回'
        $params['page'] = intval($params['page'])?:1;//页码
        $params['pcount'] = intval($params['pcount'])?:100;//页数

        $adminid = $this->getAdminid();
        $shop = \Shop::findFirst("admin_id = {$adminid}");
        if (!$shop) {
            \AjaxOutput::error('商家信息错误');
        }
        $shop_id = $shop->id;
        if($params['type'] == 0){
            if($params['currentType'] == 0){
                $params['status'] = 2;
            }else if($params['currentType'] == 1){
                $params['status'] = 3;
            }else if($params['currentType'] == 2){
                $params['status'] = 6;
            }
        }
        if($params['type'] == 1){
            if($params['currentType'] == 0){
                $params['status'] = 4;
            }else if($params['currentType'] == 1){
                $params['status'] = 5;
            }else if($params['currentType'] == 2){
                $params['status'] = 6;
            }
        }
        $where = "sa.shop_id = {$shop_id} and so.status=:status";
        $bind = [':status'=>$params['status']];
        $order = 'so.created desc';
        $limit = ($params['page']-1)*$params['pcount'].','.$params['pcount'];
        if($params['status'] == 6 && $params['type']==0){
            $where.= " and so.commented = 0";
        }
        if($params['status'] == 6 && $params['type']==1){
            $where.= " and so.commented > 0";
        }
        $sql = "SELECT so.*,m.nickname,m.avatar FROM xm_shop_order AS so LEFT JOIN xm_member AS m ON m.userid = so.userid
 LEFT JOIN xm_shop_activity AS sa ON sa.id = so.activity_id
 WHERE {$where} ORDER BY {$order} LIMIT {$limit}";
        $list = \Func::dbFetchAll($sql,$bind);
        $data = [];
        if($list){
            foreach($list as $key=>$value){
                $data[$key]['third_name'] = $value['third_name'];//用户名
                $data[$key]['avatar'] = $value['avatar'];//头像
                $data[$key]['order_id'] = $value['id'];//订单id
                $data[$key]['time'] = date('Y-m-d H:i:s',$value['created']);//下单时间
            }
        }
        $obj['list'] = $data;
        \AjaxOutput::success($obj);
    }

    //订单详情
    public function orderInfoAction(){
        $params = file_get_contents("php://input");
        $params = json_decode($params,true);
        $params['order_id'];//订单id
        if(!$params['order_id']){
            \AjaxOutput::error('id必传');
        }
        $where = "so.id = :order_id";
        $bind = [':order_id'=>$params['order_id']];
        $sql = "SELECT so.*,s.type as proType FROM xm_shop_order AS so LEFT JOIN xm_shop_activity AS sa ON sa.id = so.activity_id
 LEFT JOIN xm_shop AS s ON s.id = sa.shop_id
 WHERE {$where}";
        $list = \Func::dbFetchAll($sql,$bind);
        $obj['data'] = $list[0];
        if(!is_null(json_decode($obj['data']['third_order_image'],true))){
            $data['third_order_image'] = json_decode($obj['data']['third_order_image'],true)[0];
        }
        \AjaxOutput::success($obj);
    }

    //审核
    public function checkAction(){
        $params = file_get_contents("php://input");
        $params = json_decode($params,true);
        $params['order_id'];//订单id
        $params['type'] = intval($params['type']);//0初审，1评审
        $params['status'] = intval($params['status']);//1审核通过，0审核不通过
        $params['reason'];//审核失败原因
        if(!$params['order_id']){
            \AjaxOutput::error('id必传');
        }
//        $order = \ShopOrder::findFirst([
//            "id = :id:",
//            'bind'=>['id'=>$params['order_id']],
//        ]);
//        if(!$order){
//            \AjaxOutput::error('订单信息错误');
//        }
//        $this->db->begin();
//        if($params['type']==0 && $params['status']==1){
//            $order->status = 3;
//            $order->commented = time();
//        }
//        if($params['type']==0 && $params['status']==0){
//            $order->status = 6;
//            $order->reason = $params['reason'];
//            $activity = \ShopActivity::findFirst([
//                "id = :activity_id:",
//                'bind'=>['activity_id'=>$order->activity_id],
//            ]);
//            $activity->stock += 1;
//            $res = $activity->save();
//            if($res === false){
//                $this->db->rollback('份额返还失败');
//            }
//        }
//        if($params['type']==1 && $params['status']==0){
//            $order->status = 6;
//            $order->reason = $params['reason'];
//            $activity = \ShopActivity::findFirst([
//                "id = :activity_id:",
//                'bind'=>['activity_id'=>$order->activity_id],
//            ]);
//            $activity->stock += 1;
//            $res = $activity->save();
//            if($res === false){
//                $this->db->rollback('份额返还失败');
//            }
//        }
//        $res = $order->save();
//        if($res === false){
//            $this->db->rollback('操作失败');
//        }
//        $this->db->commit();
//        if($params['type']==1 && $params['status']==1){
//            \ShopOrder::finishOrder($order->id);
//        }
        \ShopOrder::checkOrder($params);
        \AjaxOutput::success(['error_msg'=>'操作成功']);
    }

    //获取商家的管理员账号，同时判断登录状态
    private function getAdminid(){
        $params = file_get_contents("php://input");
        $params = json_decode($params,true);
        $params['sessionid'];//sessionid
        if($isLogin = \AdminUser::shopIsLogined($params['sessionid'])){
            return \AdminUser::getAdminId($params['sessionid']);
        }else{
            \AjaxOutput::error('请先登录',1001);
        }
    }

    //系统设置
    public function settingAction(){
        $key = \Setting::$system_terrace_key;
        $setting = \Setting::getSetting($key);
        if($setting){
            $kefu_phone = explode(';',$setting['kefu_phone'])[0]?:'13551272693';
        }else{
            $kefu_phone = '13551272693';
        }
        $obj['kefu_phone'] = $kefu_phone;
        \AjaxOutput::success($obj);
    }

    //后台首页
    public function homeAction(){
        //今日订单数,今日新增会员数,今日平台扣点收入,今日支出分销佣金,
        //今日付费会员收入,总计会员数,总计付费会员数，今日平台抽成
        //各类目订单占比
        $obj['num1'] = \ShopOrder::count("status = 5 and to_days(completed) = to_days(now())");
        $obj['num2'] = \Member::count("to_days(regtime) = to_days(now())");
        $obj['num3'] = \ShopOrder::sum(['column'=>'point_money', 'conditions'=>"status = 5 and to_days(completed) = to_days(now())"]);
        $obj['num4'] = \Finance::sum(['column'=>'money', 'conditions'=>"type = 1 and rtype = 2 and to_days(UNIX_TIMESTAMP(create_time)) = to_days(now())"]);
        $obj['num5'] = \VipOrder::sum(['column'=>'payment_amount','conditions'=>"payment_status=2 and to_days(paymented) = to_days(now())"]);
        $obj['num6'] = \Member::count();
        $obj['num7'] = \Member::count("level=2");
        $obj['num8'] = \ShopOrder::sum(['column'=>'vip_amount', 'conditions'=>"is_vip=0 and status = 5 and to_days(completed) = to_days(now())"]);
        if(!$obj['num3'])$obj['num3']=0;
        if(!$obj['num4'])$obj['num4']=0;
        if(!$obj['num5'])$obj['num5']=0;
        if(!$obj['num8'])$obj['num8']=0;
        if($obj['num4'] > 0){
            $obj['num4'] = 0-$obj['num4'];
        }
        $where = "so.status = 5 and c.status = 1";
        $sql = "SELECT c.id,c.name,count(so.id) as num FROM xm_category AS c LEFT JOIN xm_shop AS s ON s.category_id = c.id
 LEFT JOIN xm_shop_activity AS sa ON sa.shop_id = s.id
 LEFT JOIN xm_shop_order AS so ON so.activity_id = sa.id
 WHERE {$where} GROUP BY c.id";
        $data = \Func::dbFetchAll($sql);
        if($data){
            $nums = array_sum(array_column($data,'num'));
            foreach($data as $key=>$value){
                $data[$key]['rate'] = round(100*$value['num']/$nums);
            }
        }
        $obj['list'] = $data;
        \AjaxOutput::success($obj);
    }




}