<?php

use Phalcon\Events\Event;
use Phalcon\Mvc\User\Plugin;
use Phalcon\Mvc\Dispatcher;

/**
 * 处理异常插件.
 *
 * @author 张超 <charliezhang@qiyi.com>
 */
class ExceptionPlugin extends Plugin
{
    /**
     * This action is executed before execute any action in the application.
     *
     * @param Event      $event
     * @param Dispatcher $dispatcher
     */
    public function beforeException(Event $event, Dispatcher $dispatcher, Exception $exception)
    {
        //为404异常写入错误信息
        $code = $exception->getCode();
        // file_put_contents(APP_PATH . 'debug.log', $dispatcher->getControllerName() . $dispatcher->getActionName(), FILE_APPEND);
        if ($exception instanceof Phalcon\Mvc\Dispatcher\Exception) {
            switch ($code) {
                case Phalcon\Dispatcher::EXCEPTION_HANDLER_NOT_FOUND:
                case Phalcon\Dispatcher::EXCEPTION_ACTION_NOT_FOUND:
                    $this->doOutPut('404 NOT FOUND', $code);

                    return false;
            }
        }
        //其他异常则作为错误处理
        $this->doOutPut($exception->getMessage(), $code);

        return false;
    }

    /**
     * 根据是接口还是页面来以不同的方式处理错误
     * 判断依据是action的前缀是否以"ajax"开头.
     *
     * @param [type] $exception [description]
     *
     * @return [type] [description]
     */
    private function doOutPut($message, $code)
    {
        $fullNamespace = $this->router->getNamespaceName();
        $action = $this->router->getActionName();
        $Controller = $this->router->getControllerName();
        if (strpos($action, 'ajax') === 0 || $fullNamespace == 'Controllers\Appapi\v1' || $fullNamespace == 'Controllers\Appapi' || $fullNamespace == 'Controllers\Oauth') {
            AjaxOutput::error($message, $code);
        } elseif ($fullNamespace == 'Controllers\Web' && $Controller = 'Violate2' && $code == '0') {
            $this->response->redirect('web/index/error');

            return false;
        } else {
            $this->dispatcher->forward(array(
                'namespace' => $fullNamespace == 'Controllers\Admin' ? $fullNamespace : '',
                'controller' => 'index',
                'action' => 'info',
                'params' => array('title' => 'Error', 'message' => $message),
            ));
        }
    }
}
