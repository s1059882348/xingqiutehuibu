<?php
/**
 * Created by PhpStorm.
 * User: 苏异
 * Date: 2020/5/8
 * Time: 16:00
 */

namespace Controllers\Admin;


class WithdrawController extends ControllerBase
{

    //提现申请列表
    public function indexAction(){
        $params['page'] = $this->request->getQuery('page', 'int', 1);
        $params['pcount'] = $this->request->getQuery('pcount', 'int', 10);
        $params['keyword'] = $this->request->getQuery('keyword', 'string');
        $params['status'] = $this->request->getQuery('status', 'int');
        $params['create_time1'] = $this->request->getQuery('create_time1', 'string','');
        $params['create_time2'] = $this->request->getQuery('create_time2', 'string','');

        $result = \Withdraw::adminGetList($params);
        $page = new \page();
        $page = $page->maxnum($result['sum'], $params['pcount'])->show('page_bootstrap');
        $this->view->data = $result['data'];
        $this->view->sum = $result['sum'];
        $this->view->page = $page;
        $this->view->params = $params;
        $this->view->status_name = \Withdraw::$status_name;
    }

    //审核
    public function checkAction(){
        $ids = $this->request->getPost('ids');
        $params['status'] = $this->request->getPost('status', 'int');
        $params['tixian_method'] = $this->request->getPost('tixian_method', 'int');//1系统，2人工
        if (!$ids) {
            \AjaxOutput::error('ids错误', 1);
        }
        if (!is_array($ids)) {
            $ids = explode(',', $ids);
        }
        if($params['status'] == 2){
            if($params['tixian_method'] == 1){
                \AjaxOutput::error('暂不支持系统提现');
            }
            \Withdraw::pass($ids,$params['tixian_method']);
        }
        if($params['status'] == 3){
            \Withdraw::refuse($ids);
        }
        \AjaxOutput::success();
    }

    //重试付款
    public function retryAction(){
        $id = $this->request->getPost('id');

        $withdraw = \Withdraw::findFirstById($id);
        if(!$withdraw){
            \AjaxOutput::error('数据错误');
        }
        $withdrawdata = $withdraw->toArray();
        $order = \WithdrawOrder::findFirstByWithdrawId($id);
        if(!$order){
            \AjaxOutput::error('数据错误');
        }
        $orderdata = $order->toArray();
        if ($withdrawdata['check_type'] == 1) {
            $member = \Member::findFirst("userid = {$withdrawdata['userid']}");
            if(!$member){
                \AjaxOutput::error('用户不存在');
            }
            $this->db->begin();
            $result = \WithdrawOrder::enterprise($orderdata['order_sn'],$member->openid,$withdrawdata['amount']*100);
            if(!$result){
                \AjaxOutput::error('企业付款接口调用失败');
            }
            $savedata = [
                'payment_return'=>json_encode($result),
                'created'=>time(),
            ];
            if($result['return_code'] == 'SUCCESS'  &&  $result['result_code'] == 'SUCCESS'){
                $savedata['payment_status'] = 2;
                $savedata['paymented'] = strtotime($result['payment_time']);
                $flag = true;
            }else{
                $savedata['payment_status'] = 3;
                $flag = false;
            }
            if($flag){
                $withdraw->status = 2;
            }else{
                $withdraw->status = 4;
            }
            $res = $withdraw->save();
            if ($res === false) {
                $this->db->rollback();
            }
            $res = $order->save($savedata);
            if ($res === false) {
                $this->db->rollback();
            }
            $this->db->commit();
        }
        \AjaxOutput::success();
    }



}