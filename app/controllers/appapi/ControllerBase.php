<?php

namespace Controllers\Appapi;

class ControllerBase extends \Phalcon\Mvc\Controller
{

    public $cache;


    public function initialize()
    {
        $this->cache = \Phalcon\DI::getDefault()->get('cache');
    }

    /**
     * 生成用户认证的token
     * @param $openid
     * @return string
     */
    public function token($openid)
    {
        // 生成一个不会重复的随机字符串
        $guid = \Strings::getGuidV4();
        // 当前时间戳 (精确到毫秒)
        $timeStamp = microtime(true);
        // 自定义一个盐
        $salt = 'token_salt';
        return md5("{$timeStamp}_{$openid}_{$guid}_{$salt}");
    }

    //获取用户userid
    public function getUserid($token){
        if(!$token){
            \AjaxOutput::error('参数缺失token',1);
        }
        $userid = $this->cache->get($token);
        if(!$userid){
            $member = \Member::findFirst("token = '{$token}'");
            if(!$member){
                \AjaxOutput::error('请先登录注册',1001);
            }else{
                $this->cache->save($token,$member->userid);
                return $member->userid;
            }
        }else{
            return $userid;
        }
    }


    //获取用户userid
    public function getUseridNon($token){
        if(!$token){
            return 0;
        }
        $userid = $this->cache->get($token);
        if(!$userid){
            $member = \Member::findFirst("token = '{$token}'");
            if(!$member){
                return 0;
            }else{
                $this->cache->save($token,$member->userid);
                return $member->userid;
            }
        }else{
            return $userid;
        }
    }



}
