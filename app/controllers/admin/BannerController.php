<?php
/**
 * banner
 * Created by PhpStorm.
 * User: 苏异
 * Date: 2020/5/5
 * Time: 19:20
 */

namespace Controllers\Admin;


class BannerController extends ControllerBase
{

    //列表
    public function indexAction(){
        $params['page'] = $this->request->getQuery('page', 'int', 1);
        $params['pcount'] = $this->request->getQuery('pcount', 'int', 10);
        $params['keyword'] = $this->request->getQuery('keyword', 'string');
        $params['status'] = $this->request->getQuery('status', 'int','');

        $result = \Banner::adminGetList($params);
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
            $data = \Banner::adminGetOne($params['id']);
        }
        $this->view->data = $data;
        $this->view->params = $params;
    }

    //保存分类
    public function ajaxSavePostAction(){
        $params['id'] = $this->request->getPost('id', 'int');
        $params['title'] = $this->request->getPost('title', 'string');
        $params['image'] = $this->request->getPost('image', 'string');
        $params['link'] = $this->request->getPost('link', 'string');

        $params['title'] = trim($params['title']);
        if(!$params['title']){
            \AjaxOutput::error('标题必填');
        }
        if(!$params['id']){
            $sort = \Banner::maximum(['column'=>'sort']);
            $params['sort'] = ++$sort;
        }
        if(!$params['image']){
            \AjaxOutput::error('图片必填');
        }
        if(!$params['id']){
            $params['created'] = time();
            $params['createdby'] = \AdminUser::getId();
        }
        $resid = \Banner::adminSave($params);
        if(!$resid){
            \AjaxOutput::error('保存失败');
        }
        \AjaxOutput::success(['id'=>$resid]);
    }

    //删除/禁用/启用
    public function changeStatusAction(){
        $params['status'] = $this->request->getPost('status', 'int');
        $ids = $this->request->getPost('ids');
        if (!$ids) {
            \AjaxOutput::error('ids错误', 1);
        }
        if (!is_array($ids)) {
            $ids = explode(',', $ids);
        }
        \Banner::changeStatus($ids,$params['status']);
        \AjaxOutput::success();
    }





}