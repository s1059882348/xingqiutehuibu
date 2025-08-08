<?php
/**
 * 商家管理
 * Created by PhpStorm.
 * User: 苏异
 * Date: 2020/5/2
 * Time: 20:21
 */

namespace Controllers\Admin;


class ShopController extends ControllerBase
{

    //商家分类列表
    public function categoryAction(){
        $params['page'] = $this->request->getQuery('page', 'int', 1);
        $params['pcount'] = $this->request->getQuery('pcount', 'int', 10);
        $params['keyword'] = $this->request->getQuery('keyword', 'string');
        $params['status'] = $this->request->getQuery('status', 'int','');

        $result = \Category::adminGetList($params);
        $page = new \page();
        $page = $page->maxnum($result['sum'], $params['pcount'])->show('page_bootstrap');
        $this->view->data = $result['data'];
        $this->view->sum = $result['sum'];
        $this->view->page = $page;
        $this->view->params = $params;
    }
    //编辑或添加分类
    public function editCateAction(){
        $params['id'] = $this->request->getQuery('id', 'int');
        if($params['id']){
            $data = \Category::adminGetOne($params['id']);
        }
        $this->view->data = $data;
        $this->view->params = $params;
    }
    //保存分类
    public function ajaxSaveCategoryAction(){
        $params['id'] = $this->request->getPost('id', 'int');
        $params['name'] = $this->request->getPost('name', 'string');
        $params['sort'] = $this->request->getPost('sort', 'int');
        $params['logo'] = $this->request->getPost('logo', 'string');
        $params['is_show'] = $this->request->getPost('is_show', 'string');
        $params['status'] = $this->request->getPost('status', 'string');

        $params['name'] = trim($params['name']);
        if(!$params['name']){
            \AjaxOutput::error('名称必填');
        }
        $params['sort'] = intval($params['sort']);
        if(!$params['sort']){
            $params['sort'] = 100;
        }
        if(!$params['logo']){
            \AjaxOutput::error('logo图必填');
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
        $resid = \Category::adminSave($params);
        if(!$resid){
            \AjaxOutput::error('保存失败');
        }
        \AjaxOutput::success(['id'=>$resid]);
    }
    //删除分类/禁用或启用
    public function changeCateAction(){
        $params['status'] = $this->request->getPost('status', 'int');
        $ids = $this->request->getPost('ids');
        if (!$ids) {
            \AjaxOutput::error('ids错误', 1);
        }
        if (!is_array($ids)) {
            $ids = explode(',', $ids);
        }
        \Category::changeStatus($ids,$params['status']);
        \AjaxOutput::success();
    }




    //商家列表
    public function indexAction(){
        \ShopActivity::judge();
        $params['page'] = $this->request->getQuery('page', 'int', 1);
        $params['pcount'] = $this->request->getQuery('pcount', 'int', 10);
        $params['keyword'] = $this->request->getQuery('keyword', 'string');
        $params['stat'] = $this->request->getQuery('stat', 'int','');

        $result = \Shop::adminGetList($params);
        $page = new \page();
        $page = $page->maxnum($result['sum'], $params['pcount'])->show('page_bootstrap');
        $this->view->data = $result['data'];
        $this->view->sum = $result['sum'];
        $this->view->page = $page;
        $this->view->params = $params;
    }
    //编辑或添加
    public function editAction(){
        $params['id'] = $this->request->getQuery('id', 'int');
        if($params['id']){
            $data = \Shop::adminGetOne($params['id']);
            if($data['images']){
                $data['images'] = json_decode($data['images'],true);
            }
            $admin = \AdminUser::adminGetOne($data['admin_id']);
            $data['username'] = $admin['name'];
        }
        $this->view->data = $data;
        $this->view->params = $params;
        $categoryList = \Category::getFirstLevel();
        $this->view->categoryList = $categoryList;
    }

    //保存
    public function ajaxSavePostAction(){
        $params['id'] = $this->request->getPost('id', 'int');
        $params['name'] = $this->request->getPost('name', 'string');
        $params['legal_person_name'] = $this->request->getPost('legal_person_name', 'string');
        $params['category_id'] = $this->request->getPost('category_id', 'int');
        $params['lon_lat'] = $this->request->getPost('lon_lat', 'string');
        $params['phone'] = $this->request->getPost('phone', 'string');
        $params['type'] = $this->request->getPost('type', 'int');
        $params['is_show'] = $this->request->getPost('is_show', 'int');
        $params['thumb'] = $this->request->getPost('thumb', 'string');
        $params['images'] = $this->request->getPost('images', 'string');
        $params['username'] = $this->request->getPost('username', 'string');
        $params['password'] = $this->request->getPost('password', 'string');
        $params['intro1'] = $this->request->getPost('intro1');
        $params['intro2'] = $this->request->getPost('intro2');
        $params['address'] = $this->request->getPost('address');

        $params['name'] = trim($params['name']);
        if(!$params['name']){
            \AjaxOutput::error('商家名称必填');
        }
        if(!$params['category_id']){
            \AjaxOutput::error('商家分类必填');
        }
        if(!$params['lon_lat']){
            \AjaxOutput::error('商家经纬度必填');
        }
        if(!$params['thumb']){
            \AjaxOutput::error('logo图必填');
        }
        if(!$params['images']){
            \AjaxOutput::error('商家介绍图必填');
        }
        $params['images'] = json_encode($params['images']);
        if(!$params['username']){
            \AjaxOutput::error('登录账号必填');
        }
        if($params['id']){
            $params['updated'] = time();
            $params['updatedby'] = \AdminUser::getId();
        }else{
            $params['created'] = time();
            $params['createdby'] = \AdminUser::getId();
            $params['updated'] = time();
            $params['updatedby'] = \AdminUser::getId();
            if(!$params['password']){
                \AjaxOutput::error('登录密码必填');
            }
        }
        $resid = \Shop::adminSave($params);
        if(!$resid){
            \AjaxOutput::error('保存失败');
        }
        \AjaxOutput::success(['id'=>$resid]);
    }

    //删除/禁用/启用
    public function changeStatusAction(){
        $params['stat'] = $this->request->getPost('stat', 'int');
        $ids = $this->request->getPost('ids');
        if (!$ids) {
            \AjaxOutput::error('ids错误', 1);
        }
        if (!is_array($ids)) {
            $ids = explode(',', $ids);
        }
        \Shop::changeStatus($ids,$params['stat']);
        \AjaxOutput::success();
    }


    //商家活动列表
    public function activityAction(){
        \ShopActivity::judge();
        $params['shop_id'] = $this->request->getQuery('shop_id', 'int', '');
        $params['page'] = $this->request->getQuery('page', 'int', 1);
        $params['pcount'] = $this->request->getQuery('pcount', 'int', 10);
        $params['keyword'] = $this->request->getQuery('keyword', 'string');
        $params['status'] = $this->request->getQuery('status', 'int','');

        $result = \ShopActivity::adminGetList($params);
        $page = new \page();
        $page = $page->maxnum($result['sum'], $params['pcount'])->show('page_bootstrap');
        $this->view->data = $result['data'];
        $this->view->sum = $result['sum'];
        $this->view->page = $page;
        $this->view->params = $params;
    }

    //编辑或添加
    public function editActAction(){
        $params['shop_id'] = $this->request->getQuery('shop_id', 'int', '');
        $params['id'] = $this->request->getQuery('id', 'int');
        if($params['id']){
            $data = \ShopActivity::adminGetOne($params['id']);
            if($data['started']){
                $data['start_time'] = date('Y-m-d H:i:s',$data['started']);
            }
            if($data['ended']){
                $data['end_time'] = date('Y-m-d H:i:s',$data['ended']);
            }
        }else{
            $data['shop_id'] = $params['shop_id'];
        }
        $this->view->data = $data;
        $this->view->params = $params;
        $shopList = \Shop::getShopList();
        $this->view->shopList = $shopList;
        //平台抽成
        $key = \Setting::$system_terrace_key;
        $terrace_setting = \Setting::getSetting($key);
        $this->view->terrace_setting = $terrace_setting;
    }

    //保存
    public function ajaxSaveActPostAction(){
        $params['id'] = $this->request->getPost('id', 'int');
        $params['title'] = $this->request->getPost('title', 'string');
        $params['shop_id'] = $this->request->getPost('shop_id', 'int');
        $params['stock'] = $this->request->getPost('stock', 'int');
        $params['start_time'] = $this->request->getPost('start_time', 'string');
        $params['end_time'] = $this->request->getPost('end_time', 'string');
        $params['rule_type'] = $this->request->getPost('rule_type', 'int');
        $params['rule_pass_money'] = $this->request->getPost('rule_pass_money', 'string');
        $params['rule_return_money'] = $this->request->getPost('rule_return_money', 'string');
        $params['rule_unmoney'] = $this->request->getPost('rule_unmoney', 'int');
        $params['rule_money'] = $this->request->getPost('rule_money', 'string');

        $params['title'] = trim($params['title']);
        if(!$params['title']){
            \AjaxOutput::error('活动名称必填');
        }
        if(!$params['shop_id']){
            \AjaxOutput::error('归属商家必填');
        }
        $params['started'] = strtotime($params['start_time']);
        $params['ended'] = strtotime($params['end_time']);
        if($params['started'] && $params['ended']){
            if($params['started'] > $params['ended']){
                \AjaxOutput::error('活动结束时间要大于活动开始时间');
            }
        }
        if(!$params['id']){
            $params['created'] = time();
            $params['createdby'] = \AdminUser::getId();
            $params['a_status'] = \Strings::judge_act_status($params['started'], $params['ended']);
        }else{
            \ShopActivity::judge($params['id']);
        }
        $resid = \ShopActivity::adminSave($params);
        if(!$resid){
            \AjaxOutput::error('保存失败');
        }
        \AjaxOutput::success(['id'=>$resid]);
    }

    //删除/禁用/启用
    public function changeActStatusAction(){
        $params['status'] = $this->request->getPost('status', 'int');
        $ids = $this->request->getPost('ids');
        if (!$ids) {
            \AjaxOutput::error('ids错误', 1);
        }
        if (!is_array($ids)) {
            $ids = explode(',', $ids);
        }
        \ShopActivity::changeStatus($ids,$params['status']);
        \AjaxOutput::success();
    }


    //后台首页
    public function homeAction(){
        $url = BASE_URI.'preferentialdepartment/dist/index.html';
        $this->view->url = $url;
    }



}