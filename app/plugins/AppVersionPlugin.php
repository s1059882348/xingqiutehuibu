<?php

use Phalcon\Events\Event;
use Phalcon\Mvc\User\Plugin;
use Phalcon\Mvc\Dispatcher;

/**
 * API接口转发
 * 当存在version参数时，意味着存在小版本号，这时需要转发到相应版本的action中
 */
class AppVersionPlugin extends Plugin
{
    // 注释说明：当post数据里存在version参数时，action后面会自动加上版本号，此处会导致第三方应用回调时需要用version参数，不可控
    // public function beforeDispatch(Event $event, Dispatcher $dispatcher){
    //     $controllerName = $dispatcher->getControllerName();
    //     $actionName = $dispatcher->getActionName();
    //     $firstVersion = $dispatcher->getParam('version');//大版本号
    //     $secondVersion = $this->request->getPost('version');//小版本号
    //     $GLOBALS['apiVersion'] = $firstVersion.'.'.$secondVersion;
    //     $secondVersion = implode('', explode('.', $secondVersion));
    //     $realActionName = $actionName.$secondVersion;
    //     if(preg_match('/\d+/',$secondVersion) && !$dispatcher->wasForwarded()){
    //         $this->dispatcher->forward(
    //             [
    //                 'controller' => $controllerName,
    //                 'action' => $realActionName,
    //             ]
    //         );
    //         return false;
    //     }
    // }

}