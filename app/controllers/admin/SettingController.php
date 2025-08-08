<?php
/**
 * 配置管理
 * Created by PhpStorm.
 * User: 苏异
 * Date: 2020/5/5
 * Time: 15:57
 */

namespace Controllers\Admin;


class SettingController extends ControllerBase
{

    //保存配置
    public function ajaxSettingPostAction(){
        $params['key'] = $this->request->getPost('key', 'string');
        $params['values'] = json_encode($_POST['setting']);
        $params['updated'] = time();
        $setting = \Setting::findFirst("key = '{$params['key']}'");
        if($setting){
            $setting->values = $params['values'];
            $setting->updated = $params['updated'];
            $res = $setting->save();
        }else{
            $model = new \Setting();
            $res = $model->save($params);
        }
        if($res === false){
            \AjaxOutput::error('保存失败');
        }
        \AjaxOutput::success();
    }

    //平台配置
    public function terraceAction(){
        $key = \Setting::$system_terrace_key;
        $data = \Setting::getSetting($key);
        $this->view->data = $data;
        $this->view->key = $key;
    }

    //优惠流程页面
    public function processAction(){
        $key = \Setting::$process_key;
        $data = \Setting::getSetting($key);
        $this->view->data = $data;
        $this->view->key = $key;
    }

    //示例图片配置
    public function imageAction(){
        $key = \Setting::$example_image_key;
        $data = \Setting::getSetting($key);
        $this->view->data = $data;
        $this->view->key = $key;
    }

    //提现规则配置
    public function withdrawAction(){
        $key = \Setting::$withdraw_rule_key;
        $data = \Setting::getSetting($key);
        $this->view->data = $data;
        $this->view->key = $key;
    }

    //付费会员规则配置
    public function shipAction(){
        $key = \Setting::$vip_member_key;
        $data = \Setting::getSetting($key);
        $this->view->data = $data;
        $this->view->key = $key;
    }

    //微信支付配置
    public function wechatAction(){
        $key = \Setting::$wechat_pay_key;
        $data = \Setting::getSetting($key);
        $this->view->data = $data;
        $this->view->key = $key;
    }

    //分销规则配置
    public function distributionAction(){
        $key = \Setting::$distribution_fee_key;
        $data = \Setting::getSetting($key);
        $this->view->data = $data;
        $this->view->key = $key;
    }

    //系统配置
    public function systemAction(){
        $key = \Setting::$system_key;
        $data = \Setting::getSetting($key);
        $this->view->data = $data;
        $this->view->key = $key;
    }

    //小程序配置
    public function appletAction(){
        $key = \Setting::$applet_key;
        $data = \Setting::getSetting($key);
        $this->view->data = $data;
        $this->view->key = $key;
    }

    //分享信息配置
    public function shareAction(){
        $key = \Setting::$share_info_key;
        $data = \Setting::getSetting($key);
        $this->view->data = $data;
        $this->view->key = $key;
    }




}