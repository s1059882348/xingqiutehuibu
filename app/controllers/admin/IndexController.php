<?php

namespace Controllers\Admin;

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
        header('Location:'.BASE_URI.'admin/shop/home');

        return false;
    }

    /**
     * 首页，也即是登录页.
     *
     * @return [type] [description]
     */
    public function loginAction()
    {
        $system_name = \Setting::$system_name;
        $this->view->system_name = $system_name;
        $this->view->backURL = $this->request->getQuery('backURL');
    }

    /**
     * 提交登录.
     *
     * @return [type] [description]
     */
    public function ajaxLoginAction()
    {
        $username = $this->request->getPost('username', 'string');
        $password = $this->request->getPost('password', 'string');
        $remember = $this->request->getPost('remember', 'int');
        $code = $this->request->getPost('code');
        $verif = new \Verif();
        $res = $verif->checkCode($code, 1);
        if (!$res) {
            throw new \Exception('验证码输入错误', 1);
        }
        if (!\AdminUser::doLogin($username, $password, $remember)) {
            throw new \Exception('用户名或密码错误', 1);
        }

        \AjaxOutput::success();
    }

    /**
     * 登出.
     *
     * @return [type] [description]
     */
    public function logoutAction()
    {
        \AdminUser::doLogout();
        header('Location:'.BASE_URI.'admin/index');

        return false;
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



}
