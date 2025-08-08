<?php
/**
 * 应用管理
 */

namespace Controllers\Appapi;


class IndexController extends ControllerBase
{

//首页、搜索商家、商家列表、商家详情页、立即抢单、放弃抢单、上传订单凭证、上传评价凭证、我的订单


    //首页
    public function indexAction(){
        $params = $this->request->getJsonRawBody(true);
        $params['lng'];//经度
        $params['lat'];//纬度
        $params['page'] = intval($params['page'])?:1;//页码
        $params['pcount'] = intval($params['pcount'])?:10;//页数

        if(!$params['lng'] || !$params['lat']){
            $default_lon_lat = \Shop::$default_lon_lat;
            $params['lng'] = $default_lon_lat[0];
            $params['lat'] = $default_lon_lat[1];
        }
        $data['banner'] = \Banner::getList();
        $data['category'] = \Category::getList();
        $params['is_show'] = 1;
        $data['shop'] = \Shop::getList($params);
        $data['city_name'] = \Member::getCityName($params['lng'],$params['lat']);
        \ShopActivity::judge();

        \AjaxOutput::success($data);
    }

    //搜索商家
    public function searchShopAction(){
        $params = $this->request->getJsonRawBody(true);
        $params['keyword'];//关键词
        $params['page'] = intval($params['page'])?:1;//页码
        $params['pcount'] = intval($params['pcount'])?:10;//页数
        $params['lng'];//经度
        $params['lat'];//纬度
        if(!$params['lng'] || !$params['lat']){
            $default_lon_lat = \Shop::$default_lon_lat;
            $params['lng'] = $default_lon_lat[0];
            $params['lat'] = $default_lon_lat[1];
        }

        if(!$params['keyword']){
            \AjaxOutput::error('请输入关键词');
        }
        $obj['data'] = \Shop::getList($params);

        \AjaxOutput::success($obj);
    }

    //商家列表
    public function getShopListAction(){
        $params = $this->request->getJsonRawBody(true);
        $params['lng'];//经度
        $params['lat'];//纬度
        $params['page'] = intval($params['page'])?:1;//页码
        $params['pcount'] = intval($params['pcount'])?:10;//页数
        $params['cateid'];//商家分类id

        if(!$params['lng'] || !$params['lat']){
            $default_lon_lat = \Shop::$default_lon_lat;
            $params['lng'] = $default_lon_lat[0];
            $params['lat'] = $default_lon_lat[1];
        }
        $obj['data'] = \Shop::getList($params);
        \AjaxOutput::success($obj);
    }

