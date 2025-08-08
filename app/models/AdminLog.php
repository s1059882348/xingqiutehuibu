<?php

class AdminLog extends \Phalcon\Mvc\Model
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
     * @Column(type="string", length=255, nullable=false)
     */
    public $url;

    /**
     * @var string
     * @Column(type="string", nullable=false)
     */
    public $data;

    /**
     * @var int
     * @Column(type="integer", length=8, nullable=true)
     */
    public $admin_id;

    /**
     * @var string
     * @Column(type="string", length=15, nullable=false)
     */
    public $ip;

    /**
     * @var string
     * @Column(type="string", nullable=false)
     */
    public $time;

    /**
     * @var float
     * @Column(type="double", nullable=true)
     */
    public $dur;


    public static $notLogAction = [];

    /**
     * Initialize method for model.
     */
    public function initialize()
    {
    }

    /**
     * Returns table name mapped in the model.
     *
     * @return string
     */
    public function getSource()
    {
        return 'xm_admin_log';
    }

    /**
     * BeforeSave.
     */
    public function beforeSave()
    {
        $this->time = date('Y-m-d H:i:s', time());
        $this->admin_id = AdminUser::getId();
        $this->url = $_SERVER['REQUEST_URI'];
        $this->data = json_encode($_POST);
        $this->ip = \Request::get_clientip();
        $this->dur = sprintf('%7.3f', microtime(true) - MICROTIME);
    }

    /**
     * Allows to query a set of records that match the specified conditions.
     *
     * @param mixed $parameters
     *
     * @return AdminLog[]|AdminLog
     */
    public static function find($parameters = null)
    {
        return parent::find($parameters);
    }

    /**
     * Allows to query the first record that match the specified conditions.
     *
     * @param mixed $parameters
     *
     * @return AdminLog
     */
    public static function findFirst($parameters = null)
    {
        return parent::findFirst($parameters);
    }

    public static function logSave()
    {
        $key = \Setting::$system_key;
        $setting = \Setting::getSetting($key);
        // 设置不启用操作日志记录
        if (!$setting['enableadminlog']) {
            return false;
        }
        if (!in_array($_SERVER['REQUEST_URI'], self::$notLogAction)) {
            $adminlog = new \AdminLog();
            $adminlog->save();
        }
    }

    /**
     * 列表获取.
     *
     * @param int    $page
     * @param int    $pcount
     * @param string $keyword
     *
     * @return array
     */
    public static function adminGetPageList($page = 1, $pcount = 10, $options = array())
    {

        $where = [];
        $bind = [];
        if (!empty($options['keywords'])) {
            if ($options['type'] == 1) {
                $where[] = 'url like :keywords:';
                $bind['keywords'] = '%'.$options['keywords'].'%';
            } elseif ($options['type'] == 2) {
                $where[] = 'ip like :keywords:';
                $bind['keywords'] = '%'.$options['keywords'].'%';
            } elseif ($options['type'] == 3) {
                $admin = \AdminUser::findFirst(['name = :keywords:', 'bind' => ['keywords' => $options['keywords']]]);
                if ($admin) {
                    $where[] = 'admin_id = '.$admin->id;
                }
            }
        }
        if (empty($options['starttime']) && empty($options['endtime']) && !empty($options['range'])) {
            $range = date('Y-m-d H:i:s', time() - 86400 * $options['range']);
            $where[] = "time > '{$range}'";
        }
        if (!empty($options['starttime'])) {
            $where[] = "time > '{$options['starttime']}'";
        }
        if (!empty($options['endtime'])) {
            $where[] = "time < '{$options['endtime']}'";
        }
        $condition = '';
        if (!empty($where)) {
            $condition = implode(' and ', $where);
        }
        $data = self::find(
            [
                $condition,
                'bind' => $bind,
                'offset' => ($page - 1) * $pcount,
                'limit' => $pcount,
                'order' => 'id desc',
            ]
        )->toArray();
        $sum = self::count([$condition, 'bind' => $bind]);
        $data = self::output($data);

        return ['data' => $data, 'sum' => $sum];
    }

    public static function output($data)
    {
        if (empty($data)) {
            return $data;
        }

        foreach ($data as $key => $value) {
            $admin = \AdminUser::findFirstById($value['admin_id']);
            if ($admin) {
                $data[$key]['name'] = $admin->name;
            }
            $url = preg_replace('/(.*)\?+.*/', '\\1', $value['url']);
            $url = explode('/', $url);
            $data[$key]['info'] = AclResource::getUrlInfo($url[2],$url[3]);
        }

        return $data;
    }

//    public static function cron()
//    {
//        $time = time() - 7776000; // 86400 * 90
//        $db = \Phalcon\Di::getDefault()->get('db');
//
//        return $db->execute("DELETE FROM xm_admin_log WHERE `time` < FROM_UNIXTIME($time)");
//    }

    public static function delAll($range)
    {
        $range = intval($range);
        $limit = date('Y-m-d H:i:s', TIME - $range * 86400);
        $where = "`time`<'$limit'";
        $db = \Phalcon\Di::getDefault()->get('db');

        return $db->execute("DELETE FROM xm_admin_log WHERE $where");
    }
}
