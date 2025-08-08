<?php

/**
 * Created by PhpStorm.
 * User: 苏异
 * Date: 2020/5/4
 * Time: 11:02
 */
use Phalcon\Mvc\Model\Transaction\Failed as TxFailed;
use Phalcon\Mvc\Model\Transaction\Manager as TxManager;
class ShopActivity extends \Phalcon\Mvc\Model
{

    public $id;
    public $shop_id;
    public $title;
    public $status;
    public $a_status;
    public $started;
    public $ended;
    public $stock;
    public $rule_type;
    public $rule_pass_money;
    public $rule_return_money;
    public $rule_unmoney;
    public $rule_money;
    public $created;
    public $createdby;
    public $qrcode;
    public $link;



    public function getSource()
    {
        return 'xm_shop_activity';
    }




    //判断活动状态
    static function judge($activity_id=0,$shop_id=0){
        $where = "status in (1,2) and a_status <= 3";
        $bind = [];
        if($activity_id){
            $where .= " and id = :id:";
            $bind['id'] = $activity_id;
        }
        if($shop_id){
            $where .= " and shop_id = :shop_id:";
            $bind['shop_id'] = $shop_id;
        }
        $list = self::find([
            'conditions'=>$where,
            'bind'=>$bind
        ]);
        if($list){
            try {
                $manager = new TxManager();
                $transaction = $manager->get();
                foreach($list as $item){
                    $item->a_status = \Strings::judge_act_status($item->started, $item->ended);
                    $res = $item->save();
                    if (!$res) {
                        $transaction->rollback("操作失败");
                    }
                }
                $transaction->commit();
            } catch (Exception $e) {
                \AjaxOutput::error($e->getMessage(), 1);
            }
        }
    }

    //列表
    static function adminGetList($params){
        $where = "status in (1,2)";
        if($params['keyword']){
            $where .= " and title like '%{$params['keyword']}%'";
        }
        if($params['status']){
            $where .= " and status = {$params['status']}";
        }
        if($params['shop_id']){
            $where .= " and shop_id = {$params['shop_id']}";
        }
        $list = self::find([
            'conditions' => $where,
            'order'=>'created desc',
            'offset' => ($params['page'] - 1) * $params['pcount'],
            'limit' => $params['pcount'],
        ])->toArray();
        $sum = self::count($where);
        $data = ['data'=>$list,'sum'=>$sum];
        return $data;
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

    //保存
    static function adminSave($params){
        if ($params['id']) {
            $model = self::findFirst('id=' . $params['id']);
            if (!$model) {
                \AjaxOutput::error('数据不存在');
            }
//            if(!$model->qrcode){
//                $shop = \Shop::findFirstById($model->shop_id);
//                $img = self::shareUrl('master',$shop->type,$model->id);
//                $params['qrcode'] = str_replace(APP_PATH.'public','http://'.$_SERVER['HTTP_HOST'],$img);
//                require_once APP_PATH.$GLOBALS['config']['application']['libraryDir'].'/phpqrcode_read-master/lib/QrReader.php';
//                $qrcode = new QrReader($img);
//                $text = $qrcode->text(); //返回二维码的内容
//                $params['link'] = $text;
//            }
            $res = $model->save($params);
            return $res ? $params['id'] : false;
        } else {
            $model = new self();
            unset($params['id']);
            $res = $model->save($params);
            return $res ? $model->id : false;
        }
    }

    //商家活动详情页原文链接
    static function shareUrl($xinmem='TEST',$type,$activity_id){
        $key = \Setting::$applet_key;
        $config = \Setting::getSetting($key,false);
        $appid = $config['AppID'];
        $secret = $config['AppSecret'];
        $file_name = 'qrcode_'.$activity_id.'_'.$type.'_'.$xinmem.'.png';
        $img_path = APP_PATH.'public/uploadfiles/large/'.$file_name;
        $page = 'pages/index/detail/index';
        $query = $type.'-'.$activity_id;
        if ($xinmem == 'TEST') {//体验版本
            if (!file_exists($img_path)) {
                $path = $page.'?'.$query;
                $intourl = 'https://open.weixin.qq.com/sns/getexpappinfo?appid='.$appid.'&path='.urlencode($path);
                if (!file_exists($img_path)) {
                    require_once APP_PATH.$GLOBALS['config']['application']['libraryDir'].'/phpqrcode.php';
                    \QRcode::png($intourl, $img_path, QR_ECLEVEL_L, 12, 2);
                }
            }
        } else {
            if (!file_exists($img_path)) {
                //获取token
                $url = 'https://api.weixin.qq.com/cgi-bin/token?grant_type=client_credential&appid='.$appid.'&secret='.$secret;
                $curl = new \Curl();
                $res = $curl->get($url);
                $data = json_decode($res, true);
                if ($data['access_token']) {
                    $urll = 'https://api.weixin.qq.com/wxa/getwxacodeunlimit?access_token='.$data['access_token'];
                    $datas = ['scene' => $query, 'page' =>$page, 'width' => '1024'];
                    $buffer = $curl->post($urll, json_encode($datas));
                    file_put_contents($img_path, $buffer);
                }
            }
        }
        return $img_path;
    }






}