    //商家详情页
    public function detailAction(){
        $params = $this->request->getJsonRawBody(true);
        $params['activity_id'];//商家活动id
        $params['token'];//用户登录token
        $userid = $this->getUseridNon($params['token']);
        $params['lng'];//经度
        $params['lat'];//纬度
        if(!$params['lng'] || !$params['lat']){
            $default_lon_lat = \Shop::$default_lon_lat;
            $params['lng'] = $default_lon_lat[0];
            $params['lat'] = $default_lon_lat[1];
        }

        if(!$params['activity_id']){
            \AjaxOutput::error('参数activity_id必传');
        }
        \ShopActivity::judge($params['activity_id']);
        $activity = \ShopActivity::findFirst([
            "id = :activity_id: and status = 1 and a_status = 2 and stock>=0",
            'bind'=>['activity_id'=>$params['activity_id']]
        ]);
        if(!$activity){
            \AjaxOutput::error('商家活动已取消');
        }
        $activity = $activity->toArray();
        $data = [
            'activity_id'=>$activity['id'],
            'end_time'=>date('Y-m-d H:i:s',$activity['ended']),
            'stock'=>$activity['stock'],
        ];
        $shop = \Shop::findFirst("id = {$activity['shop_id']} and stat=1");
        if(!$shop){
            \AjaxOutput::error('商家已下架');
        }
        $shop = $shop->toArray();
        $data['shop_id'] = $shop['id'];
        $data['name'] = $shop['name'];
        $data['thumb'] = $shop['thumb'];
        $data['type'] = $shop['type'];
        $data['content'] = $shop['intro1'];
        $data['special_content'] = $shop['intro2'];
        $data['address'] = $shop['address'];
        $data['images'] = json_decode($shop['images'],true);
        //优惠字符串
        $key = \Setting::$system_terrace_key;
        $setting = \Setting::getSetting($key,false);
        $return_money = floatval($activity['rule_return_money'])*(100-floatval($setting['platform_extraction']))/100;
        $return_money = number_format($return_money,2);
        $rule_money = floatval($activity['rule_money'])*(100-floatval($setting['platform_extraction']))/100;
        $rule_money = number_format($rule_money,2);
        $data['youhui'] = [
            'rule_type'=>$activity['rule_type'],//1满返，2直接返
            'rule_pass_money'=>$activity['rule_pass_money'],//满多少（满返）
            'rule_return_money'=>$activity['rule_return_money'],//VIP会员返多少（满返）
            'return_money'=>$return_money,//非会员返多少（满返）
            'rule_unmoney'=>100-$setting['platform_extraction'],//未满返多少百分比（满返）  应该是平台抽层后的百分比
            'rule_money'=>$activity['rule_money'],//VIP会员最高返多少（直接返）
            'fan_money'=>$rule_money,//非会员返多少（直接返）
        ];
        $ln = explode(',', $shop['lon_lat']);
        $data['juli'] = \Geo::getDest($ln[0],$ln[1], $params['lng'],$params['lat']);
        //订单状态
        $data['order_status'] = 0;
        $data['order_id'] = 0;
        $data['order_sn'] = '';
        if($userid){
            \ShopOrder::judgeOrderCancel($userid,$params['activity_id']);
            $order = \ShopOrder::findFirst([
                'conditions'=>"userid = {$userid} and activity_id = :activity_id: and status in (1,2,3,4)",
                'bind'=>['activity_id'=>$params['activity_id']],
                'order'=>'created desc',
            ]);
            if($order){
                $data['order_status'] = $order->status;
                $data['order_id'] = $order->id;
                $data['order_sn'] = $order->order_sn;
            }
        }
        $obj['data'] = $data;
        \AjaxOutput::success($obj);
    }

    //立即抢单
    public function handOrderAction(){
        $params = $this->request->getJsonRawBody(true);
        $params['activity_id'];//商家活动id
        $params['token'];//登录token
        $userid = $this->getUserid($params['token']);

        if(!$params['activity_id']){
            \AjaxOutput::error('参数activity_id必传');
        }
        $activity = \ShopActivity::findFirst([
            "id = :activity_id: and status = 1 and a_status = 2",
            'bind'=>['activity_id'=>$params['activity_id']],
        ]);
        if(!$activity){
            \AjaxOutput::error('商家活动已取消');
        }
        //商家活动份额
        if($activity->stock <= 0){
            \AjaxOutput::error('商家活动份额不足');
        }
        //已经抢单的商家活动不能多次抢单
        $order = \ShopOrder::findFirst([
            'conditions'=>"userid = {$userid} and status in (1,2)",
        ]);
        if($order){
            \AjaxOutput::error('你有未完成订单，请先完成它或者取消它');
        }
        $order = \ShopOrder::findFirst([
            'conditions'=>"userid = {$userid} and activity_id = :activity_id: and status in (1,2)",
            'bind'=>['activity_id'=>$params['activity_id']],
        ]);
        if($order){
            \AjaxOutput::error('上个订单没有完成无法抢单');
        }
        //每天每月VIP用户限量抢单、同一个商家活动同一天限制一单
        $member = \Member::getOne($userid);
        if($member  &&  $member['level']==2){
            $key = \Setting::$vip_member_key;
            $setting = \Setting::getSetting($key,false);
            $where = "userid = {$userid} and activity_id = :activity_id: and is_vip=1 and status in (1,2,3,4,5) and to_days(created) = to_days(now())";
            $num = \ShopOrder::count([$where,'bind'=>['activity_id'=>$params['activity_id']]]);
            if($num >= $setting['oneshop_limit_times']){
                \AjaxOutput::error('同一个商家活动同一天优惠次数已经用尽');
            }
            if($setting['limit_order_type'] == 1){
                $num = \ShopOrder::count("userid = {$userid} and is_vip=1 and status in (1,2,3,4,5) and to_days(created) = to_days(now())");
                if($num >= $setting['day_limit_times']){
                    \AjaxOutput::error('VIP订单今日优惠次数已经用尽');
                }
            }else{
                $num = \ShopOrder::count("userid = {$userid} and is_vip=1 and status in (1,2,3,4,5) and date_format(from_unixtime(created),'%Y-%m')=date_format(now(),'%Y-%m')");
                if($num >= $setting['month_limit_times']){
                    \AjaxOutput::error('VIP订单本月优惠次数已经用尽');
                }
            }
            //同一个商家不能同时连续三天点单
            $shop_id = $activity->shop_id;
            $num1= \ShopOrder::getOrderNumByShop($userid,$shop_id,1);//昨天
            $num2= \ShopOrder::getOrderNumByShop($userid,$shop_id,2);//前天
            if($num1>0  &&  $num2>0){
                \AjaxOutput::error('同一个商家的活动不能连续三天优惠抢单');
            }
        }

        $order_id = \ShopOrder::createOrder($userid,$params['activity_id']);
        $obj['order_id'] = $order_id;
        \AjaxOutput::success($obj);
    }

