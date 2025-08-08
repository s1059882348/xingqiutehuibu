<?php
/**
 * 后台账号管理.
 *
 * @author 张超
 */

namespace Controllers\Admin;

use Phalcon\Validation;
use Phalcon\Validation\Validator\Regex;
use Phalcon\Validation\Validator\PresenceOf;

class AdminuserController extends ControllerBase
{
    /**
     * 账号页面.
     *
     * @return [type] [description]
     */
    public function indexAction()
    {
        $params['page'] = $this->request->getQuery('page', 'int', 1);
        $params['pcount'] = $this->request->getQuery('pcount', 'int', 10);
        $params['keyword'] = $this->request->getQuery('keyword', 'string');

        $data = \AdminUser::adminGetList($params['keyword'], $params['page'], $params['pcount']);
        foreach ($data['data'] as &$user) {
            $role = \AclGroup::findFirst(array(
                'columns' => 'title',
                'conditions' => 'role = :role:',
                'bind' => array('role' => $user['role']),
            ));
            $role = $role ? $role->toArray() : array();
            $user['role_name'] = $role['title'];
        }
        $page = new \page();
        $page = $page->maxnum($data['sum'], $params['pcount'])->show('page_bootstrap');

        $this->view->data = $data['data'];
        $this->view->sum = $data['sum'];
        $this->view->page = $page;
        $this->view->params = $params;
    }

    /**
     * 删除.
     *
     * @return [type] [description]
     */
    public function ajaxDelAction()
    {
        $params['id'] = $this->request->getPost('id', 'int');
        if ($params['id'] == 1) {
            throw new \Exception('不允许删除超级管理员', 1);
        }
        if ($params['id'] <= 0) {
            throw new \Exception('id不合法', 1);
        }

        $res = \AdminUser::adminDelOne($params['id']);
        if (!$res) {
            throw new \Exception('操作失败', 1);
        }

        \AjaxOutput::success();
    }

    /**
     * 新建/编辑.
     *
     * @return [type] [description]
     */
    public function editAction()
    {
        $params['id'] = $this->request->getQuery('id', 'int');
        $roles = \AclGroup::find('status = 1')->toArray();
        $this->view->roles = $roles;
        $this->view->obj = \AdminUser::adminGetOne($params['id']);
        $this->view->params = $params;
    }

    /**
     * 保存.
     *
     * @return [type] [description]
     */
    public function ajaxEditPostAction()
    {
        $params['id'] = $this->request->getPost('id', 'int');
        $params['name'] = $this->request->getPost('name', 'string');
        $params['image'] = $this->request->getPost('image', 'string');
        $params['realname'] = $this->request->getPost('realname', 'string');
        $password = $this->request->getPost('pwd', 'string');
        $params['role'] = $this->request->getPost('role', 'string');
        if (!$params['name']) {
            throw new \Exception('用户名不能为空', 1);
        }
        if($params['id'] == 1){
            $params['role'] = 'root';
        }
        $res = \AdminUser::adminSave($params['id'], $params['name'], $params['image'], $params['realname'], $params['role'], $password);
        if (!$res) {
            throw new \Exception('操作失败', 1);
        }
        \AjaxOutput::success();
    }

    /**
     * 修改密码
     */
    public function ajaxUpdatePasswordAction()
    {
        $uid = $this->request->getPost('uid', 'int');
        $oldPassword = $this->request->getPost('old', 'string', '');
        $password = $this->request->getPost('password', 'string');
        $rePassword = $this->request->getPost('repassword', 'string');

        if ($password != $rePassword) {
            throw new \Exception('两次输入的密码不一致', 1);
        }
//        if (strlen($password) < 8) {
//            throw new \Exception('密码长度不少于8位', 1);
//        }
//        if (!preg_match('/\d+/', $password) || !preg_match('/[a-z]+/', $password) || !preg_match('/[A-Z]+/', $password)) {
//            throw new \Exception('密码至少包含一位数字，小写字母，大写字母', 1);
//        }
        $isLogin = \AdminUser::isLogined();
        if (!$isLogin) {
            throw new \Exception('还未登录，非法操作', ERROR_NOTLOGIN);
        }

        if (!empty($oldPassword)) {
            $equal = \AdminUser::adminCheckPassword($uid, $oldPassword);
            if (!$equal) {
                throw new \Exception('您输入的原始密码不正确', 1);
            }
        }

        $result = \AdminUser::adminUpdatePassword($uid, $password);
        if (!$result) {
            throw new \Exception('修改密码失败', 1);
        }

        \AjaxOutput::success();
    }

    /**
     * 修改密码
     */
    public function passwordAction()
    {
        $uid = \AdminUser::getId();
        $this->view->uid = $uid;
    }

    //角色管理
    public function groupAction()
    {
        $sql = "SELECT * FROM \AclGroup ORDER BY sort ASC";
        $group = $this->modelsManager->executeQuery($sql);
        $this->view->group = $group->toArray();
    }

