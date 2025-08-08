<?php

/**
 * 管理员表
 * Class AdminUser.
 */
class AdminUser extends BaseModel
{
    /**
     * @var int
     * @Primary
     * @Identity
     * @Column(type="integer", length=10, nullable=false)
     */
    public $id;

    /**
     * @var string
     * @Column(type="string", length=20, nullable=false)
     */
    public $role;

    /**
     * @var string
     * @Column(type="string", length=20, nullable=false)
     */
    public $name;

    /**
     * @var string
     * @Column(type="string", length=10, nullable=false)
     */
    public $realname;

    /**
     * @var string
     * @Column(type="string", length=512, nullable=false)
     */
    public $image;

    /**
     * @var string
     * @Column(type="string", length=32, nullable=false)
     */
    public $pwd;

    /**
     * @var string
     * @Column(type="string", nullable=false)
     */
    public $create_time;

    /**
     * @var int
     * @Column(type="integer", length=3, nullable=false)
     */
    public $stat;
    /**
     * @var int
     * @Column(type="integer", length=3, nullable=false)
     */
    public $tableName = 'admin';

    public static $salt = 'r0eNkmsGYLFSwqoBhSocKo2k';
    private static $sessionKey = '_info';
    private static $sessionShopKey = '_shop_info';

    /**
     * Initialize method for model.
     */
    public function initialize()
    {
        $this->setSource('xm_admin');
    }

    /**
     * 登录操作.
     *
     * @param [type] $name [description]
     * @param [type] $pwd  [description]
     *
     * @return [type] [description]
     */
    public static function doLogin($name, $pwd, $remember=0)
    {
        $pwd = md5(self::$salt.$pwd);
        $userInfo = self::findFirst([
            'conditions' => 'name=:name: AND pwd=:pwd:',
            'bind' => [
                'name' => $name,
                'pwd' => $pwd,
            ],
        ]);
        if ($userInfo) {
            $userInfo = $userInfo->toArray();
            if ($userInfo['stat'] == 0) {
                throw new \Exception('该用户已被删除', 1);
            }
            session_start();
            $_SESSION[self::$sessionKey] = $userInfo;
            session_write_close();
            if ($remember) {
                //用户登录信息加密
                $user = array('username'=>$name,'password'=>$pwd);
                $user = serialize($user);
                setcookie('user_info', $user, time() + 24 * 3600 * 30, '/', '', false, true);
            }
            return $userInfo['id'];
        }

        return false;
    }

    /**
     * 登出操作.
     *
     * @return [type] [description]
     */
    public static function doLogout()
    {
        session_start();
        unset($_SESSION[self::$sessionKey]);
        session_write_close();
        setcookie('user_info', '', time() - 3600, '/');
    }

    /**
     * 是否登录.
     *
     * @return bool [description]
     */
    static function isLogined()
    {
        session_start();
        if(empty($_SESSION[self::$sessionKey])){    //检查一下session是不是为空
            if(empty($_COOKIE['user_info'])){  //如果session为空，并且用户没有选择记录登录状
                return false;
            }else{   //用户选择了记住登录状态
                $user_info = $_COOKIE['user_info'];
                $user_info = unserialize($user_info);
                $userInfo = self::findFirst([
                    "conditions" => "name=:name: AND pwd=:pwd:",
                    "bind" => [
                        'name' => $user_info['username'],
                        'pwd' => $user_info['password']
                    ]
                ]);
                if ($userInfo) {
                    $userInfo = $userInfo->toArray();
                    $_SESSION[self::$sessionKey] = $userInfo;
                    session_write_close();
                    return true;
                }else{
                    return false;
                }
            }
        }else{
            return true;
        }
    }

    public static function getId()
    {
        session_start();

        return $_SESSION[self::$sessionKey]['id'];
    }

    public static function getRole()
    {
        session_start();

        return $_SESSION[self::$sessionKey]['role'];
    }

    public static function getInfo()
    {
        session_start();

        return $_SESSION[self::$sessionKey];
    }

    /**
     * 获取登录页URL.
     *
     * @return [type] [description]
     */
    public static function getLoginUrl()
    {
        $backUrl = Phalcon\DI::getDefault()->getRequest()->getScheme().'://'.$_SERVER['HTTP_HOST'].$_SERVER['REQUEST_URI'];

        return BASE_URI.'admin/index/login?backURL='.urlencode($backUrl);
    }

