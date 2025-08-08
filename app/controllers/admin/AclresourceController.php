<?php
/**
 * 权限资源管理
 * @author 周庆锋
 */
namespace Controllers\Admin;

class AclresourceController extends ControllerBase
{
    /**
     * 权限列表
     * @return [type] [description]
     */
    function indexAction()
    {
        $params['page'] = $this->request->getQuery('page', 'int', 1);
        $params['pcount'] = $this->request->getQuery('pcount', 'int', 10);
        $params['pid'] = intval($this->request->getQuery('pid', 'int', 0));

        $re= \AclResource::find([
            'conditions' => 'pid='.$params['pid'],
            'order' => 'sort asc',
            'offset'     => ($params['page'] - 1) * $params['pcount'],
            'limit'      => $params['pcount']
        ]);
        $pdata = \AclResource::findFirstById($params['pid']);
        $pdata = $pdata ? $pdata->toArray():array();
        $data = $re?$re->toArray():array();
        $count = \AclResource::find([
            'conditions' => 'pid='.$params['pid']
        ])->count();
        $page = new \page();
        $page = $page->maxnum($count, $params['pcount'])->show('page_bootstrap');

        $this->view->pid = $params['pid'];
        $this->view->pdata = $pdata;
        $this->view->data = $data;
        $this->view->sum = $count;
        $this->view->page = $page;
        $this->view->params = $params;

    }

    /**
     * 新建/编辑专辑
     * @return [type] [description]
     */
    function editAction()
    {
        $params['id'] = $this->request->getQuery('id', 'int',0);
        $params['pid'] = $this->request->getQuery('pid', 'int',0);
        $data = \AclResource::findFirstById($params['id']);
        $data = $data ? $data->toArray():array();

        $this->view->data = $data;
        $this->view->params = $params;
    }

    //ajax------------------------------------------

    /**
     * 新建/编辑专辑提交
     * @return [type] [description]
     */
    function ajaxEditPostAction()
    {
        $params['id'] = $this->request->getPost('id', 'int');
        $params['name'] = $this->request->getPost('name', 'string');
        $params['controller'] = $this->request->getPost('controller', 'string');
        $params['action'] = $this->request->getPost('action', 'string');
        $params['sort'] = intval($this->request->getPost('sort', 'int',0));
        $params['isshow'] = intval($this->request->getPost('isshow', 'int',0));
        $params['pid'] = $this->request->getPost('pid', 'int');

        if(!$params['name'])
        {
            throw new \Exception("权限名称不能为空", 1);
        }
        if(!$params['controller'])
        {
            throw new \Exception("控制器不能为空", 1);
        }
        if(!$params['action'])
        {
            throw new \Exception("操作不能为空", 1);
        }
        if(!$params['sort'])
        {
            throw new \Exception("排序不能为空", 1);
        }

        $id = \AclResource::adminSave($params);
        if(!$id)
        {
            throw new \Exception("操作失败", 1);
        }
        else
        {
            \AjaxOutput::success(array('id'=>$id));
        }
    }
    /**
     * 删除权限
     */
    function    ajaxdelAction(){
        $params['id'] = $this->request->getPost('id', 'int');
          if(!$params['id'])
        {
            throw new \Exception("权限id不能为空", 1);
        }
         $re=\AclResource::findFirst('id='.$params['id']);
         if($re){
             $re->delete();
         }else{
             \AjaxOutput::error('操作失败');
         }
         \AjaxOutput::success();
    }
}
?>