    public function setGroupAction()
    {
        if ($this->request->getQuery('id') == '1') {
            $this->dispatcher->forward(array(
                'controller' => 'index',
                'action' => 'info',
                'params' => array('title' => 'Error', 'message' => '不允许对超级管理员授权'),
            ));
        }
        $id = $this->request->getQuery('id', 'int');
        $resource = \AclResource::find(array(
            'columns' => 'id,name,pid',
        ))->toArray();
        $group = \AclGroup::findFirst(array(
            $id, 'columns' => 'id,title,resource',
        ))->toArray();
        $resourceIds = explode(',', $group['resource']);
        $data = \Tree::treeRule($resource);
        $data = \Tree::treeState($data, $resourceIds);
        $this->view->resource = json_encode($data);
        $this->view->id = $id;
        $this->view->rolename = $group['title'];
    }

    //角色权限设置
    public function ajaxSetGroupAction()
    {
        $resIds = $this->request->getPost('resid');
        $id = $this->request->getPost('id', 'int');
        if ($id == 1) {
            \AjaxOutput::error('不允许对超级管理员授权');
        }
        $group = \AclGroup::findFirst($id);
        $group->resource = $resIds;
        if ($group->save() == false) {
            \AjaxOutput::error('授权失败');
        }
        $this->cache->delete('acl');
        \AjaxOutput::success(array('error_msg' => '授权成功'));
    }

    /**
     * 编辑/新增角色.
     */
    public function ajaxEditGroupAction()
    {
        if ($this->request->isPost() && $this->request->getPost('addEditGroup')) {
            if ($this->request->getPost('id') == '1') {
                \AjaxOutput::error('不允许对超级管理员修改');
            }
            $validation = new Validation();
            $validation->add('title', new PresenceOf(array(
                'message' => '角色名称不能为空',
            )))
                ->add('title', new Regex(array(
                    'message' => '角色名称必须是中文',
                    'pattern' => '/^[\x{4e00}-\x{9fa5}]+$/u',
                )))
                ->add('role', new PresenceOf(array(
                    'message' => '角色英文名称不能为空',
                )))
                ->add('role', new Regex(array(
                    'message' => '角色英文名称必须是英文字符串',
                    'pattern' => '/^[A-Za-z]+$/',
                )))
                ->add('sort', new PresenceOf(array(
                    'message' => '排序数不能为空',
                )))
                ->add('sort', new Regex(array(
                    'message' => '排序数必须是整数',
                    'pattern' => '/^[1-9]\d*$/',
                )));
            $messages = $validation->validate($this->request->getPost());
            if (count($messages)) {
                $str = '';
                foreach ($messages as $message) {
                    $str .= $message.'!<br>';
                }
                \AjaxOutput::error($str);
            } else {
                $group = new \AclGroup();
                if ($this->request->getPost('id')) {
                    $group->id = $this->request->getPost('id', 'int');
                }
                $group->title = $this->request->getPost('title', 'string');
                $group->role = $this->request->getPost('role', 'string');
                $group->status = $this->request->getPost('status', 'int');
                $group->sort = $this->request->getPost('sort', 'int');
                if ($group->save() != false) {
                    $this->cache->delete('acl');
                    \AjaxOutput::success(array('id' => $group->id));
                }
                \AjaxOutput::error('提交失败');
            }
        }
    }

    /**
     * 编辑角色view.
     */
    public function editGroupAction()
    {
        $id = $this->request->getQuery('id', 'int');
        if ($id == '1') {
            $this->dispatcher->forward(array(
                'controller' => 'index',
                'action' => 'info',
                'params' => array('title' => 'Error', 'message' => '不允许对超级管理员授权'),
            ));
        }
        if ($id) {
            $sql = "SELECT * FROM \AclGroup WHERE id = :id:";
            $thisGroup = $this->modelsManager->executeQuery($sql, array(
                'id' => $id,
            ))->getFirst();
            $this->view->thisgroup = $thisGroup->toArray();
        }
    }

    //删除角色
    public function ajaxDelGroupAction()
    {
        $id = $this->request->getPost('id', 'int');
        $group = \AclGroup::findFirst($id);
        if ($id == '1') {
            \AjaxOutput::error('不允许删除超级管理员');
        }
        if ($group->delete() == false) {
            \AjaxOutput::error('操作失败');
        }
        $this->cache->delete('acl');
        \AjaxOutput::success();
    }

    public function searchByNicknameAction()
    {
        $keyWord = $this->request->getPost('keyword', 'string');
        $userList = \AdminUser::find([
            'conditions' => "nickname LIKE '%{$keyWord}%' and stat=1",
            'limit' => 10,
        ], true);
        foreach ($userList as &$value) {
            $value['title'] = $value['nickname'];
        }
//        \String::p($userList);die;
        \AjaxOutput::success(array('data' => $userList));
    }



}
