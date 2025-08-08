<?php

/**
 * Created by PhpStorm.
 * User: 苏异
 * Date: 2020/5/18
 * Time: 19:40
 */
use Phalcon\Mvc\Model\Transaction\Failed as TxFailed;
use Phalcon\Mvc\Model\Transaction\Manager as TxManager;
class MemberShip extends \Phalcon\Mvc\Model
{

    public $id;
    public $term;
    public $title;
    public $price;
    public $ori_price;
    public $stat;
    public $created;
    public $createdby;
    public $updated;
    public $updatedby;
    public $deleted;
    public $deletedby;

    public function getSource(){
        return 'xm_member_ship';
    }

    //列表
    static function adminGetList($params){
        $where = "stat = 1";

        $list = self::find([
            'conditions' => $where,
            'order'=>'created desc',
            'offset' => ($params['page'] - 1) * $params['pcount'],
            'limit' => $params['pcount'],
        ])->toArray();
        $sum = self::count($where);
        self::handleRows($list);
        $data = ['data'=>$list,'sum'=>$sum];
        return $data;
    }

    protected function handleRows(&$rows){
        $vip_term = \Field::getDic('vip_term');
        for($i=0;$i<count($rows);$i++){
            $rows[$i]['term_name'] = $vip_term[$rows[$i]['term']];
        }
    }

    //保存
    static function adminSave($params){
        if ($params['id']) {
            $model = self::findFirst('id=' . $params['id']);
            if (!$model) {
                \AjaxOutput::error('数据不存在');
            }
            $res = $model->save($params);
            return $res ? $params['id'] : false;
        } else {
            $model = new self();
            unset($params['id']);
            $res = $model->save($params);
            return $res ? $model->id : false;
        }
    }

    //改变状态
    static function changeStatus($ids,$stat){
        $list = self::find([
            'id in ({ids:array})',
            'bind' => [
                'ids' => $ids,
            ],
        ]);
        $data['stat'] = $stat;
        if($stat = 0){
            $data['deleted'] = time();
            $data['deletedby'] = \AdminUser::getId();
        }
        try {
            $manager = new TxManager();
            $transaction = $manager->get();
            foreach($list as $item){
                $res = $item->save($data);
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