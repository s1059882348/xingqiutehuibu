<?php

namespace Controllers\Admin;

class ControllerBase extends \Phalcon\Mvc\Controller
{
    public $params;

    /*视图渲染的顺序（从上到下）：
    LEVEL_ACTION_VIEW   生成显示到视图关联的动作。
    LEVEL_BEFORE_TEMPLATE   生成显示到控制器模板布局之前。
    LEVEL_LAYOUT    生成显示到控制器布局。
    LEVEL_AFTER_TEMPLATE    生成显示到控制器模板布局后。
    LEVEL_MAIN_LAYOUT   生成显示到主布局。文件： views/index.phtml
    */
    public function initialize()
    {
        //统一控制分页
        $params['page'] = $this->request->getQuery('page', 'int', 1);
        $params['pcount'] = $this->request->getQuery('pcount', 'int', 10);
        $this->params = $params;
        $system_name = \Setting::$system_name;
        $this->view->system_name = $system_name;
        $this->tag->prependTitle($system_name);
        define('ADMIN_PCOUNT', 10);
//        \AclResource::addmenu($this->elements->menu); //权限菜单修改
        $this->view->breadCrumb = $this->elements->breadCrumb; //面包屑
        $this->view->userInfo = \AdminUser::getInfo(); //当前用户信息
        // 记录操作日志
        \AdminLog::logSave();
    }

    public function afterExecuteRoute()
    {
        $this->view->setViewsDir($this->view->getViewsDir().'admin/'); //setViewsDir也会一并对LayoutsDir生效
        //将index指向主目录
        $this->view->setMainView('../'.$this->view->getMainView());
        $this->view->setTemplateAfter('main');
    }
}
