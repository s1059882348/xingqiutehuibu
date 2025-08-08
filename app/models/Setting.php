<?php

/**
 * Created by PhpStorm.
 * User: 苏异
 * Date: 2020/5/2
 * Time: 16:28
 */
class Setting extends \Phalcon\Mvc\Model
{


    public $key;
    public $describe;
    public $values;
    public $updated;




    /**
     * Returns table name mapped in the model.
     *
     * @return string
     */
    public function getSource()
    {
        return 'xm_setting';
    }

    static $withdraw_rule_key = 'withdraw_rule';//提现配置
    static $vip_member_key = 'vip_member';//付费会员配置
    static $system_name = '星球特惠部';//项目名称
    static $system_terrace_key = 'terrace';//平台配置
    static $process_key = 'process';//优惠流程
    static $example_image_key = 'example_image';//示例图片
    static $wechat_pay_key = 'WX_PAY';//微信支付配置
    static $distribution_fee_key = 'distribution';//分销配置
    static $system_key = 'system';//系统配置
    static $applet_key = 'applet';//小程序配置
    static $share_info_key = 'share_info';//分享信息配置

    //获取配置
    static function getSetting($key,$return=true){
        $setting = \Setting::findFirst("key = '{$key}'");
        if(!$setting){
            if($return){
                $data = [];
            }else{
                \AjaxOutput::error('配置不存在，请联系管理员');
            }
        }else{
            $data = json_decode($setting->toArray()['values'],true);
        }
        return $data;
    }




}