    //放弃抢单
    public function giveUpOrderAction(){
        $params = $this->request->getJsonRawBody(true);
        $params['order_id'];//订单id
        $params['token'];//登录token
        $userid = $this->getUserid($params['token']);

        if(!$params['order_id']){
            \AjaxOutput::error('参数order_id必传');
        }
        $order = \ShopOrder::findFirst([
            "id = :order_id:",
            'bind'=>['order_id'=>$params['order_id']],
        ]);
        if(!$order){
            \AjaxOutput::error('订单信息错误');
        }
        $this->db->begin();
        $order->status = 7;
        $res = $order->save();
        if($res === false){
            $this->db->rollback('操作失败');
        }
        $activity = \ShopActivity::findFirst([
            "id = :activity_id:",
            'bind'=>['activity_id'=>$order->activity_id],
        ]);
        $activity->stock += 1;
        $res = $activity->save();
        if($res === false){
            $this->db->rollback('份额返还失败');
        }
        $this->db->commit();
        \AjaxOutput::success();
    }

    //上传订单凭证
    public function uploadInfoVoucherAction(){
        $params = $this->request->getJsonRawBody(true);
        $params['order_id'];//订单id
        $params['token'];//登录token
        $userid = $this->getUserid($params['token']);
        $params['third_name'];//第三方用户名
        $params['third_order_sn'];//第三方订单号
        $params['third_amount'];//第三方订单金额
        $params['third_order_image'];//第三方订单凭证

        if(!$params['order_id']){
            \AjaxOutput::error('参数缺失');
        }
        if(!$params['third_name']){
            \AjaxOutput::error('参数缺失');
        }
        if(!$params['third_order_sn']){
            \AjaxOutput::error('参数缺失');
        }
        if(!$params['third_amount']){
            \AjaxOutput::error('参数缺失');
        }
        if(!$params['third_order_image']){
            \AjaxOutput::error('参数缺失');
        }
        if(is_array($params['third_order_image'])){
            $params['third_order_image'] = json_encode($params['third_order_image']);
        }else{
            $params['third_order_image'] = json_encode([$params['third_order_image']]);
        }

        $order = \ShopOrder::findFirst(["id = :order_id:",'bind'=>['order_id'=>$params['order_id']]]);
        if(!$order){
            \AjaxOutput::error('订单信息错误');
        }
        if($order->userid != $userid){
            \AjaxOutput::error('不是本人订单');
        }
        $params['status'] = 2;
        $activity = \ShopActivity::findFirst("id = {$order->activity_id} and status = 1 and a_status = 2 and stock>0");
        if(!$activity){
            \AjaxOutput::error('商家活动已取消');
        }
        $activity = $activity->toArray();
        $member = \Member::findFirst("userid = {$userid}");
        if(!$member){
            \AjaxOutput::error('用户信息错误');
        }
        $member = $member->toArray();
        $amount = \Shop::vipPerfer($activity,$params['third_amount']);
        $key = \Setting::$system_terrace_key;
        $setting = \Setting::getSetting($key,false);
        $pu_amount = floatval($amount)*(100-floatval($setting['platform_extraction']))/100;//普通用户
        $is_vip = \Member::isVIPOrder($member);//是否是VIP订单
        if($is_vip == 1){
            $now_amount = $amount;
        }else{
            $now_amount = $pu_amount;
        }
        $vip_amount = $amount*($setting['platform_extraction'])/100;
        $point_money = $setting['point_money'];
        $params['amount'] = $now_amount;
        $params['is_vip'] = $is_vip;
        $params['vip_amount'] = $vip_amount;
        $params['point_money'] = $point_money;

        $res = $order->save($params);
        if($res === false){
            \AjaxOutput::error('提交失败');
        }
        \AjaxOutput::success();
    }

