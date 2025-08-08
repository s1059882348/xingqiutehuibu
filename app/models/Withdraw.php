<?php

/**
 * Created by PhpStorm.
 * User: 苏异
 * Date: 2020/5/2
 * Time: 16:53
 */
use Phalcon\Mvc\Model\Transaction\Failed as TxFailed;
use Phalcon\Mvc\Model\Transaction\Manager as TxManager;
class Withdraw extends \Phalcon\Mvc\Model
{

    public $id;
    public $userid;
    public $amount;
    public $fee;
    public $memo;
    public $created;
    public $status;
    public $successed;
    public $check_type;


    public function getSource()
    {
        return 'xm_withdraw';
    }

    static $status_name = [
        '1'=>'待审核',
        '2'=>'已提现',
        '3'=>'审核拒绝',
        '4'=>'付款失败',
    ];//提现状态

    //申请提现
    static function add($data){
        try {
            $manager = new TxManager();
            $transaction = $manager->get();

            $model = new self();
            $res = $model->save($data);
            if($res === false){
                \AjaxOutput::error('提交失败');
            }
            $member = \Member::findFirst("userid = {$data['userid']}");
            $member->finance -= $data['amount'];
            $res = $member->save();
            if($res === false){
                \AjaxOutput::error('余额减少失败');
            }
            $savedata = [
                'userid'=>$data['userid'],
                'type'=>2,
                'money'=>$data['amount'],
                'rid'=>$model->id,
                'rtype'=>3,
                'create_time'=>date('Y-m-d H:i:s'),
            ];
            $model = new Finance();
            $res = $model->save($savedata);
            if ($res === false) {
                $transaction->rollback("余额明细记录失败");
            }

            $transaction->commit();
        } catch (Exception $e) {
            \AjaxOutput::error($e->getMessage(), 1);
        }
    }


    //列表
    static function adminGetList($params){
        $columns = "w.*,m.nickname";
        $where = "m.userid > 0";
        if($params['keyword']){
            $where .= " and m.nickname like '%{$params['keyword']}%'";
        }
        if($params['status']){
            $where .= " and w.status = {$params['status']}";
        }
        if($params['create_time1']){
            $create_time1 = strtotime($params['create_time1']);
            $where .= " and w.created > {$create_time1}";
        }
        if($params['create_time2']){
            $create_time2 = strtotime($params['create_time2'])+3600;
            $where .= " and w.created < {$create_time2}";
        }
        $order = 'w.created desc';
        $limit = ($params['page']-1)*$params['pcount'].','.$params['pcount'];
        $sql = "SELECT {$columns} FROM xm_withdraw AS w LEFT JOIN xm_member AS m ON w.userid = m.userid
WHERE {$where} ORDER BY {$order} LIMIT {$limit}";
        $list = \Func::dbFetchAll($sql);
        $sqlnum = "SELECT count(w.id) as num FROM xm_withdraw AS w LEFT JOIN xm_member AS m ON w.userid = m.userid
WHERE {$where}";
        $sum = \Func::dbFetchAll($sqlnum);
        $sum = $sum[0]['num'];
        if($list[0]['id']){
            self::handleRows($list);
        }else{
            $list = [];
        }
        $data = ['data'=>$list,'sum'=>$sum];
        return $data;
    }

    protected function handleRows(&$rows){
        for($i=0;$i<count($rows);$i++){
            $rows[$i]['status_name'] = self::$status_name[$rows[$i]['status']];
        }
    }

    //审核拒绝
    static function refuse($ids)
    {
        $list = self::find([
            'id in ({ids:array})',
            'bind' => [
                'ids' => $ids,
            ],
        ]);
        try {
            $manager = new TxManager();
            $transaction = $manager->get();
            foreach ($list as $item) {
                $item->status = 3;
                $res = $item->save();
                if ($res === false) {
                    $transaction->rollback("操作失败");
                }
                $member = \Member::findFirst("userid = {$item->userid}");
                $member->finance += $item->amount;
                $res = $member->save();
                if($res === false){
                    \AjaxOutput::error('余额增加失败');
                }
                $savedata = [
                    'userid'=>$item->userid,
                    'type'=>1,
                    'money'=>$item->amount,
                    'rid'=>$item->id,
                    'rtype'=>3,
                    'create_time'=>date('Y-m-d H:i:s'),
                ];
                $model = new Finance();
                $res = $model->save($savedata);
                if ($res === false) {
                    $transaction->rollback("余额明细记录失败");
                }
            }

            $transaction->commit();
        } catch (Exception $e) {
            \AjaxOutput::error($e->getMessage(), 1);
        }
    }

    //审核通过
    static function pass($ids, $tixian_method){
        $list = self::find([
            'id in ({ids:array})',
            'bind' => [
                'ids' => $ids,
            ],
        ]);
        try {
            $manager = new TxManager();
            $transaction = $manager->get();
            foreach ($list as $item) {
                $item->check_type = $tixian_method;
                if($tixian_method == 2){
                    $item->status = 2;
                }
                if ($tixian_method == 1) {
                    $res = \WithdrawOrder::daqian($item->toArray());
                    if($res){
                        $item->status = 2;
                    }else{
                        $item->status = 4;
                    }
                }
                $res = $item->save();
                if ($res === false) {
                    $transaction->rollback("操作失败");
                }
            }

            $transaction->commit();
        } catch (Exception $e) {
            \AjaxOutput::error($e->getMessage(), 1);
        }
    }




}