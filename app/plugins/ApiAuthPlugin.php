<?php

use Phalcon\Events\Event;
use Phalcon\Mvc\User\Plugin;
use Phalcon\Mvc\Dispatcher;

/**
 * app访问接口的鉴权.
 */
class ApiAuthPlugin extends Plugin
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
        $namespace = ltrim($dispatcher->getNamespaceName(), 'Controllers\\');
        $controller = $dispatcher->getControllerName();
        $action = $dispatcher->getActionName();
        $curPath = strtolower($namespace.'/'.$controller.'/'.$action);
        //在api中的所有页面都需要鉴权
        if (strtolower($namespace) == 'oauth') {
            if (!$this->request->isPost()) {
                AjaxOutput::error('只能以POST方式请求');
            }
            $data = $this->request->getPost();
            if ($data) {
                if (empty($data['appkey'])) {
                    AjaxOutput::error('appKey不正确授权失败');
                }
                $arr = Key::getkey($data['appkey']); //获取应用信息
                if (!$arr) {
                    AjaxOutput::error('appkey不正确');
                }
//                  $files=gethostbyaddr($_SERVER['REMOTE_ADDR']);
//                if(!preg_match("/^".$arr['url']."/", $_SERVER['HTTP_REFERER'])){
//                    AjaxOutput::error('该域名未授权');
//                }
                $sigin = $data['sign'];
                unset($data['sign']);
                ksort($data, SORT_STRING);
                $authURL = http_build_query($data, '', '&', PHP_QUERY_RFC3986);
                $sign = md5($authURL.$arr['secret']);
                if (!($sigin && strtolower($sigin) == $sign)) {
                    AjaxOutput::error('签名失败，拒绝访问');
                }
            } else {
                AjaxOutput::error('授权失败');
            }
        }

        //在api中的所有接口都需要鉴权
        if (strtolower($namespace) == 'violate' && strtolower($controller) == 'payment') {
            if (!$this->request->isPost()) {
                \AjaxOutput::error('只能以POST方式请求');
            }
            $data = $this->request->getPost();
            if (!$data) {
                \AjaxOutput::error('参数不能为空');
            }
            if (empty($data['appkey'])) {
                \AjaxOutput::error('appkey为空，授权失败');
            }
            $arr = \Key::getkey($data['appkey']); //获取应用信息
            if (!$arr) {
                \AjaxOutput::error('appkey不正确');
            }
            //应用权限
            if ($arr['status'] != 1) {
                \AjaxOutput::error('应用没有启用');
            }
            if (strpos($arr['module'], '2') === false) {
                \AjaxOutput::error('应用没有授权模块');
            }
            //签名验证
            $sigin = $data['sign'];
            unset($data['sign']);
            ksort($data, SORT_STRING);
            $authURL = http_build_query($data, '', '&', PHP_QUERY_RFC3986);
            $sign = md5($authURL.$arr['secret']);
            if (!($sigin && strtolower($sigin) == $sign)) {
                \AjaxOutput::error('签名失败，拒绝访问');
            }
            //用户注册
            $violateuser = \ViolatepUser::findFirst("appkey = '{$data['appkey']}'");
            if (!$violateuser) {
                \ViolatepUser::register($data['appkey']);
            }
        }
    }
}