    //上传评价凭证
    public function uploadCommentVoucherAction(){
        $params = $this->request->getJsonRawBody(true);
        $params['order_id'];//订单id
        $params['token'];//登录token
        $userid = $this->getUserid($params['token']);
        $params['third_comment_image'];//第三方订单评价凭证

        if(!$params['order_id']){
            \AjaxOutput::error('参数缺失');
        }
        if(!$params['third_comment_image']){
            \AjaxOutput::error('参数缺失');
        }

        $order = \ShopOrder::findFirst(["id = :order_id:",'bind'=>['order_id'=>$params['order_id']]]);
        if(!$order){
            \AjaxOutput::error('订单信息错误');
        }
        if($order->userid != $userid){
            \AjaxOutput::error('不是本人订单');
        }
        $params['status'] = 4;
        $res = $order->save($params);
        if($res === false){
            \AjaxOutput::error('提交失败');
        }
        \AjaxOutput::success();
    }

    //我的订单
    public function orderListAction(){
        $params = $this->request->getJsonRawBody(true);
        $params['token'];//登录token
        $userid = $this->getUserid($params['token']);
        $params['order_status'] = intval($params['order_status'])?:0;//0全部，1已抢单，3待评价，4待评审，5已完成
        $params['page'] = intval($params['page'])?:1;//页码
        $params['pcount'] = intval($params['pcount'])?:10;//页数
        \ShopOrder::judgeOrderCancel($userid);

        $where = "o.userid = :userid";
        $bind = [':userid'=>$userid];
        if($params['order_status']){
            $where .= " and o.status = :order_status";
            $bind[':order_status'] = $params['order_status'];
        }
        $order = 'o.created desc';
        $limit = ($params['page']-1)*$params['pcount'].','.$params['pcount'];
        $sql = "SELECT o.*,s.name as shop_name,a.ended,s.thumb,s.type FROM xm_shop_order AS o LEFT JOIN xm_shop_activity AS a ON o.activity_id = a.id LEFT JOIN xm_shop AS s ON a.shop_id = s.id WHERE {$where} ORDER BY {$order} LIMIT {$limit};";
        $list = \Func::dbFetchAll($sql,$bind);
        $data = [];
        if($list){
            foreach($list as $key=>$value){
                $data[$key]['order_id'] = $value['id'];
                $data[$key]['thumb'] = $value['thumb'];
                $data[$key]['type'] = $value['type'];
                $data[$key]['order_sn'] = $value['order_sn'];
                $data[$key]['shop_name'] = $value['shop_name'];
                $data[$key]['end_time'] = date('Y-m-d H:i:s',$value['ended']);
                $data[$key]['status'] = $value['status'];
                $data[$key]['status_name'] = \ShopOrder::$order_status[$value['status']];
                $data[$key]['reason'] = $value['reason']?:'';
            }
        }
        $obj['data']=$data;
        \AjaxOutput::success($obj);
    }



}
