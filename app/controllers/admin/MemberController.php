<?php
/**
 * 用户管理
 * Created by PhpStorm.
 * User: 苏异
 * Date: 2020/5/5
 * Time: 15:43
 */

namespace Controllers\Admin;


class MemberController extends ControllerBase
{

    //用户列表
    public function indexAction(){
        $params['page'] = $this->request->getQuery('page', 'int', 1);
        $params['pcount'] = $this->request->getQuery('pcount', 'int', 10);
        $params['keyword'] = $this->request->getQuery('keyword', 'string');

        $result = \Member::adminGetList($params);
        $page = new \page();
        $page = $page->maxnum($result['sum'], $params['pcount'])->show('page_bootstrap');
        $this->view->data = $result['data'];
        $this->view->sum = $result['sum'];
        $this->view->page = $page;
        $this->view->params = $params;
    }

    //余额明细
    public function financeAction(){
        $params['page'] = $this->request->getQuery('page', 'int', 1);
        $params['pcount'] = $this->request->getQuery('pcount', 'int', 10);
        $params['userid'] = $this->request->getQuery('userid', 'int');

        $result = \Finance::adminGetList($params);
        $page = new \page();
        $page = $page->maxnum($result['sum'], $params['pcount'])->show('page_bootstrap');
        $this->view->data = $result['data'];
        $this->view->sum = $result['sum'];
        $this->view->page = $page;
        $this->view->params = $params;
        $member = \Member::getOne($params['userid']);
        $this->view->member = $member;
    }

    //编辑
    public function editAction(){
        $params['userid'] = $this->request->getQuery('userid','int');
        if(!$params['userid']){
            \AjaxOutput::error('userid必传');
        }
        $member = \Member::getOne($params['userid']);
        $this->view->data = $member;
        $this->view->params = $params;
    }

    //保存用户信息
    public function ajaxSavePostAction(){
        $params['userid'] = $this->request->getPost('userid', 'int');
        $params['meituan_name'] = $this->request->getPost('meituan_name', 'string');
        $params['elem_name'] = $this->request->getPost('elem_name', 'string');

        $params['meituan_name'] = trim($params['meituan_name']);
        $params['elem_name'] = trim($params['elem_name']);

        $resid = \Member::adminSave($params);
        if(!$resid){
            \AjaxOutput::error('保存失败');
        }
        \AjaxOutput::success(['id'=>$resid]);
    }


    //付费会员列表
    public function vipAction(){
        $params['page'] = $this->request->getQuery('page', 'int', 1);
        $params['pcount'] = $this->request->getQuery('pcount', 'int', 10);
        $params['keyword'] = $this->request->getQuery('keyword', 'string');
        $params['status'] = $this->request->getQuery('status', 'int','');

        $result = \Member::adminGetVipList($params);
        $page = new \page();
        $page = $page->maxnum($result['sum'], $params['pcount'])->show('page_bootstrap');
        $this->view->data = $result['data'];
        $this->view->sum = $result['sum'];
        $this->view->page = $page;
        $this->view->params = $params;
        //总计付费会员人数 、总计付费金额、总计优惠金额
        $all_payment_amount = \VipOrder::findFirst([
            'columns'=>'sum(payment_amount) as amount',
            'conditions'=>"payment_status = 2"
        ]);
        if($all_payment_amount && $all_payment_amount->amount){
            $all_payment_amount = $all_payment_amount->amount;
        }else{
            $all_payment_amount = 0;
        }
        $this->view->all_payment_amount = $all_payment_amount;
        $where = "status=5 and is_vip=1";
        $sum_money = \ShopOrder::sum(['column'=>'vip_amount','conditions'=>$where]);
        if(!$sum_money)$sum_money=0;
        $this->view->sum_money = $sum_money;
    }

    //付费记录列表
    public function vipOrderListAction(){
        $params['page'] = $this->request->getQuery('page', 'int', 1);
        $params['pcount'] = $this->request->getQuery('pcount', 'int', 10);
        $params['userid'] = $this->request->getQuery('userid', 'int');

        $result = \VipOrder::adminGetList($params);
        $page = new \page();
        $page = $page->maxnum($result['sum'], $params['pcount'])->show('page_bootstrap');
        $this->view->data = $result['data'];
        $this->view->sum = $result['sum'];
        $this->view->page = $page;
        $this->view->params = $params;
        $member = \Member::getOne($params['userid']);
        $this->view->member = $member;
        //付费金额、优惠金额
        $all_payment_amount = \VipOrder::sum([
            'column'=>'payment_amount',
            'conditions'=>"payment_status = 2 and userid = ".$params['userid']
        ]);
        if(!$all_payment_amount)$all_payment_amount = 0;
        $this->view->all_payment_amount = $all_payment_amount;
        $where = "status=5 and is_vip=1 and userid = ".$params['userid'];
        $sum_money = \ShopOrder::sum(['column'=>'vip_amount','conditions'=>$where]);
        if(!$sum_money)$sum_money=0;
        $this->view->sum_money = $sum_money;
    }

