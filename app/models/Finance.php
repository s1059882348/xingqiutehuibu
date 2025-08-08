<?php

/**
 * Created by PhpStorm.
 * User: 苏异
 * Date: 2020/5/2
 * Time: 13:01
 */
class Finance extends \Phalcon\Mvc\Model
{

    /**
     * Returns table name mapped in the model.
     *
     * @return string
     */
    public function getSource()
    {
        return 'xm_finance';
    }




    //明细列表
    static function getList($params){
        $where = "rtype in (1,2)";
        if($params['userid']){
            $where .= " and userid = {$params['userid']}";
        }
        if($params['month']){
            $where .= " and date_format(create_time,'%Y-%m') = date_format('".$params['month']."','%Y-%m')";
        }
        $sort = 'create_time desc';
        // 执行查询
        $list = self::find([
            'conditions'=>$where,
            'order'=>$sort,
            'offset'     => ($params['page'] - 1) * $params['pcount'],
            'limit'      => $params['pcount']
        ])->toArray();
        self::handleRows($list);
        return $list;
    }

    protected static function handleRows(&$rows)
    {
        for ($i = 0; $i < count($rows); ++$i) {
            //商家信息
            $where = "o.id = {$rows[$i]['rid']}";
            $sql = "SELECT s.name as shop_name FROM xm_shop_order AS o LEFT JOIN xm_shop_activity AS a ON o.activity_id = a.id LEFT JOIN xm_shop AS s ON a.shop_id = s.id WHERE {$where}";
            $info = \Func::dbFetchAll($sql);
            $rows[$i]['shop_name'] = $info[0]['shop_name'];
        }
    }

    //列表
    static function adminGetList($params){
        $where = "type = 2 and rtype = 3";
        if($params['userid']){
            $where .= " and userid = {$params['userid']}";
        }

        $list = self::find([
            'conditions' => $where,
            'order'=>'create_time desc',
            'offset' => ($params['page'] - 1) * $params['pcount'],
            'limit' => $params['pcount'],
        ])->toArray();
        $sum = self::count($where);
        $data = ['data'=>$list,'sum'=>$sum];
        return $data;
    }




}