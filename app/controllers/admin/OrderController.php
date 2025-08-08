<?php
/**
 * 订单管理
 * Created by PhpStorm.
 * User: 苏异
 * Date: 2020/5/7
 * Time: 16:34
 */

namespace Controllers\Admin;


class OrderController extends ControllerBase
{

    //订单列表
    public function indexAction(){
        \ShopOrder::judgeOrderCancel();
        $params['page'] = $this->request->getQuery('page', 'int', 1);
        $params['pcount'] = $this->request->getQuery('pcount', 'int', 10);
        $params['keyword'] = $this->request->getQuery('keyword', 'string');
        $params['status'] = $this->request->getQuery('status', 'int','');
        $params['create_time1'] = $this->request->getQuery('create_time1', 'string','');
        $params['create_time2'] = $this->request->getQuery('create_time2', 'string','');
        $params['complete_time1'] = $this->request->getQuery('complete_time1', 'string','');
        $params['complete_time2'] = $this->request->getQuery('complete_time2', 'string','');

        $result = \ShopOrder::adminGetList($params);
        $page = new \page();
        $page = $page->maxnum($result['sum'], $params['pcount'])->show('page_bootstrap');
        $this->view->data = $result['data'];
        $this->view->sum = $result['sum'];
        $this->view->page = $page;
        $this->view->params = $params;
        $order_status = \ShopOrder::$order_status;
        $this->view->order_status = $order_status;
    }

    //订单详情
    public function detailAction(){
        $params['order_id'] = $this->request->getQuery('id', 'int', 0);
        $where = "so.id = :order_id";
        $bind = [':order_id'=>$params['order_id']];
        $sql = "SELECT so.*,m.nickname,s.name FROM xm_shop_order AS so LEFT JOIN xm_shop_activity AS sa ON sa.id = so.activity_id
 LEFT JOIN xm_shop AS s ON s.id = sa.shop_id
 LEFT JOIN xm_member AS m ON m.userid = so.userid
 WHERE {$where}";
        $list = \Func::dbFetchAll($sql,$bind);
        $data = $list[0];
        if($data){
            $data['status_name'] = \ShopOrder::$order_status[$data['status']];
            if($data['is_vip'] == 0){
                $data['vip_amount'] = 0;
            }
            if(is_null(json_decode($data['third_order_image'],true))){
                $data['third_order_image'] = [$data['third_order_image']];
            }else{
                $data['third_order_image'] = json_decode($data['third_order_image'],true);
            }
        }
        $this->view->data = $data;
    }

    //订单审核
    public function checkAction(){
        $params['order_id'] = $this->request->getPost('order_id', 'int', 0);//订单id
        $params['type'] = $this->request->getPost('type', 'int', 0);//0初审，1评审
        $params['status'] = $this->request->getPost('status', 'int', 1);//1审核通过，0审核不通过
        $params['reason'] = $this->request->getPost('reason', 'string', '');//审核失败原因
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

    //导出订单
    public function ajaxExportExcelAction()
    {
        $params['keyword'] = $this->request->getQuery('keyword', 'string');
        $params['status'] = $this->request->getQuery('status', 'int','');
        $params['create_time1'] = $this->request->getQuery('create_time1', 'string','');
        $params['create_time2'] = $this->request->getQuery('create_time2', 'string','');
        $params['complete_time1'] = $this->request->getQuery('complete_time1', 'string','');
        $params['complete_time2'] = $this->request->getQuery('complete_time2', 'string','');

        $result = \ShopOrder::adminGetList($params);

        foreach ($result['data'] as $key => $val) {
            $data[$key] = array($val['order_sn'], $val['name'], $val['nickname'], $val['shangjia_fanxian'], $val['amount'], $val['vip_amount'], $val['point_money'], $val['status_name'], $val['create_time'], $val['complete_time']);
        }
        $name = '订单列表'; //生成的Excel文件文件名
        $title = array('订单编号', '商家名称', '用户昵称', '商家返现', '实际返现', '平台抽成', '平台扣点', '状态', '下单时间', '完成时间');
        \Func::pushExcel($data, $name, $title);
    }

    //需要审核的订单的数量
    public function needCheckOrderAction(){
        $num = \ShopOrder::count("status in (2,3,4)");
        \AjaxOutput::success(['num'=>$num]);
    }



}