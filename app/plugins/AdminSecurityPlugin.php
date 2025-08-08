<?php

use Phalcon\Events\Event;
use Phalcon\Mvc\User\Plugin;
use Phalcon\Mvc\Dispatcher;

/**
 * 后台登录、权限检查插件
 * 备注：访问一个不存在的URL时namespace也会是默认值，所以namespace为默认值不代表访问的就是默认namespace.
 */
class AdminSecurityPlugin extends Plugin
{
    /**
     * This action is executed before execute any action in the application.
     *
     * @param Event      $event
     * @param Dispatcher $dispatcher
     */
    public function beforeDispatch(Event $event, Dispatcher $dispatcher)
    {
        //当前路径
        $namespace = strtolower(ltrim($dispatcher->getNamespaceName(), 'Controllers\\'));
        $controller = $dispatcher->getControllerName();
        $action = $dispatcher->getActionName();
        $da = $this->request->getQuery();
        //   if(count($da)>1){
        //        unset($da['_url']);
        //        $plas='';
        //        foreach ($da as $key => $value) {
        //                $plas.='&'.$key.'='.$value;
        //        }

        //        $action=$action.'?'.substr($plas, 1);;
        //   }
        //在admin中的所有页面都需要权限控制
        $needLogin = false;
        $needAuth = false;
        if ($namespace == 'admin' && $controller != 'index') {
            $needLogin = true;
            $needAuth = true;
        }

        if (stripos($action, 'ajax') === 0) {
            if ($needLogin && !AdminUser::isLogined()) {
                AjaxOutput::error('请先登录');
            }
            if ($needAuth && !AdminUser::isPageAuthed($controller, $action)) {
                AjaxOutput::error('你无权访问此接口');
            }
        } else {
            if ($needLogin && !AdminUser::isLogined()) {
                header('Location:'.AdminUser::getLoginUrl());

                return false;
            }
            //无权限会跳转到申请页
            if ($needAuth && !AdminUser::isPageAuthed($controller, $action)) {
                $system_name = \Setting::$system_name;
                $this->dispatcher->forward(array(
                    'controller' => 'index',
                    'action' => 'info',
                    'params' => array('title' => $system_name, 'message' => '你无权访问此页面'),
                ));

                return false;
            }
        }
    }
}