    /**
     * 使用Phalcon\acl检查授权.
     *
     * @param [type] $path [description]
     *
     * @return bool [description]
     */
    public static function isPageAuthed($controller, $action)
    {
        $acl = \Phalcon\Di::getDefault()->get('acl');

        return self::getRole() == 'root' ? true : $acl->isAllowed(self::getRole(), $controller, $action);
    }

    //////////////////////////////后台

    /**
     * 检查密码
     *
     * @param [type] $old_pwd [description]
     *
     * @return [type] [description]
     */
    public static function checkPassword($old_pwd)
    {
        if (!$old_pwd) {
            return false;
        }
        $info = self::getInfo();
        if (self::getPasswordHash($old_pwd) === $info['pwd']) {
            return true;
        } else {
            return false;
        }
    }

    /**
     * 更新密码
     *
     * @param [type] $pwd [description]
     *
     * @return [type] [description]
     */
    public static function updatePassword($pwd)
    {
        $pwdHash = self::getPasswordHash($pwd);
        $res = self::findFirst('id='.self::getId());
        if ($res) {
            $res->pwd = $pwdHash;
            if ($res->save()) {
                return  self::setInfo('pwd', $pwdHash);
            }
        }

        return false;
    }

    public static function updateLogo($logo)
    {
        $res = self::findFirst('id='.self::getId());
        if ($res) {
            $res->logo = $logo;
            if ($res->save()) {
                return  self::setInfo('logo', $logo);
            }
        }

        return false;
    }

    /**
     * 设置session中的值
     *
     * @param [type] $key   [description]
     * @param [type] $value [description]
     */
    public static function setInfo($key, $value)
    {
        session_start();
        $_SESSION[self::$sessionKey][$key] = $value;
        session_write_close();
        return true;
    }

    /**
     * 返回密码的hash值
     *
     * @param [type] $oriPassword 明文密码
     *
     * @return [type] [description]
     */
    private static function getPasswordHash($oriPassword)
    {
        return md5(self::$salt.$oriPassword);
    }

    /**
     * 获取后台用户.
     *
     * @param [type] $keyword [description]
     * @param [type] $p       [description]
     * @param [type] $pcount  [description]
     *
     * @return [type] [description]
     */
    public static function adminGetList($keyword, $p, $pcount, $is_custom = 0)
    {
        $where = 'name like :keyword:';
        $bind = [
            'keyword' => "%{$keyword}%",
        ];
        $admins = self::find([
            'conditions' => $where,
            'bind' => $bind,
            'offset' => ($p - 1) * $pcount,
            'limit' => $pcount,
        ]);
        $data['data'] = $admins->toArray();
        $data['sum'] = self::count([$where,'bind' => $bind]);

        return $data;
    }

    /**
     * 用户查询.
     */
    public static function adminlist($id)
    {
//        return self::findFirst("id={$id} and stat=1")->toArray();
        $data = self::findFirst("id={$id} and stat=1");
        if ($data) {
            $data = $data->toArray();
        } else {
            $data = array();
        }

        return $data;
    }

    /**
     * 删除。真删除.
     *
     * @param [type] $id [description]
     *
     * @return [type] [description]
     */
    public static function adminDelOne($id)
    {
        $re = self::findFirst("id={$id}");
        if ($re) {

            return $re->delete();
        }

        return false;
    }

    /**
     * 删除。假删.
     *
     * @param $id
     *
     * @return bool
     */
    public static function adminDelOnes($id, $stat)
    {
        $re = self::findFirst("id={$id}");
        if ($re) {
            $re->stat = $stat;
            $re->del_time = time();

            return $re->save();
        }

        return false;
    }

    /**
     * 获取单个.
     *
     * @param [type] $id [description]
     *
     * @return [type] [description]
     */
    public static function adminGetOne($id)
    {
        if ($id) {
            $re = self::findFirst("id={$id}");
        }
        if ($re) {
            $re = $re->toArray();
        }

        return $re;
    }

