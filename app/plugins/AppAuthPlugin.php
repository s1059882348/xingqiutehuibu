<?php

use Phalcon\Events\Event;
use Phalcon\Mvc\User\Plugin;
use Phalcon\Mvc\Dispatcher;

/**
 * app访问接口的鉴权
 */
class AppAuthPlugin extends Plugin
{
    /**
     * This action is executed before execute any action in the application
     *
     * @param Event $event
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
        if( strtolower($namespace)=='appapi\v1' && !$GLOBALS['config']['appTestMode'])
        {
            //鉴权
            if(!$this->request->isPost())
            {
                AjaxOutput::error("只能以POST方式请求");
            }

            //$this->request->getHeaders() 会根据Server配置不同，可能打印出驼峰命名的Key或者全部大写的key，所以要先处理，或者使用$this->request->getHeader()，这个函数是不区分大小写的
            $headers = array();
            foreach ($this->request->getHeaders() as $key => $value) {
                $headers[strtoupper($key)] = $value;
            }
//            file_put_contents('/data/wwwroot/jmtv/public/log.log', print_r($headers['APPKEY'],true),FILE_APPEND);
            if($headers['APPKEY'] && $appSecret = $GLOBALS['config']['app'][$headers['APPKEY']]['appSecret'])
            {
                //鉴权算法
                $post = $_POST;
                ksort($post, SORT_STRING);
                $authURL = http_build_query($post, '', '&', PHP_QUERY_RFC3986);
                $sign = md5($authURL.$appSecret);
                
                if(!($headers['SIGN'] && strtolower($headers['SIGN']) == $sign))
                {
                    AjaxOutput::error("鉴权不正确，拒绝访问");
                }
//                if(!$_POST['devID'])
//                {
//                    AjaxOutput::error("缺少参数devID");
//                }
            }
            else
            {
                AjaxOutput::error("appKey不正确，拒绝访问");
            }
        }

        //在openapi中的所有页面都需要鉴权
        if( strtolower($namespace)=='openapi' && !$GLOBALS['config']['openapi']['testMode'])
        {
            //鉴权
            if(!$this->request->isPost())
            {
                AjaxOutput::error("只能以POST方式请求");
            }

            //$this->request->getHeaders() 会根据Server配置不同，可能打印出驼峰命名的Key或者全部大写的key，所以要先处理，或者使用$this->request->getHeader()，这个函数是不区分大小写的
            $headers = array();
            foreach ($this->request->getHeaders() as $key => $value) {
                $headers[strtoupper($key)] = $value;
            }
            
            if($headers['APPKEY'] && $appSecret = $GLOBALS['config']['openapi'][$headers['APPKEY']]['appSecret'])
            {
                //鉴权算法
                $post = $_POST;
                ksort($post, SORT_STRING);
				$authURL = array();
				foreach($post as $k=>$r)
				{
					$authURL[] = $k.'='.$r;
				}
				$authURL = implode('&',$authURL);
                //$authURL = http_build_query($post, '', '&', PHP_QUERY_RFC3986);
                $sign = md5($authURL.$appSecret);
                
                if(!($headers['SIGN'] && strtolower($headers['SIGN']) == $sign))
                {
                    AjaxOutput::error("鉴权不正确，拒绝访问");
                }
            }
            else
            {
                AjaxOutput::error("appKey不正确，拒绝访问");
            }
        }
    }
}