    //分销员列表
    public function distributionAction(){
        $params['page'] = $this->request->getQuery('page', 'int', 1);
        $params['pcount'] = $this->request->getQuery('pcount', 'int', 10);
        $params['keyword'] = $this->request->getQuery('keyword', 'string');

        $result = \Member::adminGetDistributionList($params);
        $page = new \page();
        $page = $page->maxnum($result['sum'], $params['pcount'])->show('page_bootstrap');
        $this->view->data = $result['data'];
        $this->view->sum = $result['sum'];
        $this->view->page = $page;
        $this->view->params = $params;
    }

    //粉丝列表
    public function fansAction(){
        $params['page'] = $this->request->getQuery('page', 'int', 1);
        $params['pcount'] = $this->request->getQuery('pcount', 'int', 10);
        $params['keyword'] = $this->request->getQuery('keyword', 'string');
        $params['userid'] = $this->request->getQuery('userid', 'int');
        if(!$params['userid']){
            \AjaxOutput::error('分销员userid必传');
        }

        $result = \Member::adminGetFansList($params);
        $page = new \page();
        $page = $page->maxnum($result['sum'], $params['pcount'])->show('page_bootstrap');
        $this->view->data = $result['data'];
        $this->view->sum = $result['sum'];
        $this->view->page = $page;
        $this->view->params = $params;
    }

    //会员权益列表
    public function shipAction(){
        $params['page'] = $this->request->getQuery('page', 'int', 1);
        $params['pcount'] = $this->request->getQuery('pcount', 'int', 100);

        $result = \MemberShip::adminGetList($params);
        $page = new \page();
        $page = $page->maxnum($result['sum'], $params['pcount'])->show('page_bootstrap');
        $this->view->data = $result['data'];
        $this->view->sum = $result['sum'];
        $this->view->page = $page;
        $this->view->params = $params;
    }

    //编辑权益
    public function editShipAction(){
        $params['id'] = $this->request->getQuery('id','int');
        $data = [];
        if($params['id']){
            $obj = \MemberShip::findFirst("id = {$params['id']}");
            if($obj){
                $data = $obj->toArray();
            }
        }
        $this->view->data = $data;
        $this->view->params = $params;
        $vip_term = \Field::getDic('vip_term');
        $this->view->vip_term = $vip_term;
    }

    //保存权益
    public function ajaxSavePostShipAction(){
        $params['id'] = $this->request->getPost('id', 'int');
        $params['term'] = $this->request->getPost('term', 'int');
        $params['title'] = $this->request->getPost('title', 'string');
        $params['price'] = $this->request->getPost('price', 'string');
        $params['ori_price'] = $this->request->getPost('ori_price', 'string');

        if(!$params['term'] || !$params['title'] || !$params['price']){
            \AjaxOutput::error('请输入必填项');
        }
        if($params['id']){
            $params['updated'] = time();
            $params['updatedby'] = \AdminUser::getId();
        }else{
            $params['created'] = time();
            $params['createdby'] = \AdminUser::getId();
            $params['updated'] = time();
            $params['updatedby'] = \AdminUser::getId();
        }
        $resid = \MemberShip::adminSave($params);
        if(!$resid){
            \AjaxOutput::error('保存失败');
        }
        \AjaxOutput::success(['id'=>$resid]);
    }

    //删除
    public function changeShipAction(){
        $params['stat'] = $this->request->getPost('stat', 'int');
        $ids = $this->request->getPost('ids');
        if (!$ids) {
            \AjaxOutput::error('ids错误', 1);
        }
        if (!is_array($ids)) {
            $ids = explode(',', $ids);
        }
        \MemberShip::changeStatus($ids,$params['stat']);
        \AjaxOutput::success();
    }






    public function testAction(){
        $img = 'http://www.xingqiutehuibu.com/uploadfiles/large/qrcode_40_1_master.png';
        require_once APP_PATH.$GLOBALS['config']['application']['libraryDir'].'/phpqrcode_read-master/lib/QrReader.php';
        $img = str_replace('http://'.$_SERVER['HTTP_HOST'],APP_PATH.'public',$img);
        $qrcode = new \QrReader($img);
        $text = $qrcode->text(); //返回二维码的内容
        var_dump($text);exit;
    }



}