    /**
     * 保存.
     *
     * @param [type] $id       [description]
     * @param [type] $name     [description]
     * @param [type] $image    [description]
     * @param [type] $realname [description]
     * @param [type] $nickname [description]
     * @param [type] $role     [description]
     *
     * @return [type] [description]
     */
    public static function adminSave($id, $name, $image, $realname, $role, $password = '', $is_custom = 0)
    {
        if ($id) {
            self::chackadminuser($id, $name, $realname);
            $re = self::findFirst('id='.$id);
            $re->image = $image;
            $re->name = $name;
            $re->realname = $realname;
            $re->role = $role;
            $res = $re->save();
        } else {
            if (self::checkname($name)) {
                throw new \Exception('用户名已被使用', 1);
            }
            if (self::checkrealname($realname)) {
                throw new \Exception('真实名字已被使用', 1);
            }

            if ($password) {
                $pwd = md5(self::$salt.$password);
            } else {
                $pwd = md5(self::$salt.$GLOBALS['config']['adminUserDefaultPassword']);
            }
            $re = new self();
            $re->create_time = date('Y-m-d H:i:s');
            $re->image = $image;
            $re->name = $name;
            $re->realname = $realname;
            $re->role = $role;
            $re->pwd = $pwd;
            $res = $re->save();
        }

        return $res ? $re->id : $res;
    }

    public static function adminCheckPassword($uid, $oldPassword)
    {
        $info = self::adminGetOne($uid);
        if ($info['pwd'] === md5(self::$salt.$oldPassword)) {
            return true;
        }

        return false;
    }

    public static function adminUpdatePassword($uid, $newPassword)
    {
        $newPassword = self::getPasswordHash($newPassword);
        $re = self::findFirst('id='.$uid);
        $re->pwd = $newPassword;
        $res = $re->save();

        return $res;
    }

    ///////////////////////////////////前台

    /**
     * 获取单个.
     *
     * @param [type] $id [description]
     *
     * @return [type] [description]
     */
    public static function getOne($id)
    {
        if (empty($id)) {
            return false;
        }
        $obj = self::findFirst("id =$id");
        if (!$obj) {
            return false;
        }

        return self::filter($obj->toArray());
    }

    /**
     * 验证用户名是否重复.
     *
     * @param type $stat 1验证用户名，2验证真实名字， 3验证昵称的
     * @param type $name
     */
    public static function checkname($name)
    {
        $re = self::findFirst([
            'conditions' => 'name = :name:',
            'bind' => [
                'name' => $name,
            ],
        ]);

        return $re ? true : false;
    }

    /**
     * 验证用户名是否重复.
     *
     * @param type $stat 1验证用户名，2验证真实名字， 3验证昵称的
     * @param type $name
     */
    public static function checkrealname($name)
    {
        $re = self::findFirst([
            'conditions' => 'realname = :name:',
            'bind' => [
                'name' => $name,
            ],
        ]);

        return $re ? true : false;
    }

    /**
     * 修改的时候验证
     *
     * @param type $stat 1验证用户名，2验证真实名字， 3验证昵称的
     * @param type $name
     */
    public static function chackadminuser($id, $name, $realname)
    {
        $res = self::findFirst('id='.$id);
        if (!$res) {
            throw new \Exception('用户不存在', 1);
        }
        $res = $res->toArray();
        if ($res['name'] != $name) {
            if (self::checkname($name)) {
                throw new \Exception('用户名已被使用', 1);
            }
        }
        if ($res['realname'] != $realname) {
            if (self::checkrealname($realname)) {
                throw new \Exception('真实名字已被使用已被使用', 1);
            }
        }
    }

    /**
     * 根据多个id获取.
     *
     * @param [type] $ids   [description]
     * @param bool   $assoc [是否返回以id为key的关联数组]
     *
     * @return [type] [description]
     */
    public static function getListByIds($ids, $assoc = false)
    {
        $res = static::getByIds($ids);
        if ($assoc) {
            $data = array();
            foreach ($res as $key => $value) {
                $data[$value['id']] = $value;
                unset($res[$key]);
            }

            return $data;
        }

        return $res;
    }

    /**
     *根据id获取用户列表.
     *
     * @param array $ids
     *
     * @return mixed
     */
    public static function getByIds(array $ids)
    {
        return parent::find([
            'conditions' => 'id IN ({ids:array}) AND stat=1',
            'bind' => [
                'ids' => array_values($ids),
            ],
        ])->toArray();
    }

    /**
     * 过滤.
     *
     * @param [type] $obj [description]
     *
     * @return [type] [description]
     */
    public static function filter($obj)
    {
        if (empty($obj)) {
            return (object) $obj;
        }

        return array(
            'id' => (int) $obj['id'],
            'nickname' => $obj['realname'],
            'realname' => $obj['nickname'],
            'image' => $obj['image'],
        );
    }

