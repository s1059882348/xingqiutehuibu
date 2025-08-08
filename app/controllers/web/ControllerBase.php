<?php
namespace Controllers\Web;
class ControllerBase extends \Phalcon\Mvc\Controller
{

    public function initialize()
    {
//        $this->cache = \Phalcon\Di::getDefault()->get('cache');
//        $data = $this->request->getHeaders();
//        session_start();
//        setcookie(session_name(), session_id(), time() + 3600*24*365, BASE_URI);//session长期有效
//
//        if(!$_SESSION['Devid']){
//            $_SESSION['Devid'] = $data['Devid'];
//        }
//        if(!$_SESSION['uid']) {
//            if ($data['Sessionid']) {
//                $uid = $this->cache->get($data['Sessionid']);
//                $this->session->set('uid', $uid);
//            }
//        }
//        session_write_close();
    }
    
    public function afterExecuteRoute()
    {
        $this->view->setViewsDir($this->view->getViewsDir() . 'web/');//setViewsDir也会一并对LayoutsDir生效
        $this->view->setRenderLevel(\Phalcon\Mvc\View::LEVEL_ACTION_VIEW);
    }
}
