<?php

/**
 * STRING处理类
 * @package baseLib
 * @author 张市军 <shijun@staff.sina.com.cn>
 * @version 1.0
 * @copyright (c) 2005, 新浪网研发中心 All rights reserved.
 * @example ./string.php 查看源代码
 * @example ./string.example.php 如何使用请点这里(请在环境中运行)
 */
Class Strings
{
    /**
     * 处理截取中文字符串的操作
     * @return string
     * @param string $str 要处理的字符
     *          string $start 开始位置
     *        string $offset 偏移量
     *        string $t_str 字符结果尾部增加的字符串，默认为空
     *        boolen $ignore $start位置上如果是中文的某个字后半部分是否忽略该字符，默认true
     */

    static function substr_cn($str, $start, $offset, $t_str = '', $ignore = true)
    {
        $length = strlen($str);
        if ($length <= $offset && $start == 0) {
            return $str;
        }
        if ($start > $length) {
            return $str;
        }
        $r_str = "";
        for ($i = $start; $i < ($start + $offset); $i++) {
            if (ord($str{$i}) > 127) {
                if ($i == $start) //检测头一个字符的时候，是否需要忽略半个中文
                {
                    if (string::is_cn_str($str, $i) == 1) {
                        if ($ignore) {
                            continue;
                        } else {
                            $r_str .= $str{($i - 1)} . $str{$i};
                        }
                    } else {
                        $r_str .= $str{$i} . $str{++$i};
                    }
                } else {
                    $r_str .= $str{$i} . $str{++$i};
                }
            } else {
                $r_str .= $str{$i};
                continue;
            }
        }
        return $r_str . $t_str;
    }

    /**
     * 判断字符某个位置是中文字符的左半部分还是右半部分，或不是中文
     * 返回 1 是左边 0 不是中文 -1是右边
     * @return int
     * @param string $str 开始位置
     * @param int $location 位置
     */

    static function is_cn_str($str, $location)
    {
        $result = 1;
        $i = $location;
        while (ord($str{$i}) > 127 && $i >= 0) {
            $result *= -1;
            $i--;
        }

        if ($i == $location) {
            $result = 0;
        }
        return $result;
    }

    /**
     * 判断字符是否全是中文字符组成
     * 2 全是 1部分是 0没有中文
     * @return boolean
     * @param string $str 要判断的字符串
     */

    static function chk_cn_str($str)
    {
        $result = 0;
        $len = strlen($str);
        for ($i = 0; $i < $len; $i++) {
            if (ord($str{$i}) > 127) {
                $result++;
                $i++;
            } elseif ($result) {
                $result = 1;
                break;
            }
        }
        if ($result > 1) {
            $result = 2;
        }
        return $result;
    }

    /**
     * 判断邮件地址的正确性
     * @return boolean
     * @param string $mail 邮件地址
     */

    static function is_mail($mail)
    {
        //return preg_match("/^[a-z0-9_\-\.]+@[a-z0-9_]+\.[a-z0-9_\.]+$/i" , $mail);
        return preg_match('/^[a-zA-Z0-9_-]+(\.[a-zA-Z0-9_-]+)*@[a-zA-Z0-9_-]+(\.[a-zA-Z0-9_-]+){1,4}$/', $mail) ? true : false;
    }

    /**
     * 判断App的CallbackURL是否合法（可以包含端口号）
     * @return boolean
     * @param string $url URL地址
     */

    static function is_callback_url($url)
    {
        return preg_match("/(ht|f)tp(s?):\/\/([\w-]+\.)+[\w-]+(\/[\w-.\/?%&=]*)?/i", $url);
    }

    /**
     * 判断URL是否以http(s):// ftp://格式开始的地址
     * @return boolean
     * @param string $url URL地址
     */

    static function is_http_url($url)
    {
        return preg_match("/^(https?|ftp):\/\/([\w-]+\.)+[\w-]+(:\d+)?(\/[\w;\/?:@&=+$,# _.!~*'\"()%-]*)?$/i", $url); //增加:8080这种带端口的情况
        // return  preg_match("/^(https?|ftp):\/\/([\w-]+\.)+[\w-]+(\/[\w;\/?:@&=+$,# _.!~*'\"()%-]*)?$/i" , $url);
        //return preg_match("/^(http(s)|ftp):\/\/[a-z0-9\.\/_-]*?$/i" , $url);

    }

    /**
     * 允许中文
     */
    static function is_url($url)
    {
        //return  preg_match("/^(https?|ftp|mms|mmsu|mmst|rtsp):\/\/([\w-]+\.)+[\w-]+(\/[\w;\/?:@&=+$,# _.!~*'\"()%-]*)?$/i" , $url);
        //return  preg_match("/^(https?|ftp|mms|mmsu|mmst|rtsp):\/\/([\w-]+\.)+[\w-]+(\/[^ \t\r\n{}\[\]`^<>\\\\]*)?$/i" , $url);
        //return preg_match("/^(http(s)|ftp):\/\/[a-z0-9\.\/_-]*?$/i" , $url);
        return preg_match("/^(https?|ftp|mms|mmsu|mmst|rtsp):\/\/([\w-]+\.)+[\w-]+(:\d{1,9}+)?(\/[^ \t\r\n{}\[\]`^<>\\\\]*)?$/i", $url);
    }

    /**
     * 是否是微博客户端协议url
     * add by zhangchao 2013-09-29
     * @param  [type]  $url [description]
     * @return boolean      [description]
     */
    static function is_client_url($url)
    {
        return preg_match("/^(sinaweibo):\/\/([\w-]+)\?([\w;\/?:@&=+$,# _.!~*'\"()%-]+)$/i", $url);
    }

    /**
     * 判断URL是否是正确的音乐地址
     * @return boolean
     * @param string $url URL地址
     */

    static function is_music_url($url)
    {
        return preg_match("/^(https?|ftp|mms|mmsu|mmst|rtsp):\/\/([\w-]+\.)+[\w-]+(:\d{1,9}+)?(\/[^ \t\r\n{}\[\]`^<>\\\\]*)?$/i", $url);
        //return preg_match("/^(https?|ftp|mms|mmsu|mmst|rtsp):\/\/([\w-]+\.)+[\w-]+(\/[^ \t\r\n{}\[\]`^<>\\\\]*)?$/i" , $url);
        //return  preg_match("/^(https?|ftp|mms|mmsu|mmst|rtsp):\/\/([\w-]+\.)+[\w-]+(\/[\w;\/?:@&=+$,# _.!~*'\"()%-]*)?$/i" , $url);
        //return preg_match("/^(http(s)|ftp):\/\/[a-z0-9\.\/_-]*?$/i" , $url);

    }

    /**
     * 是否是手机号
     * @param boolean $simple 简化形式
     * true:
     * 18600000000
     * false:
     * +86 18600000000
     * 86 18600000000
     * +8618600000000
     * 18600000000
     * @param  [type]  $str [description]
     * @return boolean      [description]
     */
    static function is_phone($str, $simple = true)
    {
        if ($simple) {
            return preg_match("@^1\d{10}$@", $str);
        } else {
            return preg_match("@^((\+86)|(86))?\s?1\d{10}$@", $str);
        }
    }

    /**
     * UTF-8编码情况下 *
     * 计算字符串的长度 *
     * @param   string $str 字符串
     *
     * @return  array
     */
    static function strLength($str)
    {
        $length = strlen(preg_replace('/[\x00-\x7F]/', '', $str));

        $arr['en'] = strlen($str) - $length;
        $arr['cn'] = intval($length / 3); //编码GBK，除以2

        return $arr['en'] + $arr['cn'];
    }

    /**
     * 格式化打印
     * @param type $param
     */
    static function p($param)
    {
        echo '<pre>';
        print_r($param);
        echo '</pre>';
    }

    /**
     * 检查密码
     * 8位以上；
     * 必须包含1位以上的数字、小写字母、大写字母；
     * @param  [type] $password [description]
     * @return [type]           [description]
     */
    static function checkPassword($password)
    {
        return preg_match('@^(?=.*\d)(?=.*[a-z])(?=.*[A-Z])[\S]{8,}$@', $password);
    }

    static function checkPasswords($password)
    {
        return preg_match('/^.{8,16}$/', $password);
    }


    //生成一个加盐加密的的密码
    static function my_cptye($password, $slat)
    {
        return md5(md5($password) . $slat);
    }












    /////////////////生成随机字符串//////////////////////////////////////
    /**
     * 按不同组合方式生成确定长度的随机字符串（不唯一）
     * @param $length  长度
     * @param $type  组合方式
     * @return string
     */
    public static function randomStr($length, $type)
    {
        if ($type == 1) {
            $str = '0123456789';
        } else if ($type == 2) {
            $str = 'abcdefghijklmnopqrstuvwxyz';
        } else if ($type == 3) {
            $str = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ';
        } else if ($type == 4) {
            $str = '0123456789abcdefghijklmnopqrstuvwxyz';
        } else if ($type == 5) {
            $str = '0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ';
        } else if ($type == 6) {
            $str = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';
        } else if ($type == 7) {
            $str = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';
        }
        $strlen = strlen($str);
        while ($length > $strlen) {
            $str .= $str;
            $strlen += $strlen;
        }
        $str = str_shuffle($str);
        return substr($str, 0, $length);
    }

    //生成随机唯一字符串
    static function coupon_card($length, $type)
    {
        if ($type == 1) {
            $str = '0123456789';
        } else if ($type == 2) {
            $str = 'abcdefghijklmnopqrstuvwxyz';
        } else if ($type == 3) {
            $str = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ';
        } else if ($type == 4) {
            $str = '0123456789abcdefghijklmnopqrstuvwxyz';
        } else if ($type == 5) {
            $str = '0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ';
        } else if ($type == 6) {
            $str = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';
        } else if ($type == 7) {
            $str = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';
        }
        $code = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ';
        $rand = $code[rand(0, 25)]
            . strtoupper(dechex(date('m')))
            . date('d') . substr(time(), -5)
            . substr(microtime(), 2, 5)
            . sprintf('%02d', rand(0, 99));
        for (
            $a = md5($rand, true),
            $s = $str,
            $d = '',
            $f = 0;
            $f < $length;
            $g = ord($a[$f]),
            $d .= $s[($g ^ ord($a[$f + 8])) - $g & 0x1F],
            $f++
        ) ;
        return $d;
    }
    /////////////////生成随机字符串//////////////////////////////////////


    /////////////////生成随机字符串/（案例）/////////////////////////////////////
    /**
     * 生成随机字符串
     * @param type $length
     * @return type
     */
    static function createRandomStr($length, $all = TRUE)
    {
        $str = '0123456789';//62个字符
        if ($all) {
            $str .= 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';
        }
//        $strlen = 62;
        $strlen = strlen($str);
        while ($length > $strlen) {
            $str .= $str;
            $strlen += $strlen;
        }
        $str = str_shuffle($str);
        return substr($str, 0, $length);
    }

    /**
     * 根据id生成唯一邀请码
     * @param $userId
     * @param $length
     * @return string
     */
    static function createCode($userId, $length)
    {
        static $sourceString = [
            0, 1, 2, 3, 4, 5, 6, 7, 8, 9, 10,
            'a', 'b', 'c', 'd', 'e', 'f',
            'g', 'h', 'i', 'j', 'k', 'l',
            'm', 'n', 'o', 'p', 'q', 'r',
            's', 't', 'u', 'v', 'w', 'x',
            'y', 'z'
        ];
        $num = $userId;
        $code = '';
        while ($num) {
            $mod = $num % 36;
            $num = (int)($num / 36);
            $code = "{$sourceString[$mod]}{$code}";
        }
        //判断code的长度
        if (empty($code[$length - 1])) {
            $code = str_pad($code, $length, '0', STR_PAD_LEFT);
        }
        return $code;
    }

    //生成随机唯一字符串
    static function make_coupon_card($length)
    {
        $code = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ';
        $rand = $code[rand(0, 25)]
            . strtoupper(dechex(date('m')))
            . date('d') . substr(time(), -5)
            . substr(microtime(), 2, 5)
            . sprintf('%02d', rand(0, 99));
        for (
            $a = md5($rand, true),
            $s = '0123456789ABCDEFGHIJKLMNOPQRSTUV',
            $d = '',
            $f = 0;
            $f < $length;
            $g = ord($a[$f]),
            $d .= $s[($g ^ ord($a[$f + 8])) - $g & 0x1F],
            $f++
        ) ;
        return $d;
    }

    /**
     * 生成永远唯一的激活码
     * @return string
     */
    static function create_guid($namespace = null)
    {
        static $guid = '';
        $uid = uniqid("", true);

        $data = $namespace;
        $data .= $_SERVER ['REQUEST_TIME'];     // 请求那一刻的时间戳
        $data .= $_SERVER ['HTTP_USER_AGENT'];  // 获取访问者在用什么操作系统
        $data .= $_SERVER ['SERVER_ADDR'];      // 服务器IP
        $data .= $_SERVER ['SERVER_PORT'];      // 端口号
        $data .= $_SERVER ['REMOTE_ADDR'];      // 远程IP
        $data .= $_SERVER ['REMOTE_PORT'];      // 端口信息

        $hash = strtoupper(hash('ripemd128', $uid . $guid . md5($data)));
        $guid = '{' . substr($hash, 0, 8) . '-' . substr($hash, 8, 4) . '-' . substr($hash, 12, 4) . '-' . substr($hash, 16, 4) . '-' . substr($hash, 20, 12) . '}';

        return $guid;
    }

    static function make_coupon_card1()
    {
        mt_srand((double)microtime() * 10000);//optional for php 4.2.0 and up.
        $charid = strtoupper(md5(uniqid(rand(), true)));
        $hyphen = chr(45);// "-"
        $uuid = //chr(123)// "{"
            substr($charid, 0, 8) . $hyphen
            . substr($charid, 8, 4) . $hyphen
            . substr($charid, 12, 4) . $hyphen
            . substr($charid, 16, 4) . $hyphen
            . substr($charid, 20, 12);
        //.chr(125);// "}"
        return $uuid;
    }

    static function getInviteCode()
    {
        list($s1, $s2) = explode(' ', microtime());
        return sprintf('%.0f', (floatval($s1) + floatval($s2)) * 1000);
    }

    static function invitationCode1($length)
    {
        $string = 'abcdefghkmnprstuvwxyzABCDEFGHKMNPRSTUVWXYZ23456789';
        $str = '';
        for ($i = 0; $i < $length; $i++) {
            $str .= $string[rand(0, strlen($string) - 1)];
        }
        return $str;
    }
    /////////////////生成随机字符串（案例）//////////////////////////////////////


    /**
     *
     * @param type $absolutePath
     * @throws Exception
     */
    static function drmkdir($absolutePath)
    {
        if (!file_exists($absolutePath)) {
            $res = @mkdir($absolutePath, 0777, true); //由于要递归创建子目录，所以权限必须为777
            if (!$res) {
                throw new Exception("创建目录'" . $absolutePath . "'失败，请检查权限", 1);
            }
        }
    }

    //验证url合法性
    static function check_url($url)
    {
        return filter_var($url, FILTER_VALIDATE_URL);
    }

    /**
     * 验证身份证
     *
     * @param $id
     *
     * @return bool
     */
    public static function is_idcard($id)
    {
        $id = strtoupper($id);
        $regx = "/(^\d{15}$)|(^\d{17}([0-9]|X)$)/";
        $arr_split = array();
        if (!preg_match($regx, $id)) {
            return false;
        }
        if (15 == strlen($id)) { //检查15位
            $regx = "/^(\d{6})+(\d{2})+(\d{2})+(\d{2})+(\d{3})$/";

            @preg_match($regx, $id, $arr_split);
            //检查生日日期是否正确
            $dtm_birth = '19' . $arr_split[2] . '/' . $arr_split[3] . '/' . $arr_split[4];
            if (!strtotime($dtm_birth)) {
                return false;
            } else {
                return true;
            }
        } else {      //检查18位
            $regx = "/^(\d{6})+(\d{4})+(\d{2})+(\d{2})+(\d{3})([0-9]|X)$/";
            @preg_match($regx, $id, $arr_split);
            $dtm_birth = $arr_split[2] . '/' . $arr_split[3] . '/' . $arr_split[4];
            if (!strtotime($dtm_birth)) { //检查生日日期是否正确
                return false;
            } else {
                //检验18位身份证的校验码是否正确。
                //校验位按照ISO 7064:1983.MOD 11-2的规定生成，X可以认为是数字10。
                $arr_int = array(7, 9, 10, 5, 8, 4, 2, 1, 6, 3, 7, 9, 10, 5, 8, 4, 2);
                $arr_ch = array('1', '0', 'X', '9', '8', '7', '6', '5', '4', '3', '2');
                $sign = 0;
                for ($i = 0; $i < 17; ++$i) {
                    $b = (int)$id[$i];
                    $w = $arr_int[$i];
                    $sign += $b * $w;
                }
                $n = $sign % 11;
                $val_num = $arr_ch[$n];
                if ($val_num != substr($id, 17, 1)) {
                    return false;
                } //phpfensi.com
                else {
                    return true;
                }
            }
        }
    }

    /**
     * 等级的换算
     */
    static function  level($level)
    {
        if ($level > (int)\Field::getDic('score', true)[5]) {
            $level = (floor($level / 1000)) . 'k';
        }
        return $level;
    }


    //处理重复数据
    static function uniquearr($array2D, $stkeep = false, $ndformat = true)
    {
        // 判断是否保留一级数组键 (一级数组键可以为非数字)
        if ($stkeep) $stArr = array_keys($array2D);

        // 判断是否保留二级数组键 (所有二级数组键必须相同)
        if ($ndformat) $ndArr = array_keys(end($array2D));

        //降维,也可以用implode,将一维数组转换为用逗号连接的字符串
        foreach ($array2D as $v) {
            $v = join(",", $v);
            $temp[] = $v;
        }
        //去掉重复的字符串,也就是重复的一维数组
        $temp = array_unique($temp, SORT_NUMERIC);
        //再将拆开的数组重新组装
        foreach ($temp as $k => $v) {
            if ($stkeep) $k = $stArr[$k];
            if ($ndformat) {
                $tempArr = explode(",", $v);
                foreach ($tempArr as $ndkey => $ndval) $output[$k][$ndArr[$ndkey]] = $ndval;
            } else $output[$k] = explode(",", $v);
        }
        return $output;
    }

    /**
     * 获取全局唯一标识符
     * @param bool $trim
     * @return string
     */
    static function getGuidV4($trim = true)
    {
        // Windows
        if (function_exists('com_create_guid') === true) {
            $charid = com_create_guid();
            return $trim == true ? trim($charid, '{}') : $charid;
        }
        // OSX/Linux
        if (function_exists('openssl_random_pseudo_bytes') === true) {
            $data = openssl_random_pseudo_bytes(16);
            $data[6] = chr(ord($data[6]) & 0x0f | 0x40);    // set version to 0100
            $data[8] = chr(ord($data[8]) & 0x3f | 0x80);    // set bits 6-7 to 10
            return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4));
        }
        // Fallback (PHP 4.2+)
        mt_srand((double)microtime() * 10000);
        $charid = strtolower(md5(uniqid(rand(), true)));
        $hyphen = chr(45);                  // "-"
        $lbrace = $trim ? "" : chr(123);    // "{"
        $rbrace = $trim ? "" : chr(125);    // "}"
        $guidv4 = $lbrace .
            substr($charid, 0, 8) . $hyphen .
            substr($charid, 8, 4) . $hyphen .
            substr($charid, 12, 4) . $hyphen .
            substr($charid, 16, 4) . $hyphen .
            substr($charid, 20, 12) .
            $rbrace;
        return $guidv4;
    }

    /**
     * 根据活动时间确定活动状态（1未开始，2进行中。3已结束）
     * @param $start_time  活动开始时间
     * @param $end_time  活动结束时间
     * @return int   返回活动状态
     */
    static function judge_act_status($start_time, $end_time)
    {
        $now_time = time();
        if ($start_time == 0 || $now_time >= $start_time) {
            if ($end_time == 0) {
                $status = 2;
            } else if ($now_time > $end_time) {
                $status = 3;
            } else {
                $status = 2;
            }
        } else {
            $status = 1;
        }
        return $status;
    }

    public static function log($data, $fileAppend = true, $filename = '')
    {
        if ($fileAppend) {
            file_put_contents(CACHE_PATH.'debug'.$filename.'.log', print_r($data, true), FILE_APPEND);
            file_put_contents(CACHE_PATH.'debug'.$filename.'.log', "\n", FILE_APPEND);
        } else {
            file_put_contents(CACHE_PATH.'debug'.$filename.'.log', print_r($data, true));
        }
    }














}
?>
