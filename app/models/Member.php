<?php

/**
 * Created by PhpStorm.
 * User: 苏异
 * Date: 2020/5/2
 * Time: 12:13
 */
class Member extends \Phalcon\Mvc\Model
{

    public $userid;
    public $openid;
    public $nickname;
    public $avatar;
    public $phone;
    public $gender;
    public $finance;
    public $meituan_name;
    public $elem_name;
    public $regtime;
    public $regip;
    public $token;
    public $level;
    public $vip_ended;
    public $vip_started;
    public $balance;




    /**
     * Returns table name mapped in the model.
     *
     * @return string
     */
    public function getSource()
    {
        return 'xm_member';
    }



    /**
     * Allows to query a set of records that match the specified conditions.
     *
     * @param mixed $parameters
     */
    public static function find($parameters = null)
    {
        return parent::find($parameters);
    }

    /**
     * Allows to query the first record that match the specified conditions.
     *
     * @param mixed $parameters
     */
//    public static function findFirst($parameters = null)
//    {
//        return parent::findFirst($parameters);
//    }


     static $baidu_map_key = '28bcdd84fae25699606ffad27f8da77b';


    //列表
    static function adminGetList($params){
        $where = "userid>0";
        if($params['keyword']){
            $where .= " and nickname like '%{$params['keyword']}%'";
        }

        $list = self::find([
            'conditions' => $where,
            'order'=>'regtime desc',
            'offset' => ($params['page'] - 1) * $params['pcount'],
            'limit' => $params['pcount'],
        ])->toArray();
        $sum = self::count($where);
        $data = ['data'=>$list,'sum'=>$sum];
        return $data;
    }

    //获取单个
    static function getOne($userid){
        if(!$userid){
            return [];
        }
        $data = self::findFirst([
            "userid = :userid:",
            'bind'=>['userid'=>$userid]
        ]);
        if($data){
            return $data->toArray();
        }else{
            return [];
        }
    }

    //列表
    static function adminGetVipList($params){
        $columns = "m.*,sum(vo.payment_amount) as payment_amount";
        $where = "vo.payment_status = 2";
        if($params['keyword']){
            $where .= " and m.nickname like '%{$params['keyword']}%'";
        }
        if($params['status']){
            $where .= " and m.level = {$params['status']}";
        }
        $order = 'm.regtime desc';
        $limit = ($params['page']-1)*$params['pcount'].','.$params['pcount'];
        $sql = "SELECT {$columns} FROM xm_member AS m LEFT JOIN xm_vip_order AS vo ON vo.userid = m.userid
WHERE {$where} GROUP BY m.userid ORDER BY {$order} LIMIT {$limit}";
        $list = \Func::dbFetchAll($sql);
        $sqlnum = "SELECT count(distinct(m.userid)) as num FROM xm_member AS m LEFT JOIN xm_vip_order AS vo ON vo.userid = m.userid
WHERE {$where}";
        $sum = \Func::dbFetchAll($sqlnum);
        $sum = $sum[0]['num'];
        if($list[0]['userid']){
            self::handleRows($list);
        }else{
            $list = [];
        }
        $data = ['data'=>$list,'sum'=>$sum];
        return $data;
    }

    protected function handleRows(&$rows){
        for($i=0;$i<count($rows);$i++){
            //累计优惠金额
            $where = "userid = {$rows[$i]['userid']} and status=5 and is_vip=1";
            $sum_money = \ShopOrder::sum(['column'=>'vip_amount','conditions'=>$where]);
            if($sum_money){
                $rows[$i]['sum_money'] = $sum_money;
            }else{
                $rows[$i]['sum_money'] = 0;
            }
        }
    }

