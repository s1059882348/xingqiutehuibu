<?php
/**
 * UserAgent类
 *
 * @author zhangchao
 * @since 2012-12-26
 */

class UserAgent {

    /**
     * 判断是否是移动设备，网上搬运，范围包括几乎所有移动设备
     * @return boolean true：是移动设备 false：非移动设备
     */
    static function isMobile(){ 
        // returns true if one of the specified mobile browsers is detected 
        $regex_match="/(nokia|iphone|android|motorola|^mot\-|softbank|foma|docomo|kddi|up\.browser|up\.link|"; 
        $regex_match.="htc|dopod|blazer|netfront|helio|hosin|huawei|novarra|CoolPad|webos|techfaith|palmsource|"; 
        $regex_match.="blackberry|alcatel|amoi|ktouch|nexian|samsung|^sam\-|s[cg]h|^lge|ericsson|philips|sagem|wellcom|bunjalloo|maui|";     
        $regex_match.="symbian|smartphone|midp|wap|phone|windows ce|iemobile|^spice|^bird|^zte\-|longcos|pantech|gionee|^sie\-|portalmmm|"; 
        $regex_match.="jig\s browser|hiptop|ucweb|^benq|haier|^lct|opera\s*mobi|opera\*mini|320x320|240x320|176x220"; 
        $regex_match.=")/i";         
        return isset($_SERVER['HTTP_X_WAP_PROFILE']) or isset($_SERVER['HTTP_PROFILE']) or preg_match($regex_match, strtolower($_SERVER['HTTP_USER_AGENT'])); 
    }

    static function isIOS()
    {
    	$userAgent = $_SERVER['HTTP_USER_AGENT'];
    	return preg_match('@iPad|iPhone|iPod|iOS@i', $userAgent);
    }

    static function inWeixin()
    {
        $userAgent = $_SERVER['HTTP_USER_AGENT'];
        return preg_match('@MicroMessenger@i', $userAgent);
    }
}
?>