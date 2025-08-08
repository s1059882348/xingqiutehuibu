<?php
/**
 * @CreateTime: 2016/5/12 14:01
 * @Author: iteny <8192332@qq.com>
 * @blog: http://itenyblog.com
 */
use Phalcon\Mvc\Model;

class AclResource extends Model
{
    public $id;
    public $name;
    public $controller;
    public $action;
    public $isshow;
    public $pid;
    public $sort;
    public $icon;

    /**
     * @return mixed
     */
    public function getAction()
    {
        return strtolower($this->action);
    }

    /**
     * @param mixed $action
     */
    public function setAction($action)
    {
        $this->action = $action;
    }

    /**
     * @return mixed
     */
    public function getController()
    {
        return strtolower($this->controller);
    }

    /**
     * @param mixed $controller
     */
    public function setController($controller)
    {
        $this->controller = $controller;
    }

    /**
     * @return mixed
     */
    public function getIcon()
    {
        return $this->icon;
    }

    /**
     * @param mixed $icon
     */
    public function setIcon($icon)
    {
        $this->icon = $icon;
    }

    /**
     * @return mixed
     */
    public function getId()
    {
        return $this->id;
    }

    /**
     * @param mixed $id
     */
    public function setId($id)
    {
        $this->id = $id;
    }

    /**
     * @return mixed
     */
    public function getIsshow()
    {
        return $this->isshow;
    }

    /**
     * @param mixed $isshow
     */
    public function setIsshow($isshow)
    {
        $this->isshow = $isshow;
    }

    /**
     * @return mixed
     */
    public function getName()
    {
        return $this->name;
    }

    /**
     * @param mixed $name
     */
    public function setName($name)
    {
        $this->name = $name;
    }

    /**
     * @return mixed
     */
    public function getPid()
    {
        return $this->pid;
    }

    /**
     * @param mixed $pid
     */
    public function setPid($pid)
    {
        $this->pid = $pid;
    }

    /**
     * @return mixed
     */
    public function getSort()
    {
        return $this->sort;
    }

    /**
     * @param mixed $sort
     */
    public function setSort($sort)
    {
        $this->sort = $sort;
    }

    public function columnMap()
    {
        return array(
            'id' => 'id',
            'name' => 'name',
            'controller' => 'controller',
            'action' => 'action',
            'isshow' => 'isshow',
            'pid' => 'pid',
            'sort' => 'sort',
            'icon' => 'icon',
        );
    }

    public function getSource()
    {
        return 'xm_acl_resource';
    }

    public function initialize()
    {
        $this->useDynamicUpdate(true);
    }

    /**
     * 新建/编辑.
     *
     * @param [type] $id    [description]
     * @param [type] $cate  [description]
     * @param [type] $name  [description]
     * @param [type] $fixed [description]
     * @param [type] $order [description]
     *
     * @return [type] [description]
     */
    public static function adminSave($params)
    {
        if ($params['id']) {
            $resource = self::findFirstById($params['id']);
            $resource->name = $params['name'];
            $resource->controller = $params['controller'];
            $resource->action = $params['action'];
            $resource->sort = $params['sort'];
            $resource->pid = $params['pid'];
            $resource->isshow = $params['isshow'];
            $res = $resource->save();
            if (!$res) {
                return false;
            }

            return $params['id'];
        } else {
            $resource = new \AclResource();
            $resource->name = $params['name'];
            $resource->controller = $params['controller'];
            $resource->action = $params['action'];
            $resource->sort = $params['sort'];
            $resource->pid = $params['pid'];
            $resource->isshow = $params['isshow'];
            $res = $resource->save();
            $id = $res ? $resource->id : 0;
            if (!$id) {
                return false;
            }

            return $id;
        }
    }

    /**
     * 菜单的修改.
     *
     * @param array $data
     */
    public static function addmenu(array $data)
    {
        $acl = new self();
        foreach ($data as $k => $v) {
            $acl->data($v);
        }
    }

    public function data($v)
    {
        $acl = new self();
        $data['name'] = $v['name'];
        if ($acl->save($data)) {
            $res = self::findFirst($acl->id);
            $data1['sort'] = $acl->id;
            $res->save($data1);
            $pid = $res->id;
        }
        foreach ($v['child'] as $key => $va) {
            $this->hah($va, $pid);
        }
    }

    public function hah($va, $pid)
    {
        $acl = new self();
        var_dump($pid);
        $data2['name'] = $va['name'];
        $paths = explode('/', $va['url']);
        $data2['controller'] = $paths[1];
        $data2['action'] = $paths[2];
        $data2['pid'] = $pid;
        if ($acl->save($data2)) {
            $res = self::findFirst($acl->id);
            $data3['sort'] = $acl->id;
            $res->save($data3);
        }
    }

    static function getUrlInfo($controller,$action){
        $info = '';
        $data = self::findFirst("controller = '{$controller}' and action = '{$action}'");
        if($data){
            $info = $data->name;
            $parent = self::findFirst("id = {$data->pid}");
            if($parent){
                $info = $parent->name.'->'.$info;
            }
        }

        return $info;
    }

}
