<?php

/**
 * Created by PhpStorm.
 * User: 苏异
 * Date: 2020/5/3
 * Time: 18:39
 */
use Phalcon\Mvc\Model\Transaction\Failed as TxFailed;
use Phalcon\Mvc\Model\Transaction\Manager as TxManager;
class Category extends \Phalcon\Mvc\Model
{

    public $id;
    public $name;
    public $parent_id;
    public $logo;
    public $sort;
    public $createdby;
    public $created;
    public $updatedby;
    public $updated;
    public $is_show;
    public $status;

    public function getSource()
    {
        return 'xm_category';
    }

    //单个
    static function  adminGetOne($id){
        $re =self::findFirstById($id);
        if($re){
            $data=$re->toArray();
        }else{
            $data=array();
        }
        return $data;
    }

    //列表
    static function adminGetList($params){
        $where = "parent_id = 0 and status in (1,2)";
        if($params['keyword']){
            $where .= " and name like '%{$params['keyword']}%'";
        }
        if($params['status']){
            $where .= " and status = {$params['status']}";
        }
        $list = self::find([
            'conditions' => $where,
            'order'=>'sort asc,updated desc',
            'offset' => ($params['page'] - 1) * $params['pcount'],
            'limit' => $params['pcount'],
        ])->toArray();
        $sum = self::count($where);
        $data = ['data'=>$list,'sum'=>$sum];
        return $data;
    }

    //分类列表
    static function getList() {
        $list = self::find([
//            'conditions' => ['parent_id' => 0,'is_show'=>1,'status'=>1],
            'conditions' => "parent_id=0 and is_show=1 and status=1",
            'order'=>'sort asc,updated desc',
            'offset' => 0,
            'limit' => 5,
        ])->toArray();
        $data = [];
        if($list){
            foreach($list as $key=>$value){
                $data[$key]['id'] = $value['id'];
                $data[$key]['name'] = $value['name'];
                $data[$key]['logo'] = $value['logo'];
            }
        }
        return $data;
    }

    //保存
    static function adminSave($params){
        if ($params['id']) {
            $model = self::findFirst('id=' . $params['id']);
            if (!$model) {
                \AjaxOutput::error('分类不存在');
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
    static function changeStatus($ids,$status){
        $list = self::find([
            'id in ({ids:array})',
            'bind' => [
                'ids' => $ids,
            ],
        ]);
        try {
            $manager = new TxManager();
            $transaction = $manager->get();
            foreach($list as $item){
                if($status == 3){
                    $shopnum = Shop::count("category_id = {$item->id}");
                    if($shopnum > 0){
                        $transaction->rollback("请先删除分类下的商家");
                    }
                }
                $item->status = $status;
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

    public static function getFirstLevel(){
        $list = self::find([
            'conditions'=>'parent_id = 0 and status = 1',
            'order'=>'sort asc,updated desc',
        ])->toArray();
        if(!$list){
            return [];
        }else{
            return array_column($list,'name','id');
        }
    }






}