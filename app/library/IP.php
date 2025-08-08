<?php
/**
 * IP处理类
 * @author zhangchao
 */
class IP
{
    static function getClientIP()
    {
        return $_SERVER['REMOTE_ADDR'];
    }
    
    static function getClientIPLong($IPStr = false)
    {
        return sprintf("%u", ip2long($IPStr ? $IPStr : IP::getClientIP()));
    }

    /**
     * 判断一个IP地址是否是内网IP
     * add by zhangchao 2014-10-23
     */
    static function isIntra($ip = false)
    {
        $primary_ip = self::getClientIPLong($ip);
        if($primary_ip == 2130706433 || //127.0.0.1
            (167772160  <= $primary_ip && $primary_ip <= 184549375) ||  //10.0.0.0 - 10.255.255.255
            (2886729728 <= $primary_ip && $primary_ip <= 2887778303) || //172.16.0.0 - 172.31.255.255
            (3232235520 <= $primary_ip && $primary_ip <= 3232301055)    // 192.168.0.0 - 192.168.255.255
        )
        {
            return true;
        }

        return false;
    }
}
?>