    //分销员列表
    static function adminGetDistributionList($params){
        $columns = "m.*,count(d.userid) as fensi";
        $where = "m.userid > 0";
        if($params['keyword']){
            $where .= " and m.nickname like '%{$params['keyword']}%'";
        }

        $order = 'fensi DESC,regtime ASC';
        $limit = ($params['page']-1)*$params['pcount'].','.$params['pcount'];
        $sql = "SELECT {$columns} FROM xm_member AS m LEFT JOIN xm_distribution AS d ON d.oneagents = m.userid
 WHERE {$where} GROUP BY m.userid HAVING fensi > 0 ORDER BY {$order} LIMIT {$limit}";
        $list = \Func::dbFetchAll($sql);
        $sqlnum = "SELECT COUNT(a.userid) AS num FROM
 (SELECT {$columns} FROM xm_member AS m LEFT JOIN xm_distribution AS d ON d.oneagents = m.userid
 WHERE {$where} GROUP BY m.userid HAVING fensi > 0) AS a";
        $sum = \Func::dbFetchAll($sqlnum);
        $sum = $sum[0]['num'];
        if($list[0]['userid']){
            self::handleRowsD($list);
        }else{
            $list = [];
        }
        $data = ['data'=>$list,'sum'=>$sum];
        return $data;
    }

    protected function handleRowsD(&$rows){
        for($i=0;$i<count($rows);$i++){
            //累计佣金金额
            $where = "userid = {$rows[$i]['userid']} and type=1 and rtype=2";
            $sum_money = \Finance::sum(['column'=>'money','conditions'=>$where]);
            if($sum_money){
                $rows[$i]['amount'] = $sum_money;
            }else{
                $rows[$i]['amount'] = 0;
            }
        }
    }

    //粉丝列表
    static function adminGetFansList($params){
        $columns = "m.*,so.order_sn,so.completed";
        $where = "d.oneagents = {$params['userid']}";
        if($params['keyword']){
            $where .= " and m.nickname like '%{$params['keyword']}%'";
        }

        $order = 'so.completed desc,m.regtime desc';
        $limit = ($params['page']-1)*$params['pcount'].','.$params['pcount'];
        $sql = "SELECT {$columns} FROM xm_member AS m LEFT JOIN xm_distribution AS d ON d.userid = m.userid
LEFT JOIN (SELECT * FROM xm_shop_order where status = 5 ORDER BY completed asc) AS so ON so.userid = m.userid
WHERE {$where} GROUP BY m.userid ORDER BY {$order} LIMIT {$limit}";
        $list = \Func::dbFetchAll($sql);
        $sqlnum = "SELECT count(m.userid) as num FROM xm_member AS m LEFT JOIN xm_distribution AS d ON d.userid = m.userid
WHERE {$where}";
        $sum = \Func::dbFetchAll($sqlnum);
        $sum = $sum[0]['num'];
        $data = ['data'=>$list,'sum'=>$sum];
        return $data;
    }

    //根据经纬度获取当前城市名称
    static function getCityName($lng,$lat){
        $location = $lat . ',' . $lng;
        $result = file_get_contents("http://api.map.baidu.com/geocoder?location=" . $location . "&output=json&key=".self::$baidu_map_key);
        $result = json_decode($result, true);
        $city = $result['result']['addressComponent']['city'];
        return $city;
    }

    //上下级关系
    static function invite($userid, $invite_userid)
    {
        $invites = \Distribution::findFirst([
            "userid = :userid:",
            'bind'=>['userid'=>$userid],
        ]);
        if (!$invites) {
            $one_invites = \Distribution::findFirst([
                "userid = :userid:",
                'bind'=>['userid'=>$invite_userid],
            ]);
            $model = new Distribution();
            if ($one_invites) {
                $data = [
                    'userid'=>$userid,
                    'oneagents'=>$invite_userid,
                    'twoagents'=>$one_invites->oneagents,
                ];
            } else {
                $data = [
                    'userid'=>$userid,
                    'oneagents'=>$invite_userid,
                ];
            }
            $res = $model->save($data);
            if($res === false){
                return false;
            }
        }
        return true;
    }

    //保存
    static function adminSave($params){
        if ($params['userid']) {
            $model = self::findFirst('userid=' . $params['userid']);
            if (!$model) {
                \AjaxOutput::error('数据不存在');
            }
            $res = $model->save($params);
            return $res ? $params['userid'] : false;
        } else {
            $model = new self();
            unset($params['userid']);
            $res = $model->save($params);
            return $res ? $model->userid : false;
        }
    }

    //什么情况下是VIP订单   vip会员、开启会员机制
    static function isVIPOrder($member){
        $is_vip = 0;
        $key = \Setting::$system_terrace_key;
        $setting = \Setting::getSetting($key,false);
        if($member['level'] == 2 && $setting['open_vip_process'] == 1){
            $is_vip = 1;
        }
        return $is_vip;
    }




}