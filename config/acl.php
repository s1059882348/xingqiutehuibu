<?php
/**
 * 权限控制
 * 只关心Controller/Admin下面的访问
 * ps:如果要实现多namespace权限控制，需要在resources的Controller名字前加上namespace
 * @var Phalcon
 */
use Phalcon\Acl\Role;
use Phalcon\Acl\Resource;

$cache = \Phalcon\Di::getDefault()->get('cache');
//缓存设置
if(!$cache->exists('acl')) {
    $acl = new \Phalcon\Acl\Adapter\Memory();
    //默认允许访问
    $acl->setDefaultAction(\Phalcon\Acl::ALLOW);
    //查找可用角色组
    $group = \AclGroup::find(array(
        'conditions' => 'status = :status:',
        'order' => 'sort ASC',
        'columns' => 'id,resource,role',
        'bind' => array('status' => 1)
    ));
    //查找所有资源并加入ACL资源列表
    $allResource = \AclResource::find(array(
        'columns' => 'controller, action',
    ));
    foreach($allResource as $res){
        if(!($res->controller && $res->action)) continue;
        if(strpos($res->action, ',') !== false){
            $res->action = explode(',', $res->action);
        }
        $acl->addResource(new Resource(strtolower($res->controller)),strtolower($res->action));
    }
    //遍历角色组
    foreach($group as $role){
        //添加角色到ACL中
        $acl->addRole(new Role($role->role));
        //若该角色无可用资源跳过此次循环
        if(!$role->resource) continue;
        //因默认是允许访问的，此处查找出不允许该角色访问的资源
        $resource = \AclResource::find(array(
            'conditions' => "id NOT IN ({$role->resource})",
            'columns' => 'controller, action'
        ));
        //遍历禁止资源，并deny
        foreach($resource as $res){
            //一级菜单无实际意义，此处做过滤
            if(!($res->controller && $res->action)) continue;
            $acl->deny($role->role,strtolower($res->controller),strtolower($res->action));
        }
    }
    $cache->save('acl',serialize($acl),3600);
}else{
    $acl = unserialize($cache->get('acl'));
}

return $acl;
?>