    /**
     * Allows to query a set of records that match the specified conditions.
     *
     * @param mixed $parameters
     * @param mixed $toArray    toArray=true时，返回数组，并且将空头像替换成默认头像图片
     *
     * @return Adminuser[]
     */
    public static function find($parameters = null, $toArray = false)
    {
        $data = parent::find($parameters);
        if ($toArray) {
            $data = $data->toArray();
            $ids = [];
            foreach ($data as $k => $r) {
                if (empty($r['image'])) {
                    $data[$k]['image'] = URL_PREFIX.'assets/img/default-head-2x.png';
                } elseif (strpos($data[$k]['image'], 'jmtv.cn')) {
                    $image = $data[$k]['image'];
                    $image = APP_PATH.'public/'.preg_replace("/https?:\/\/[^\/]*\//", '', $image);
                    if (!file_exists($image)) {
                        $data[$k]['image'] = URL_PREFIX.'assets/img/default-head-3x.png';
                        $ids[] = $data[$k]['id'];
                    }
                }
            }
            if (!empty($ids)) {
                // $db = \Phalcon\Di::getDefault()->get('db');
                // $sql = "UPDATE `xm_user` SET `image` = '' WHERE id in (".implode(',',$data->id).")";
                // $result = $db->query($sql);
            }
        }

        return $data;
    }

    /**
     * Allows to query the first record that match the specified conditions.
     *
     * @param mixed $parameters
     *
     * @return Adminuser
     */
    public static function findFirst($parameters = null)
    {
        $data = parent::findFirst($parameters);
        if ($data) {
            if (empty($data->image)) {
                $data->image = URL_PREFIX.'assets/img/default-head-3x.png';
            } elseif (strpos($data->image, 'jmtv.cn')) {
                $image = $data->image;
                $image = APP_PATH.'public/'.preg_replace("/https?:\/\/[^\/]*\//", '', $image);
                // var_dump($image);var_dump(!file_exists($image));exit;
                if (!file_exists($image)) {
                    $data->image = URL_PREFIX.'assets/img/default-head-3x.png';
                    //头像文件不存在，更新头像为空
                    // $db = \Phalcon\Di::getDefault()->get('db');
                    // $sql = "UPDATE `xm_user` SET `image` = '' WHERE id=".$data->id;
                    // $result = $db->query($sql);
                }
            }
        }

        return $data;
    }


    //商家登录
    public static function shopLogin($name, $pwd, $remember=0)
    {
        $pwd = md5(self::$salt.$pwd);
        $userInfo = self::findFirst([
            'conditions' => 'name=:name: AND pwd=:pwd:',
            'bind' => [
                'name' => $name,
                'pwd' => $pwd,
            ],
        ]);
        if ($userInfo) {
            $userInfo = $userInfo->toArray();
            if ($userInfo['stat'] == 0) {
                throw new \Exception('该账号已被删除', 1);
            }
            session_start();
            $sessionid = session_id();
            $_SESSION[self::$sessionShopKey] = $userInfo;
            session_write_close();

            if ($remember) {
                setcookie(session_name(), $sessionid, time() + 24 * 3600 * 30, BASE_URI);
            }
            return $sessionid;
        }

        return false;
    }

    /**
     * 登出操作.
     *
     * @return [type] [description]
     */
    public static function shopLogout($sessionid)
    {
        session_id($sessionid);
        session_start();
        unset($_SESSION[self::$sessionShopKey]);
        session_write_close();
        return true;
    }

    /**
     * 是否登录.
     *
     * @return bool [description]
     */
    public static function shopIsLogined($sessionid)
    {
        session_id($sessionid);
        session_start();
        $data = !empty($_SESSION[self::$sessionShopKey]);
        session_write_close();
        return $data;
    }

    public static function getAdminId($sessionid)
    {
        session_id($sessionid);
        session_start();
        $data = $_SESSION[self::$sessionShopKey]['id'];
        session_write_close();
        return $data;
    }

    public static function getShopInfo($sessionid)
    {
        session_id($sessionid);
        session_start();
        $data = $_SESSION[self::$sessionShopKey];
        session_write_close();
        return $data;
    }



}
