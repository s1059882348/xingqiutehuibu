<?php

class IndexController extends ControllerBase
{
    public function initialize()
    {
        $this->view->disableLevel(\Phalcon\Mvc\View::LEVEL_AFTER_TEMPLATE);
    }

    /**
     * 首页.
     *
     * @return [type] [description]
     */
    public function indexAction()
    {
        //header('Location:'.BASE_URI.'admin/index');
        //return false;
    }

    /**
     * 提示信息页.
     *
     * @return [type] [description]
     */
    public function infoAction()
    {
        $params = $this->dispatcher->getParams();
        $this->view->title = $params['title'];
        $this->view->message = $params['message'];
    }

    /**
     * 下载页.
     *
     * @return [type] [description]
     */
    public function downloadAction()
    {
        $ua = $_SERVER['HTTP_USER_AGENT'];
        $f = $this->request->getQuery('f');

        //ios
        if ($f == 'iOS') {
            header('Location: https://itunes.apple.com/us/app/you-yan/id1031149843?l=zh&ls=1&mt=8');
        }
        //微信或其他移动设备
        elseif (\UserAgent::inWeixin() || \UserAgent::isMobile()) {
            header('Location: http://a.app.qq.com/o/simple.jsp?pkgname=com.ifeng.art');
        }
        //PC
        else {
            header('Location: http://android.myapp.com/myapp/detail.htm?apkName=com.ifeng.art');
        }

        $this->response->send();
    }
}
