<?php

class Func
{
    /**
     * 转义字符串中html标签,如果参数为数组则遍历.
     *
     * @param mixed $string 待    转换的字符
     *
     * @return mixed
     */
    public static function htmlspecialchars_deep($string)
    {
        return is_array($string) ? array_map('self::htmlspecialchars_deep', $string) : htmlspecialchars($string, ENT_QUOTES);
    }

    /**
     * 使用反斜线引用字符串,如果参数为数组则遍历.
     *
     * @param mixed $string 待    转换的字符
     *
     * @return mixed
     */
    public static function addslashes_deep($string)
    {
        return is_array($string) ? array_map('addslashes_deep', $string) : self::addslashes($string);
    }

    /**
     * 使用反斜线引用字符串,如果参数为数组则深度遍历.
     *
     * @param mixed $string 待    转换的字符
     *
     * @return mixed
     */
    public static function new_addslashes($string)
    {
        if (!is_array($string)) {
            return addslashes($string);
        }
        foreach ($string as $key => $val) {
            $string[$key] = self::new_addslashes($val);
        }

        return $string;
    }

    /**
     * 使用反斜线引用字符串.
     *
     * @param mixed $string 待    转换的对象
     *
     * @return mixed
     */
    public static function addslashes_deep_obj($obj)
    {
        if (is_object($obj)) {
            foreach ($obj as $key => $val) {
                $obj->$key = self::addslashes_deep($val);
            }
        } else {
            $obj = self::addslashes_deep($obj);
        }

        return $obj;
    }

    /**
     * 去掉字符串中的反斜线
     *
     * @param mixed $string 待    转换的字符
     *
     * @return mixed
     */
    public static function stripslashes_deep($string)
    {
        return is_array($string) ? array_map('stripslashes_deep', $string) : stripslashes($string);
    }

    /**
     * 清    除js数据中的换行与反斜线
     *
     * @param string $string 待    转换的字符
     *
     * @return string
     */
    public static function js_format($string)
    {
        return addslashes(str_replace(array("\r", "\n"), array('', ''), $string));
    }

    /**
     * 将html转换成text.
     *
     * @param string $string 待    转换的字符
     *
     * @return string
     */
    public static function text_format($string)
    {
        return nl2br(str_replace(' ', '&nbsp;', htmlspecialchars($string)));
    }

    /**
     * 格式化ID.
     *
     * @param mixed $id
     *
     * @return int
     */
    public static function id_format($id)
    {
        if (is_numeric($id)) {
            return $id;
        }
        if (is_array($id)) {
            return array_filter($id, 'is_numeric');
        }
        if (strpos($id, ',') !== false) {
            return preg_match("/^([\d]+,)+$/", $id.',') ? explode(',', $id) : false;
        }

        return false;
    }

    /**
     * 编码转换.
     *
     * @param string $_in_charset  输字符集
     * @param string $_out_charset 输出字符集
     * @param mixed  $str_or_ary   内    容
     *
     * @return mixed
     */
    public static function str_charset($in_charset, $out_charset, $str_or_arr)
    {
        $lang = array(&$in_charset, &$out_charset);
        foreach ($lang as &$l) {
            switch (strtolower(substr($l, 0, 2))) {
                case 'gb':
                    $l = 'gbk';
                    break;
                case 'bi':
                    $l = 'big5';
                    break;
                case 'ut':
                    $l = 'utf-8';
                    break;
            }
        }

        if (is_array($str_or_arr)) {
            foreach ($str_or_arr as &$v) {
                $v = self::str_charset($in_charset, $out_charset, $v);
            }
        } else {
            $str_or_arr = iconv($in_charset, $out_charset, $str_or_arr);
        }

        return $str_or_arr;
    }

    /**
     * 产生一个随机字符串.
     *
     * @param int    $length 字符串长度
     * @param string $chars  随机字符范围
     *
     * @return string
     */
    public static function random($length, $chars = '0123456789')
    {
        $hash = '';
        $max = strlen($chars) - 1;
        for ($i = 0; $i < $length; ++$i) {
            $hash .= $chars[mt_rand(0, $max)];
        }

        return $hash;
    }

    /**
     * 返回文件扩展名.
     *
     * @param string $filename 文件路径
     *
     * @return string
     */
    public static function fileext($filename)
    {
        if (strpos($filename, '?')) {
            $filename = substr($filename, 0, strpos($filename, '?'));
        }

        return pathinfo($filename, PATHINFO_EXTENSION);
    }

    /**
     * 获取视频代码所使用的播放器
     * -- 返回 video,player,playerurl 组成的数组.
     *
     * @param string $video
     *
     * @return array|string
     */
    public static function getVideoPlayer($video = '')
    {
        if (!$video) {
            return '';
        }
        $r['video'] = $video;
        $fileext = self::fileext($r['video']);
        if (preg_match('/^\[([a-zA-Z0-9]+)\]([^\[]+)(\[\/\1\])$/i', $r['video'], $matches)) {
            $r['video'] = $matches[2];
            $r['player'] = $matches[1];
            $r['playerurl'] = '';
            if ($r['player'] == 'ctvideo') {
                $new_setting = new setting();
                $video_setting = $new_setting->get('video');
                $r['playerurl'] = $video_setting['player'];
                unset($new_setting, $video_setting);
            }
        } elseif (!(stripos($r['video'], 'rtmp://') === false)) {
            $r['player'] = 'rtmp';
        } elseif ($fileext && strlen($fileext) < 7) {
            $r['player'] = $fileext;
        } else {
            $r['player'] = 'flash';
        }

        return $r;
    }

    /**
     * 将数组转换为字符串.
     *
     * @param mixed  $array 待    转化数组
     * @param string $s     分隔符
     *
     * @return string
     */
    public static function implode_ids($array, $s = ',')
    {
        if (empty($array)) {
            return '';
        }

        return is_array($array) ? implode($s, $array) : $array;
    }

    /**
     * 单词统计
     *
     * @param string $string  待    统计文本
     * @param string $charset 字符集
     *
     * @return int
     */
    public static function words_count($string, $charset = 'utf-8')
    {
        $string = strip_tags($string);
        $en_count = preg_match_all('/([[:alnum:]]|[[:punct:]])+/', $string, $matches);
        $string = preg_replace('/([[:alnum:]]|[[:space:]]|[[:punct:]])+/', '', $string);
        $zh_count = mb_strlen($string, $charset);
        $count = $en_count + $zh_count;

        return $count;
    }

    /**
     * 格式化存储单位.
     *
     * @param int  $size
     * @param bool $point 是否要小数
     *
     * @return string
     */
    public static function size_format($size, $point = true)
    {
        $decimals = 0;
        $suffix = '';
        switch (true) {
            case $size >= 1073741824:
                $decimals = 2;
                $size = round($size / 1073741824 * 100) / 100;
                $suffix = 'GB';
                break;
            case $size >= 1048576:
                $decimals = 2;
                $size = round($size / 1048576 * 100) / 100;
                $suffix = 'MB';
                break;
            case $size >= 1024:
                $decimals = 2;
                $size = round($size / 1024 * 100) / 100;
                $suffix = 'KB';
                break;
            default:
                $decimals = 0;
                $suffix = 'B';
        }

        return number_format($size, $point ? $decimals : 0).$suffix;
    }

    /**
     * 计算指定存储单位字符串的数值
     *
     * @param $size_string 存储单位字符串，如 128KB,1MB,1T,1GB 等
     *
     * @return int 以 byte 计算的容量数值
     */
    public static function size_calculate($size_string)
    {
        if (is_int($size_string)) {
            return $size_string;
        }
        $units = array('K', 'M', 'G', 'T', 'P', 'E');
        if (!preg_match('/^(\d+)(['.implode('', $units).'])?(B)?$/i', $size_string, $matches)) {
            return intval($size_string);
        }
        $value = intval($matches[1]);
        if (isset($matches[2]) && $matches[2]) {
            $index = array_search(strtoupper($matches[2]), $units);
            if ($index !== false) {
                return $value * pow(1024, $index + 1);
            }
        }

        return $value;
    }

    /**
     *    截取字符串.
     *
     * @param string $string  待    截取字符串
     * @param int    $length  截取长度，每个字符为一个长度，无论中英文
     * @param string $charset 字符字符集
     * @param string $etc     省略符
     *
     * @return string
     */
    public static function str_cutword($string, $length = 80, $charset = 'utf-8', $etc = '...')
    {
        $start = 0;
        if (!$length) {
            return $string;
        }
        if (function_exists('mb_substr')) {
            $slice = mb_substr($string, $start, $length, $charset);
        } else {
            $re['utf-8'] = "/[\x01-\x7f]|[\xc2-\xdf][\x80-\xbf]|[\xe0-\xef][\x80-\xbf]{2}|[\xf0-\xff][\x80-\xbf]{3}/";
            $re['gb2312'] = "/[\x01-\x7f]|[\xb0-\xf7][\xa0-\xfe]/";
            $re['gbk'] = "/[\x01-\x7f]|[\x81-\xfe][\x40-\xfe]/";
            $re['big5'] = "/[\x01-\x7f]|[\x81-\xfe]([\x40-\x7e]|\xa1-\xfe])/";
            preg_match_all($re[$charset], $string, $match);
            $slice = join('', array_slice($match[0], $start, $length));
        }
        if ($slice == $string) {
            return $slice;
        }

        return $slice.$etc;
    }

    public static function time_format_new($t)
    {
        $time = time() - $t;
        if ($time < 60) {
            $format_time = $time.'秒钟前';
        } elseif ($time < 3600 && $time >= 60) {
            $format_time = floor($time / 60).'分钟前';
        } elseif ($time < 86400 && $time >= 3600) {
            $format_time = floor($time / 3600).'小时前';
        } else {
            $format_time = date('Y-m-d', $t);
        }

        return $format_time;
    }

    /**
     * 友好格式化日期：已过去多久    .
     *
     * @param int    $time   输时间戳
     * @param string $format 时间格式
     * @param boolon $second 是否精确到秒
     *
     * @return string
     */
    public static function time_format($time, $format = 'Y年n月j日 G:i:s', $second = false)
    {
        $diff = TIME - $time;
        if ($diff < 60 && $second) {
            return $diff ? $diff.'秒前' : '刚刚';
        }
        $diff = ceil($diff / 60);
        if ($diff < 60) {
            return $diff ? $diff.'分钟前' : '刚刚';
        }
        $d = date('Y,n,j', TIME);
        list($year, $month, $day) = explode(',', $d);
        $today = mktime(0, 0, 0, $month, $day, $year);
        $diff = ($time - $today) / 86400;
        switch (true) {
            case $diff < -2:
                break;
            case $diff < -1:
                $format = '前天 '.($second ? 'G:i:s' : 'G:i');
                break;
            case $diff < 0:
                $format = '昨天 '.($second ? 'G:i:s' : 'G:i');
                break;
            default:
                $format = '今天 '.($second ? 'G:i:s' : 'G:i');
        }

        return date($format, $time);
    }

    /**
     * 友好格式化日期：多久    之后.
     *
     * @param int    $time        时间戳
     * @param string $full_format 超    出指定天数范围后使用的时间戳
     * @param int    $day_max     指定一个天数范围，当剩余天数大于该天数时，返回 $full_format 格式的时间
     *
     * @return string 格式化结果
     */
    public static function time_format_after($time, $full_format = 'Y-m-d H:i:s', $day_max = 30)
    {
        $diff = $time - TIME;
        if ($diff == 0) {
            return '现在';
        }
        if ($diff < 0) {
            return time_format($time, $full_format, true);
        }
        if ($diff < 60) {
            return $diff.'秒后';
        }
        $minute = ceil($diff / 60);
        if ($minute < 60) {
            return $minute.'分钟后';
        }
        $day = ceil($diff / 86400);
        if ($day_max && $day > $day_max) {
            return date($full_format, $time);
        }
        $time = date('G:i', $time);
        if ($day < 1) {
            return '今天 '.$time;
        }
        if ($day < 2) {
            return '明天 '.$time;
        }
        if ($day < 3) {
            return '后天 '.$time;
        }

        return $day.'天后';
    }

    /**
     * 友好格式化时时：将转换为时分秒显示.
     *
     * @param int $second 秒数
     *
     * @return string
     */
    public static function second_format($second)
    {
        $hour = $minute = 0;
        $str = '';
        if ($second > 3600) {
            $hour = floor($second / 3600);
            $second = $second % 3600;
        }
        if ($second > 60) {
            $minute = floor($second / 60);
            $second = $second % 60;
        }
        if ($hour) {
            $str .= $hour.'小时';
        }
        if ($minute) {
            $str .= $minute.'分';
        }
        if ($second) {
            $str .= $second.'秒';
        }

        return $str;
    }

    /**
     * 截取字符串.
     *
     * @param string $string  原始字符串
     * @param int    $length  截取长度
     * @param string $dot     省略符
     * @param string $charset 字符集
     *
     * @return string
     */
    public static function str_cut($string, $length, $dot = '...', $charset = 'utf-8')
    {
        $strlen = strlen($string);
        if ($strlen <= $length) {
            return $string;
        }
        $specialchars = array('&amp;', '&quot;', '&#039;', '&lt;', '&gt;');
        $entities = array('&', '"', "'", '<', '>');
        $string = str_replace($specialchars, $entities, $string);
        $strcut = '';
        if (strtolower($charset) == 'utf-8') {
            $n = $tn = $noc = 0;
            while ($n < $strlen) {
                $t = ord($string[$n]);
                if ($t == 9 || $t == 10 || (32 <= $t && $t <= 126)) {
                    $tn = 1;
                    ++$n;
                    ++$noc;
                } elseif (194 <= $t && $t <= 223) {
                    $tn = 2;
                    $n += 2;
                    $noc += 2;
                } elseif (224 <= $t && $t < 239) {
                    $tn = 3;
                    $n += 3;
                    $noc += 2;
                } elseif (240 <= $t && $t <= 247) {
                    $tn = 4;
                    $n += 4;
                    $noc += 2;
                } elseif (248 <= $t && $t <= 251) {
                    $tn = 5;
                    $n += 5;
                    $noc += 2;
                } elseif ($t == 252 || $t == 253) {
                    $tn = 6;
                    $n += 6;
                    $noc += 2;
                } elseif (bin2hex($string[$n]) >= 65281 || bin2hex($string[$n]) <= 65374) {
                    $tn = 3;
                    $n += 3;
                    $noc += 2;
                } else {
                    ++$n;
                }
                if ($noc >= $length) {
                    break;
                }
            }
            if ($noc > $length) {
                $n -= $tn;
            }
            $strcut = substr($string, 0, $n);
        } else {
            $dotlen = strlen($dot);
            $maxi = $length - $dotlen - 1;
            for ($i = 0; $i < $maxi; ++$i) {
                $strcut .= ord($string[$i]) > 127 ? $string[$i].$string[++$i] : $string[$i];
            }
        }
        if (strlen($strcut) == $strlen) {
            return $string;
        } else {
            return $strcut.$dot;
        }
    }

    /**
     * 生成缩略图.
     *
     * @param string $img     原始图片
     * @param int    $width   缩略图宽
     * @param int    $height  缩略图高
     * @param int    $is_abs  是否为绝对路径
     * @param null   $default 当图片不存在时的默认图片
     * @param mixed  $cut     new! 是否采用新的裁剪算法，如果为 int，则该值为新算法中对应的裁剪位置, null为不使用
     * @param int    $quality 缩略图质量
     *
     * @return string|null 缩略图地址
     */
    public static function thumb($img, $width, $height, $is_abs = 1, $default = null, $cut = 1, $quality = null)
    {
        if (empty($img)) {
            return is_null($default) ? IMG_URL.'images/nopic.gif' : $default;
        }
        if (!extension_loaded('gd')) {
            return $img;
        }
        if (preg_match('/^('.preg_quote(UPLOAD_URL, '/').'|'.preg_quote(UPLOAD_PATH, '/').')(.*)$/', $img, $matches)) {
            $img = $matches[2];
        }
        if (strpos($img, '://') || !file_exists(UPLOAD_PATH.$img)) {
            return $img;
        }
        $basename = basename($img);
        $origin_prefix = 'orig_';
        if (strpos($basename, $origin_prefix) === 0) {
            $basename = substr($basename, strlen($origin_prefix));
        }
        // $newimg = dirname($img).'/thumb_'.$width.'_'.$height.'_'.$basename;
        $file_type = explode('.', $basename)[1];
        $newimg = dirname($img).'/thumb_'.$width.'_'.$height.'_'.md5($width.'_'.$height.'_'.$basename).'.'.$file_type;
        if (!file_exists(UPLOAD_PATH.$newimg) || filemtime(UPLOAD_PATH.$newimg) < filemtime(UPLOAD_PATH.$img)) {
            $image = new \Img();
            if (is_null($quality)) {
                $image->set_thumb($width, $height);
            } else {
                $image->set_thumb($width, $height, $quality);
            }
            if (!is_null($cut)) {
                $newimg = $image->thumb_cut(UPLOAD_PATH.$img, UPLOAD_PATH.$newimg, is_int($cut) ? $cut : 0, true) ? $newimg : $img;
            } else {
                $newimg = $image->_thumb(UPLOAD_PATH.$img, UPLOAD_PATH.$newimg) ? $newimg : $img;
            }
        }
        if ($is_abs) {
            $newimg = UPLOAD_URL.$newimg;
        }

        return $newimg;
    }

    /**
     * 数据格式化解码，自动检测是JSON编码还是序列化编码
     *
     * @param string $data
     *
     * @return string
     */
    public static function decodeData($data)
    {
        return is_array($data)
            ? $data
            : ($data[0] == '{' || $data[0] == '[') ? json_decode($data, true) : unserialize($data);
    }

    /**
     * 数据格式化编码（JSON）.
     *
     * @param string $data
     *
     * @return string
     */
    public static function encodeData($data)
    {
        return json_encode($data);
    }

    /**
     * 字符串编码（escape）.
     *
     * @param string $str     待    编码字符串
     * @param string $charset 字符集
     *
     * @return string
     */
    public static function escape($str, $charset = 'utf-8')
    {
        preg_match_all("/[\x80-\xff].|[\x01-\x7f]+/", $str, $r);
        $ar = $r[0];
        foreach ($ar as $k => $v) {
            $ar[$k] = ord($v[0]) < 128 ? rawurlencode($v) : '%u'.bin2hex(iconv($charset, 'UCS-2', $v));
        }

        return join('', $ar);
    }

    /**
     * 字符串解码（unescape）.
     *
     * @param string $str     待解码字符串
     * @param string $charset 字符集
     *
     * @return string
     */
    public static function unescape($str, $charset = 'utf-8')
    {
        $str = rawurldecode($str);
        $str = preg_replace("/\%u([0-9A-Z]{4})/es", "iconv('UCS-2', '$charset', pack('H4', '$1'))", $str);

        return $str;
    }

    /**
     * 路径格式化.
     *
     * @param string $dir
     *
     * @return string
     */
    public static function format_dir($dir)
    {
        return rtrim(str_replace(array('/', '\\'), DIRECTORY_SEPARATOR, $dir), DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR;
    }

    /**
     * url格式化.
     *
     * @param string $url
     *
     * @return string
     */
    public static function format_url($url)
    {
        return str_replace('\\', '/', $url);
    }

    /**
     * 向浏览器输出内容,格式化标准HTTP头.
     *
     * @param string $data
     *
     * @return strign
     */
    public static function output($data)
    {
        $strlen = strlen($data);
        if (isset($_SERVER['HTTP_ACCEPT_ENCODING']) && $strlen > 255 && extension_loaded('zlib') && !ini_get('zlib.output_compression') && ini_get('output_handler') != 'ob_gzhandler') {
            $data = gzencode($data, 4);
            $strlen = strlen($data);
            header('Content-Encoding: gzip');
            header('Vary: Accept-Encoding');
        }
        header('X-Powered-By: CMSTOP/1.0.0');
        header('Last-Modified: '.gmdate('D, d M Y H:i:s').' GMT');
        header('ETag: "'.$strlen.'-'.time().'"');
        header('Accept-Ranges: bytes');

        return $data;
    }

    /**
     * 获取置文件一个键的值
     *
     * @param string $file    置文件
     * @param string $key     置键
     * @param mixed  $default 默认值
     *
     * @return mixed
     */
    public static function config($file, $key = null, $default = null)
    {
        return config::get($file, $key, $default);
    }

    /**
     * 获取app设置.
     *
     * @param string $app
     * @param string $var 变量名,默认返回部
     *
     * @return
     */
    public static function setting($app, $var = null)
    {
        return setting::get($app, $var);
    }

    /**
     * 查询数据库.
     *
     * @param string $table 表名
     * @param string $id    按主键查询
     * @param string $field 查询字段
     *
     * @return array
     */
    public static function table($table, $id = null, $field = null)
    {
        //当同一个脚本多次调用table函数，直接返回，不用再去连接redis读取缓存
        static $_staticCache;
        if (isset($_staticCache[$table])) {
            if (is_null($id)) {
                return $_staticCache[$table];
            }

            return is_null($field) ? $_staticCache[$table][$id] : (isset($_staticCache[$table][$id][$field]) ? $_staticCache[$table][$id][$field] : false);
        }

        //如果查询的表缓存过，直接从缓存中返回数据，否则从数据库查询
        if ($_cache = \Cache::get('table_'.$table)) {
            $_staticCache[$table] = $_cache;
            if (is_null($id)) {
                return $_cache;
            }

            return is_null($field) ? $_cache[$id] : (isset($_cache[$id][$field]) ? $_cache[$id][$field] : false);
        } else {
            if (is_null($id)) {
                static $result;
                if (!isset($result[$table])) {
                    $array = array();
                    $db = \Phalcon\Di::getDefault()->get('db');
                    $primary = self::get_primary('xm_'.$table);
                    $fields = is_null($field) ? '*' : (strpos($field, $primary) === false ? $primary.','.$field : $field);

                    $data = $db->fetchAll("SELECT $fields FROM `xm_$table` ORDER BY `$primary`");
                    if (is_array($data)) {
                        foreach ($data as $k => $v) {
                            if (!isset($v[$primary])) {
                                break;
                            }
                            $key = $v[$primary];
                            $array[$key] = $v;
                        }
                    }
                    $result[$table] = $array;
                }

                return $result[$table];
            } else {
                static $row;
                $key = $table.'_'.$id;
                if (!isset($row[$key])) {
                    $db = \Phalcon\Di::getDefault()->get('db');
                    $primary = self::get_primary('xm_'.$table);
                    $row[$key] = $db->fetchOne("SELECT * FROM `xm_$table` WHERE `$primary`=$id");
                }

                return (is_null($field) && !isset($row[$key][$field])) ? $row[$key] : $row[$key][$field];
            }
        }
    }

    /**
     * 获取数据表主键.
     *
     * @param string $table 表名，无前缀
     */
    public static function get_primary($table)
    {
        static $result = array();

        if (!in_array($table, $result)) {
            $primarys = array();

            $db = \Phalcon\Di::getDefault()->get('db');
            $sql = "SELECT TABLE_NAME,COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS 
                WHERE TABLE_SCHEMA='".$GLOBALS['config']['dbOnline']['dbname']."' AND COLUMN_KEY='PRI'";
            $primarys = $db->fetchAll($sql);
            foreach ($primarys as $primary) {
                $result[$primary['TABLE_NAME']] = $primary['COLUMN_NAME'];
            }
        }

        return $result[$table];
    }

    /**
     * 生成带参数的URL.
     *
     * @param string $url   基础url
     * @param array  $query 参数
     * @param bool   $mode  是否转义
     *
     * @return string
     */
    public static function url_query($url, $query = array(), $mode = false)
    {
        if ($query) {
            $data = parse_url($url);
            if (!$data) {
                return false;
            }
            if (isset($data['query'])) {
                parse_str($data['query'], $q);
                $query = array_merge($q, $query);
            }
            $data['query'] = http_build_query($query);
            $url = http_build_url($data, $mode);
        }

        return $url;
    }

    /**
     * 根据数组创建URL.
     *
     * @param array $data
     * @param bool  $mode 是否转义
     *
     * @return string
     */
    public static function http_build_url($data, $mode = false)
    {
        if (!is_array($data)) {
            return false;
        }
        $url = isset($data['scheme']) ? $data['scheme'].'://' : '';
        if (isset($data['user'])) {
            $url .= $data['user'];
        }
        if (isset($data['pass'])) {
            $url .= ':'.$data['pass'];
        }
        if (isset($data['user'])) {
            $url .= '@';
        }
        if (isset($data['host'])) {
            $url .= $data['host'];
        }
        if (isset($data['port'])) {
            $url .= ':'.$data['port'];
        }
        if (isset($data['path'])) {
            $url .= $data['path'];
        }
        if (isset($data['query'])) {
            $url .= '?'.($mode ? str_replace('&', '&amp;', $data['query']) : $data['query']);
        }
        if (isset($data['fragment'])) {
            $url .= '#'.$data['fragment'];
        }

        return $url;
    }

    /**
     * 分页函数.
     *
     * @param int    $total    总条目
     * @param int    $page     当前页码
     * @param int    $pagesize 每页条数
     * @param int    $offset   页码显示数量控制（n*2+1）
     * @param string $url      基础URL
     * @param bool   $mode     是否转义
     * @param string $tag      页码标签
     *
     * @return string
     */
    public static function pages($total, $page = 1, $pagesize = 20, $offset = 2, $url = null, $mode = false, $tag = 'li', $class = 'row', $prev = '上一页', $next = '下一页')
    {
        if ($total <= $pagesize) {
            return '';
        }
        $page = max(intval($page), 1);
        $pages = ceil($total / $pagesize);
        $page = min($pages, $page);
        $prepage = max($page - 1, 1);
        $nextpage = min($page + 1, $pages);
        $from = max($page - $offset, 2);
        if ($pages - $page - $offset < 1) {
            $from = max($pages - $offset * 2 - 1, 2);
        }
        $to = min($page + $offset, $pages - 1);
        if ($page - $offset < 2) {
            $to = min($offset * 2 + 2, $pages - 1);
        }
        $more = 1;
        if ($pages <= ($offset * 2 + 5)) {
            $from = 2;
            $to = $pages - 1;
            $more = 0;
        }
        $p_start_tag = $tag ? '<'.$tag.'>' : '';
        $p_end_tag = $tag ? '</'.$tag.'>' : '';
        $str = '';
        if ($page <= 1) {
            $str .= $p_start_tag.'<a href="javascript:void(0);" class="prev disable">'.$prev.'</a>'.$p_end_tag;
        } else {
            $str .= $p_start_tag.'<a href="'.pages_url($url, $prepage, $mode).'" class="prev">'.$prev.'</a>'.$p_end_tag;
        }
        $str .= $page == 1 ? $p_start_tag.'<a href="javascript:void(0);" class="'.$class.'">1</a>'.$p_end_tag : $p_start_tag.'<a href="'.pages_url($url, 1, $mode).'">1'.($from > 2 && $more ? ' ...' : '').'</a>'.$p_end_tag;
        if ($to >= $from) {
            for ($i = $from; $i <= $to; ++$i) {
                $str .= $i == $page ? $p_start_tag.'<a href="javascript:void(0);" class="'.$class.'">'.$i.'</a>'.$p_end_tag : $p_start_tag.'<a href="'.pages_url($url, $i, $mode).'">'.$i.'</a>'.$p_end_tag;
            }
        }
        $str .= $page == $pages ? $p_start_tag.'<a href="javascript:void(0);" class="'.$class.'">'.$pages.'</a>'.$p_end_tag : $p_start_tag.'<a href="'.pages_url($url, $pages, $mode).'">'.($to < $pages - 1 && $more ? '... ' : '').$pages.'</a>'.$p_end_tag;
        if ($page >= $pages) {
            $str .= $p_start_tag.'<a href="javascript:void(0);" class="next disable">'.$next.'</a>'.$p_end_tag;
        } else {
            $str .= $p_start_tag.'<a href="'.pages_url($url, $nextpage, $mode).'" class="next">'.$next.'</a>'.$p_end_tag;
        }

        return $str;
    }

    /**
     * 生成分页URL.
     *
     * @param string $url  基础URL
     * @param int    $page 分页页码
     * @param bool   $mode 是否转义
     *
     * @return string
     */
    public static function pages_url($url, $page, $mode = false)
    {
        if (!$url) {
            $url = remove_xss(URL);
        }
        if (strpos($url, '$page') === false) {
            return url_query($url, array('page' => $page), $mode);
        }

        return preg_replace('#{?\$page}?[\b]?#', $page, $url);
    }

    /**
     * 移除字符串中可能存在的的 XSS 字符串.
     *
     * @see http://doxygen.frozenkiwi.com/typo3/html/d4/dee/RemoveXSS_8php_source.html#l00036
     *
     * @param $val 要过滤的字符串
     * @param string $replaceString XSS 字符串的替换字符
     *
     * @return mixed 替换结果
     */
    public static function remove_xss($val, $replaceString = '<x>')
    {
        // don't use empty $replaceString because then no XSS-remove will be done
        if ($replaceString == '') {
            $replaceString = '<x>';
        }
        // remove all non-printable characters. CR(0a) and LF(0b) and TAB(9) are allowed
        // this prevents some character re-spacing such as <java\0script>
        // note that you have to handle splits with \n, \r, and \t later since they *are* allowed in some inputs
        $val = preg_replace('/([\x00-\x08][\x0b-\x0c][\x0e-\x19])/', '', $val);

        // straight replacements, the user should never need these since they're normal characters
        // this prevents like <IMG SRC=&#X40&#X61&#X76&#X61&#X73&#X63&#X72&#X69&#X70&#X74&#X3A&#X61&#X6C&#X65&#X72&#X74&#X28&#X27&#X58&#X53&#X53&#X27&#X29>
        $searchHexEncodings = '/&#[xX]0{0,8}(21|22|23|24|25|26|27|28|29|2a|2b|2d|2f|30|31|32|33|34|35|36|37|38|39|3a|3b|3d|3f|40|41|42|43|44|45|46|47|48|49|4a|4b|4c|4d|4e|4f|50|51|52|53|54|55|56|57|58|59|5a|5b|5c|5d|5e|5f|60|61|62|63|64|65|66|67|68|69|6a|6b|6c|6d|6e|6f|70|71|72|73|74|75|76|77|78|79|7a|7b|7c|7d|7e);?/ie';
        $searchUnicodeEncodings = '/&#0{0,8}(33|34|35|36|37|38|39|40|41|42|43|45|47|48|49|50|51|52|53|54|55|56|57|58|59|61|63|64|65|66|67|68|69|70|71|72|73|74|75|76|77|78|79|80|81|82|83|84|85|86|87|88|89|90|91|92|93|94|95|96|97|98|99|100|101|102|103|104|105|106|107|108|109|110|111|112|113|114|115|116|117|118|119|120|121|122|123|124|125|126);?/ie';
        while (preg_match($searchHexEncodings, $val) || preg_match($searchUnicodeEncodings, $val)) {
            $val = preg_replace($searchHexEncodings, "chr(hexdec('\\1'))", $val);
            $val = preg_replace($searchUnicodeEncodings, "chr('\\1')", $val);
        }

        // now the only remaining whitespace attacks are \t, \n, and \r
        $ra1 = array('javascript', 'vbscript', 'expression', 'applet', 'meta', 'xml', 'blink', 'link', 'style', 'script', 'embed', 'object', 'iframe', 'frame', 'frameset', 'ilayer', 'layer', 'bgsound', 'title', 'base', 'onabort', 'onactivate', 'onafterprint', 'onafterupdate', 'onbeforeactivate', 'onbeforecopy', 'onbeforecut', 'onbeforedeactivate', 'onbeforeeditfocus', 'onbeforepaste', 'onbeforeprint', 'onbeforeunload', 'onbeforeupdate', 'onblur', 'onbounce', 'oncellchange', 'onchange', 'onclick', 'oncontextmenu', 'oncontrolselect', 'oncopy', 'oncut', 'ondataavailable', 'ondatasetchanged', 'ondatasetcomplete', 'ondblclick', 'ondeactivate', 'ondrag', 'ondragend', 'ondragenter', 'ondragleave', 'ondragover', 'ondragstart', 'ondrop', 'onerror', 'onerrorupdate', 'onfilterchange', 'onfinish', 'onfocus', 'onfocusin', 'onfocusout', 'onhelp', 'onkeydown', 'onkeypress', 'onkeyup', 'onlayoutcomplete', 'onload', 'onlosecapture', 'onmousedown', 'onmouseenter', 'onmouseleave', 'onmousemove', 'onmouseout', 'onmouseover', 'onmouseup', 'onmousewheel', 'onmove', 'onmoveend', 'onmovestart', 'onpaste', 'onpropertychange', 'onreadystatechange', 'onreset', 'onresize', 'onresizeend', 'onresizestart', 'onrowenter', 'onrowexit', 'onrowsdelete', 'onrowsinserted', 'onscroll', 'onselect', 'onselectionchange', 'onselectstart', 'onstart', 'onstop', 'onsubmit', 'onunload');
        $ra_tag = array('applet', 'meta', 'xml', 'blink', 'link', 'style', 'script', 'embed', 'object', 'iframe', 'frame', 'frameset', 'ilayer', 'layer', 'bgsound', 'title', 'base');
        $ra_attribute = array('style', 'onabort', 'onactivate', 'onafterprint', 'onafterupdate', 'onbeforeactivate', 'onbeforecopy', 'onbeforecut', 'onbeforedeactivate', 'onbeforeeditfocus', 'onbeforepaste', 'onbeforeprint', 'onbeforeunload', 'onbeforeupdate', 'onblur', 'onbounce', 'oncellchange', 'onchange', 'onclick', 'oncontextmenu', 'oncontrolselect', 'oncopy', 'oncut', 'ondataavailable', 'ondatasetchanged', 'ondatasetcomplete', 'ondblclick', 'ondeactivate', 'ondrag', 'ondragend', 'ondragenter', 'ondragleave', 'ondragover', 'ondragstart', 'ondrop', 'onerror', 'onerrorupdate', 'onfilterchange', 'onfinish', 'onfocus', 'onfocusin', 'onfocusout', 'onhelp', 'onkeydown', 'onkeypress', 'onkeyup', 'onlayoutcomplete', 'onload', 'onlosecapture', 'onmousedown', 'onmouseenter', 'onmouseleave', 'onmousemove', 'onmouseout', 'onmouseover', 'onmouseup', 'onmousewheel', 'onmove', 'onmoveend', 'onmovestart', 'onpaste', 'onpropertychange', 'onreadystatechange', 'onreset', 'onresize', 'onresizeend', 'onresizestart', 'onrowenter', 'onrowexit', 'onrowsdelete', 'onrowsinserted', 'onscroll', 'onselect', 'onselectionchange', 'onselectstart', 'onstart', 'onstop', 'onsubmit', 'onunload');
        $ra_protocol = array('javascript', 'vbscript', 'expression');

        //remove the potential &#xxx; stuff for testing
        $val2 = preg_replace('/(&#[xX]?0{0,8}(9|10|13|a|b);)*\s*/i', '', $val);
        $ra = array();

        foreach ($ra1 as $ra1word) {
            //stripos is faster than the regular expressions used later
            //and because the words we're looking for only have chars < 0x80
            //we can use the non-multibyte safe version
            if (stripos($val2, $ra1word) !== false) {
                //keep list of potential words that were found
                if (in_array($ra1word, $ra_protocol)) {
                    $ra[] = array($ra1word, 'ra_protocol');
                }
                if (in_array($ra1word, $ra_tag)) {
                    $ra[] = array($ra1word, 'ra_tag');
                }
                if (in_array($ra1word, $ra_attribute)) {
                    $ra[] = array($ra1word, 'ra_attribute');
                }
                //some keywords appear in more than one array
            //these get multiple entries in $ra, each with the appropriate type
            }
        }
        //only process potential words
        if (count($ra) > 0) {
            // keep replacing as long as the previous round replaced something
            $found = true;
            while ($found == true) {
                $val_before = $val;
                for ($i = 0; $i < sizeof($ra); ++$i) {
                    $pattern = '';
                    for ($j = 0; $j < strlen($ra[$i][0]); ++$j) {
                        if ($j > 0) {
                            $pattern .= '((&#[xX]0{0,8}([9ab]);)|(&#0{0,8}(9|10|13);)|\s)*';
                        }
                        $pattern .= $ra[$i][0][$j];
                    }
                    //handle each type a little different (extra conditions to prevent false positives a bit better)
                    switch ($ra[$i][1]) {
                    case 'ra_protocol':
                        //these take the form of e.g. 'javascript:'
                        $pattern .= '((&#[xX]0{0,8}([9ab]);)|(&#0{0,8}(9|10|13);)|\s)*(?=:)';
                        break;
                    case 'ra_tag':
                        //these take the form of e.g. '<SCRIPT[^\da-z] ....';
                        $pattern = '(?<=<)'.$pattern.'((&#[xX]0{0,8}([9ab]);)|(&#0{0,8}(9|10|13);)|\s)*(?=[^\da-z])';
                        break;
                    case 'ra_attribute':
                        //these take the form of e.g. 'onload='  Beware that a lot of characters are allowed
                        //between the attribute and the equal sign!
                        $pattern .= '[\s\!\#\$\%\&\(\)\*\~\+\-\_\.\,\:\;\?\@\[\/\|\\\\\]\^\`]*(?==)';
                        break;
                }
                    $pattern = '/'.$pattern.'/i';
                    // add in <x> to nerf the tag
                    $replacement = substr_replace($ra[$i][0], $replaceString, 2, 0);
                    // filter out the hex tags
                    $val = preg_replace($pattern, $replacement, $val);
                    if ($val_before == $val) {
                        // no replacements were made, so exit the loop
                        $found = false;
                    }
                }
            }
        }

        return $val;
    }

    /**
     * SQL: 获得某个时间之后条件语句.
     *
     * @param string $field
     * @param string $mintime 时间戳
     *
     * @return string
     */
    public static function where_mintime($field, $mintime)
    {
        if (!$mintime) {
            return '';
        }
        $mintime = trim($mintime);
        if (!is_numeric($mintime)) {
            if (strlen($mintime) == 10) {
                $mintime .= ' 00:00:00';
            }
            $mintime = strtotime($mintime);
        }
        $where = "$field>=$mintime";

        return $where;
    }

    /**
     * SQL: 获得某个时间之前条件语句.
     *
     * @param string $field
     * @param string $maxtime 时间戳
     *
     * @return string
     */
    public static function where_maxtime($field, $maxtime)
    {
        if (!$maxtime) {
            return '';
        }
        $maxtime = trim($maxtime);
        if (!is_numeric($maxtime)) {
            if (strlen($maxtime) == 10) {
                $maxtime .= ' 23:59:59';
            }
            $maxtime = strtotime($maxtime);
        }
        $where = "$field<=$maxtime";

        return $where;
    }

    /**
     * SQL: 获得键字查询语句.
     *
     * @param string $field
     * @param string $keywords
     *
     * @return string
     */
    public static function where_keywords($field, $keywords)
    {
        $keywords = trim($keywords);
        if ($keywords === '') {
            return '';
        }
        $keywords = preg_replace('/\s+/', '%', addcslashes($keywords, '%_'));
        $where = "$field LIKE '%$keywords%'";

        return $where;
    }

    /**
     * SQL: 获得栏目ID查询语句.
     *
     * @param string $field
     * @param string $catid
     *
     * @return string
     */
    public static function where_catid($field, $catid)
    {
        if (!is_array($catid)) {
            $catid = trim($catid);
            if (!($catid = array_filter(array_map('intval', explode(',', $catid))))) {
                return '';
            }
            $catid = (array) $catid;
        }
        $result = $catid;
        foreach ($catid as $id) {
            $childids = table('category', $id, 'childids');
            if ($childids) {
                $result[] = $childids;
            }
        }
        $result = implode(',', $result);

        return "$field IN ($result)";
    }

    /**
     * 写文件.
     *
     * @param string $file   文件名
     * @param string $data   文件内容
     * @param bool   $append 是否追加写
     *
     * @return int
     */
    public static function write_file($file, $data, $append = false)
    {
        $dir = dirname($file);
        if (!is_dir($dir)) {
            \Folder::create($dir);
        }

        $result = false;
        // 加入缓存控制
        // if (file_exists($file)) {
        //     $_key = "write_file_{$file}_{$append}";
        //     $_sign = md5($data);
        //     if (\Cache::get($_key) == $_sign) {
        //         return strlen($data);
        //     }
        //     \Cache::save($_key, $_sign);
        // }
        // 缓存控制结束
        if ($fp = @fopen($file, $append ? 'ab' : 'wb')) {
            $result = @fwrite($fp, $data);
            @fclose($fp);
            @chmod($file, 0777);
        }

        return $result;
    }

    /**
     * 读取缓存.
     *
     * @param string $file       文件名
     * @param string $path       文件路径，默认为CACHE_PATH
     * @param bool   $iscachevar 是否启用缓存
     *
     * @return array
     */
    public static function cache_read($file, $path = null, $iscachevar = 0)
    {
        if (!$path) {
            $path = CACHE_PATH;
        }
        $cachefile = $path.$file;
        if ($iscachevar) {
            global $TEMP;
            $key = 'cache_'.substr($file, 0, -4);

            return isset($TEMP[$key]) ? $TEMP[$key] : $TEMP[$key] = @include $cachefile;
        }

        return @include $cachefile;
    }

    /**
     * 写缓存.
     *
     * @param string $file  文件名
     * @param array  $array 缓存内    容
     * @param string $path  文件路径，默认CACHE_PATH
     *
     * @return int
     */
    public static function cache_write($file, $array, $path = null)
    {
        if (!is_array($array)) {
            return false;
        }
        $array = "<?php\nreturn ".var_export($array, true).';';
        $cachefile = ($path ? $path : CACHE_PATH).$file;
        $strlen = \Func::write_file($cachefile, $array);

        return $strlen;
    }

    /**
     * 删除缓存.
     *
     * @param string $file
     * @param string $path
     *
     * @return bool
     */
    public static function cache_delete($file, $path = '')
    {
        $cachefile = ($path ? $path : CACHE_PATH).$file;

        return @unlink($cachefile);
    }

    /**
     * 写php错误日志.
     *
     * @param string $errno    错误编号
     * @param string $errmsg   错误信息
     * @param string $filename 错误文件
     * @param string $linenum  错误行数
     * @param mixed  $vars     错误参数
     */
    public static function php_error_log($errno, $errmsg, $filename, $linenum, $vars)
    {
        $filename = str_replace(ROOT_PATH, '.', $filename);
        $filename = str_replace('\\', '/', $filename);
        if (!defined('E_STRICT')) {
            define('E_STRICT', 2048);
        }
        $dt = date('Y-m-d H:i:s');
        $errortype = array(
            E_ERROR => 'Error',
            E_WARNING => 'Warning',
            E_PARSE => 'Parsing Error',
            E_NOTICE => 'Notice',
            E_CORE_ERROR => 'Core Error',
            E_CORE_WARNING => 'Core Warning',
            E_COMPILE_ERROR => 'Compile Error',
            E_COMPILE_WARNING => 'Compile Warning',
            E_USER_ERROR => 'User Error',
            E_USER_WARNING => 'User Warning',
            E_USER_NOTICE => 'User Notice',
            E_STRICT => 'Runtime Notice',
        );
        $user_errors = array(E_USER_ERROR, E_USER_WARNING, E_USER_NOTICE);
        $err = "<errorentry>\n";
        $err .= "\t<datetime>".$dt."</datetime>\n";
        $err .= "\t<errornum>".$errno."</errornum>\n";
        $err .= "\t<errortype>".$errortype[$errno]."</errortype>\n";
        $err .= "\t<errormsg>".$errmsg."</errormsg>\n";
        $err .= "\t<scriptname>".$filename."</scriptname>\n";
        $err .= "\t<scriptlinenum>".$linenum."</scriptlinenum>\n";
        if (in_array($errno, $user_errors)) {
            $err .= "\t<vartrace>".wddx_serialize_value($vars, 'Variables')."</vartrace>\n";
        }
        $err .= "</errorentry>\n\n";
        $logfile = APP_PATH.'data/logs/'.date('Y-m-d').'.xml';
        if (!is_dir(APP_PATH.'data/logs/')) {
            @mkdir(APP_PATH.'data/logs/');
        }
        @error_log($err, 3, $logfile);
        @chmod($logfile, 0777);
    }

    /**
     * 利用curl模拟浏览器发送请求
     *
     * @param string       $url        请求的URL
     * @param array|string $post       post数据
     * @param int          $timeout    执行超    时时间
     * @param bool         $sendcookie 是否发送当前cookie
     * @param array        $options    可选的CURL参数
     *
     * @return array
     */
    public static function request($url, $post = null, $timeout = 40, $sendcookie = true, $options = array())
    {
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_HEADER, 0);
        curl_setopt($ch, CURLOPT_USERAGENT, $_SERVER['HTTP_USER_AGENT'] ? $_SERVER['HTTP_USER_AGENT'] : 'xinmeminternalloginuseragent');
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 35);
        curl_setopt($ch, CURLOPT_TIMEOUT, $timeout ? $timeout : 40);
        if ($sendcookie) {
            $cookie = '';
            foreach ($_COOKIE as $key => $val) {
                $cookie .= rawurlencode($key).'='.rawurlencode($val).';';
            }
            curl_setopt($ch, CURLOPT_COOKIE, $cookie);
        }
        if ($post) {
            curl_setopt($ch, CURLOPT_POST, 1);
            curl_setopt($ch, CURLOPT_POSTFIELDS, is_array($post) ? http_build_query($post) : $post);
        }

        if (!ini_get('safe_mode') && ini_get('open_basedir') == '') {
            curl_setopt($ch, CURLOPT_FOLLOWLOCATION, 1);
        }
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);

        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 0);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, 0);

        $uri = parse_url($url);
        curl_setopt($ch, CURLOPT_REFERER, $uri['host']);

        foreach ($options as $key => $value) {
            curl_setopt($ch, $key, $value);
        }

        $ret = curl_exec($ch);
        $httpcode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $content_length = curl_getinfo($ch, CURLINFO_CONTENT_LENGTH_DOWNLOAD);
        if (!$content_length) {
            $content_length = curl_getinfo($ch, CURLINFO_SIZE_DOWNLOAD);
        }
        $content_type = curl_getinfo($ch, CURLINFO_CONTENT_TYPE);
        curl_close($ch);

        return array(
            'httpcode' => $httpcode,
            'content_length' => $content_length,
            'content_type' => $content_type,
            'content' => $ret,
        );
    }

    /**
     * 利用firephp输出调试到header.
     *
     * @param mixed $message  要输出的信息
     * @param bool  $showtime 是否显示执行时间
     */
    public static function console($message, $showtime = false)
    {
        /** @var $fb FirePHP */
        static $fb = null;
        static $lasttime = CMSTOP_START_TIME;

        $thistime = microtime(true);
        $usedtime = $thistime - $lasttime;
        $lasttime = $thistime;

        $label = $showtime ? sprintf('%09.5fs', $usedtime) : null;

        if (strstr($_SERVER['HTTP_USER_AGENT'], ' Firefox/')) {
            if (is_null($fb)) {
                import('helper.firephp');
                $fb = FirePHP::getInstance(true);
            }
            $fb->info($message, $label);
        } elseif (strstr($_SERVER['HTTP_USER_AGENT'], ' Chrome/')) {
            if (!class_exists('ChromePHP', false)) {
                import('helper.chromephp');
            }
            ChromePHP::log($label, $message);
        }
    }

    /**
     * 从数组中读取指定键值的值
     *
     * @param array  $array   要读取的数组
     * @param string $key     要读取的键
     * @param null   $default 键不存在时指定默认值
     *
     * @return mixed|null 键存在时返回值，不存在时返回 NULL
     */
    public static function value($array, $key, $default = null)
    {
        return isset($array[$key]) ? $array[$key] : $default;
    }

    /**
     * 仅    执行第一次匹替换.
     *
     * @param string $search  查找的字符串
     * @param string $replace 执行替换的字符串
     * @param string $subject 原字符串
     *
     * @return string
     */
    public static function str_replace_once($search, $replace, $subject)
    {
        $pos = strpos($subject, $search);
        if ($pos === false) {
            return $subject;
        }

        return substr_replace($subject, $replace, $pos, strlen($search));
    }

    /**
     * 移除内    容开始的 BOM 信息.
     *
     * @param string $content 要移除 BOM 头的内    容
     *
     * @return string 被移除 BOM 头后的内    容
     */
    public static function remove_bom($content)
    {
        if ($content && substr($content, 0, 3) == chr(239).chr(187).chr(191)) {
            $content = substr($content, 3);
        }

        return $content;
    }

    /**
     * 计算$url的绝对地址
     *
     * @param $url
     * @param $baseurl
     *
     * @return string
     */
    public static function absoluteurl($url, $baseurl)
    {
        $url = trim($url);
        if ($url == '' || $url == '#') {
            return $url;
        }

        $url = explode('?', $url, 2);
        $query = isset($url[1]) ? "?$url[1]" : '';
        $url = $url[0];

        if ($baseurl && !preg_match('#^(?:[a-z]{3,10}):#i', $url)) {
            $uri = parse_url($baseurl);
            $pass = isset($uri['pass']) ? ":{$uri['pass']}" : '';
            $user = isset($uri['user']) ? "{$uri['user']}{$pass}@" : '';
            $host = $uri['host'];
            $scheme = $uri['scheme'];
            if (isset($uri['port']) && !(($scheme == 'http' && $uri['port'] == 80) || ($scheme == 'https' && $uri['port'] == 443))) {
                $host .= ':'.$uri['port'];
            }
            $httphost = "{$scheme}://{$user}{$host}";
            if ($url[0] == '/') {
                $url = $httphost.$url;
            } else {
                $path = explode('/', $uri['path']);
                if (strlen($url)) {
                    $path[count($path) - 1] = $url;
                }
                $url = $httphost.implode('/', $path);
            }
        }

        while (strpos($url, './') !== false) {
            $old = $url;
            $url = preg_replace('#([^/]+/)(\.{2}/)#e', '"$1"=="$2"?"$1$2":""', $url);
            $url = str_replace('/./', '/', $url);
            if ($url == $old) {
                break;
            }
        }

        return $url.$query;
    }

    /**
     * 以自然方式截取字符串.
     *
     * TODO 效率太低，需要更好的方法
     *
     * @param $string
     * @param $length
     * @param string $dot
     *
     * @return mixed|string
     */
    public static function str_natcut($string, $length, $dot = '...')
    {
        if (!$string || !$length) {
            return $string;
        }
        $string = htmlspecialchars_decode($string);
        $string = preg_replace('/\s{2,}/', ' ', $string);
        $maxlen = min($length, mb_strlen($string, 'UTF-8'));
        $chars = preg_split('/([\xF0-\xF7][\x80-\xBF]{3}|[\xE0-\xEF][\x80-\xBF]{2}|[\xC0-\xDF][\x80-\xBF]|[\x00-\x7F])/m', $string, $maxlen + 1, PREG_SPLIT_NO_EMPTY | PREG_SPLIT_DELIM_CAPTURE);
        $index = 0;
        $length = .0;
        $total = count($chars);
        $result = array();
        while ($length < $maxlen && $index < $total) {
            $char = $chars[$index];
            if (preg_match('/[\xE0-\xEF][\x80-\xBF]{2}/', $char)) {
                if (($maxlen - $length) < 1) {
                    break;
                }
                ++$length;
            } else {
                $length += 0.5;
            }
            $result[] = $char;
            ++$index;
        }
        $result = implode('', $result);
        unset($chars, $char);

        return htmlspecialchars($result).($result == $string ? '' : $dot);
    }

    public static function str_natcutword($string, $length, $dot = '...')
    {
        return self::str_natcut($string, $length, $dot);
    }

    /**
     * 以自然的方式计算字符串长度.
     *
     * 一个汉字计算一个长度，两个英文计算一个长度
     *
     * @param $string
     *
     * @return float|int
     */
    public static function str_natcount($string)
    {
        $length = 0;
        if (!$string) {
            return $length;
        }
        $string = preg_replace('/[\xE0-\xEF][\x80-\xBF]{2}/m', '__', $string);

        return ceil(mb_strlen($string, 'UTF-8') / 2);
    }

    /**
     * 将上传文件的路径转成绝对路径.
     *
     * @param $url
     * @param string $default
     *
     * @return string
     */
    public static function abs_uploadurl($url, $default = '')
    {
        if (!$url) {
            return $default;
        }
        if (strpos($url, '://') === false) {
            return UPLOAD_URL.$url;
        }

        return $url;
    }

    /**
     * 去掉上传文件的绝对路径前缀
     *
     * @param $url
     * @param string $prefix
     *
     * @return string
     */
    public static function trim_uploadurl($url, $prefix = UPLOAD_URL)
    {
        if (empty($url)) {
            return $url;
        }

        if (strpos($url, $prefix) !== false) {
            $url = substr($url, strlen($prefix));
        }

        return $url;
    }

    public static function script_template($html)
    {
        return $html ? str_replace(array('&', '</textarea'), array('&amp;', '&lt;/textarea'), $html) : $html;
    }

    /**
     * 用于escape编码的解码
     *
     * @param $str
     * @param string $charset
     *
     * @return string
     */
    public static function urldecode_escape($str, $charset = 'UTF-8')
    {
        $str = preg_replace('/%u([0-9a-f]{3,4})/i', '&#x\\1;', urldecode($str));

        return html_entity_decode($str, null, $charset);
    }

    /**
     * 根据ip返回位置.
     *
     * @param string $ip IP字符串
     *
     * @return string
     */
    public static function iptolocation($ip)
    {
        static $iplocation = null;
        if ($iplocation == null) {
            import('helper.iplocation');
            $iplocation = new iplocation();
        }

        return $iplocation->get($ip);
    }

    /**
     * 检测并将 GBK 编码的文本转换为 UTF-8 编码
     *
     * @param string $string 要转换的文本
     *
     * @return mixed 转换之后的文本
     */
    public static function gbk_to_utf8($string)
    {
        $encoded = json_encode($string);
        if ($encoded == 'null' && $string != 'null') {
            return self::str_charset('gbk', 'utf-8', $string);
        }

        return $string;
    }

    /**
     * 将秒数转换为时间字符串.
     *
     * 如：
     * 10 将转换为 00:10，
     * 120 将转换为 02:00，
     * 3601 将转换为 01:00:01
     *
     * @param int $second 秒数
     *
     * @return string 时间字符串
     */
    public static function second_to_time($second)
    {
        $second = intval($second);
        if (!$second) {
            return '';
        }

        $hours = floor($second / 3600);
        $hours = $hours ? str_pad($hours, 2, '0', STR_PAD_LEFT) : 0;
        $second = $second % 3600;
        $minutes = floor($second / 60);
        $minutes = str_pad($minutes, 2, '0', STR_PAD_LEFT);
        $seconds = $second % 60;
        $seconds = str_pad($seconds, 2, '0', STR_PAD_LEFT);

        return implode(':', $hours ? compact('hours', 'minutes', 'seconds') : compact('minutes', 'seconds'));
    }

    /**
     * 为内    容中的键词添加链接.
     *
     * @param string $content 内    容
     * @param string $keyword 键词
     * @param string $link    链接
     * @param bool   $once    是否只替换一次
     *
     * @return string 替换后的结果
     */
    public static function keyword_add_link($content, $keyword, $link, $once = true)
    {
        if (stripos($content, $keyword) === false) {
            return $content;
        }

        $result = array();
        $pos_open = 0;
        $pos_close = 0;
        $replaced = false;

        $is_alnum = ctype_alnum($keyword);

        $parts = preg_split(
            '#(<[^>]+\/?>)#ms', $content, -1,
            PREG_SPLIT_NO_EMPTY | PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_OFFSET_CAPTURE
        );
        foreach ($parts as $part) {
            if (($once && $replaced)
                || $part[0][0] == '<' && $part[0][strlen($part[0]) - 1] == '>'
                || stripos($part[0], $keyword) === false
            ) {
                $result[] = $part[0];
                if (!$once || !$replaced) {
                    if (strtolower(substr($part[0], 0, 3)) == '<a ') {
                        $pos_open = $part[1];
                    } elseif (strtolower($part[0]) == '</a>') {
                        $pos_close = $part[1];
                    }
                }
                continue;
            }
            if ($pos_open && $pos_open > $pos_close) {
                $result[] = $part[0];
                continue;
            }
            if ($is_alnum) {
                $result[] = preg_replace(
                    '/([^a-zA-Z0-9])('.preg_quote($keyword).')([^a-zA-Z0-9])/i',
                    '\1<a href="'.$link.'" target="_blank">\2</a>\3',
                    $part[0],
                    $once ? 1 : -1
                );
                if ($part[0] == $result[count($result) - 1]) {
                    continue;
                }
            } else {
                $result[] = preg_replace(
                    '/('.preg_quote($keyword).')/i',
                    '<a href="'.$link.'" target="_blank">\1</a>',
                    $part[0],
                    $once ? 1 : -1
                );
            }
            $replaced = true;
        }

        return implode('', $result);
    }

    /**
     * 递归合并两个数组，array_merge_recursive 的覆盖版.
     *
     * 如果输的数组中有相同的字符串键名，则这些值会被合并到一个数组中去，这将递归下去，
     * 因此如果一个值本身是一个数组，本函数将按相应的条目把它合并为另一个数组。
     * 然而，如果数组有相同的数组键名，后一个值将 **会覆盖** 原来的值，而不是附加到后面。
     *
     * @param $arr1
     * @param $arr2
     *
     * @return array
     * @from http://php.net/manual/en/function.array-merge-recursive.php#42663
     */
    public static function array_merge_recursive_replace($arr1, $arr2)
    {
        if (!is_array($arr1) || !is_array($arr2)) {
            return $arr2;
        }
        foreach ($arr2 as $key => $value) {
            $arr1[$key] = array_merge_recursive_replace($arr1[$key], $value);
        }

        return $arr1;
    }

    /**
     * 二维数组按指定字段索引.
     *
     * @param $array
     * @param $key
     *
     * @return array
     */
    public static function sort_array($array, $key)
    {
        $result = array();
        foreach ($array as $item) {
            if (empty($item[$key])) {
                continue;
            }
            $result[$item[$key]] = $item;
        }

        return $result;
    }

    /**
     * 将指定字符串转化为 32 位随机字符.
     *
     * @param $input
     *
     * @return string
     */
    public static function str_short($input)
    {
        $base32 = array(
            'a', 'b', 'c', 'd', 'e', 'f', 'g', 'h',
            'i', 'j', 'k', 'l', 'm', 'n', 'o', 'p',
            'q', 'r', 's', 't', 'u', 'v', 'w', 'x',
            'y', 'z', '0', '1', '2', '3', '4', '5',
        );

        $hex = substr(md5($input), 8, 16);
        $hexLen = strlen($hex);
        $subHexLen = $hexLen / 8;
        $output = array();

        for ($i = 0; $i < $subHexLen; ++$i) {
            $subHex = substr($hex, $i * 8, 8);
            $int = 0x3FFFFFFF & (1 * ('0x'.$subHex));
            $out = '';

            for ($j = 0; $j < 6; ++$j) {
                $val = 0x0000001F & $int;
                $out .= $base32[$val];
                $int = $int >> 5;
            }

            $output[] = $out;
        }

        return implode('', $output);
    }

    /**
     * 将指定字符串转化为 32 位随机字符.
     *
     * @param string $color
     * @param string $input type
     *
     * @return string|array
     */

    /**
     * 十进制颜色代码和3原色代码互转.
     *
     * @param string $color
     * @param string $input_type
     *
     * @return array|string
     */
    public static function format_color($color, $input_type = 'hex')
    {
        if (($input_type == 'hex') && (strlen($color) == 7)) {
            $ret = array();
            $ret[] = hexdec(substr($color, 1, 2));
            $ret[] = hexdec(substr($color, 3, 2));
            $ret[] = hexdec(substr($color, 5, 2));

            return $ret;
        } elseif (($input_type == 'dec') && is_array($color)) {
            $ret = '#';
            $ret .= dechex($color[0]);
            $ret .= dechex($color[1]);
            $ret .= dechex($color[2]);

            return $ret;
        }

        return '';
    }

    /**
     * 域名标识只允许数字、字母、下划线，默认最短6位、最长30位.
     *
     * @param string $str 需要检验的字符
     *
     * @return bool
     */
    public static function isdomain($str, $start = 6, $end = 30)
    {
        if (preg_match('/^[_0-9a-z]{'.$start.','.$end.'}$/i', $str)) {
            return true;
        } else {
            return false;
        }
    }

    /**
     * 根据区块id获取区块.
     *
     * @param $id
     *
     * @return string
     */
    public static function getBlockBy($id, $type = true, $page = 1, $pcount = null)
    {
        $block = PcBlock::findFirst(['id=:id:', 'bind' => ['id' => $id]]);
        if ($block) {
            if ($block->type == PcBlock::TYPE_AUTO) {
                $data = PcBlock::getAutoBlockContent($id, $page, $pcount);
                $data = $data['data'] ? $data['data'] : array();
            } elseif ($block->type == PcBlock::TYPE_MANUAL) {
                $data = BlockContent::pcGetListBy($id, $block->line_numbers, $type);
            } elseif ($block->type == PcBlock::TYPE_HTML) {
                echo PcBlock::getHtmlBlockInclude($id);
            }
        }

        return $data;
    }

    /**
     * 根据区块id动态获取区块.主要区别在于html区块.
     *
     * @param $id
     *
     * @return string
     */
    public static function getBlockActBy($id, $type = true, $page = 1, $pcount = null)
    {
        $block = PcBlock::findFirst(['id=:id:', 'bind' => ['id' => $id]]);
        if ($block) {
            if ($block->type == PcBlock::TYPE_AUTO) {
                $data = PcBlock::getAutoBlockContent($id, $page, $pcount);
                $data = $data['data'] ? $data['data'] : array();
            } elseif ($block->type == PcBlock::TYPE_MANUAL) {
                $data = BlockContent::pcGetListBy($id, $block->line_numbers, $type);
            } elseif ($block->type == PcBlock::TYPE_HTML) {
                echo PcBlock::getHtmlBlockContent($id);
            }
        }

        return $data;
    }

    //图片旋转
    public static function pictureRotate($src, $newsrc)
    {
        //对图片缓存文件处理，旋转90度
        $exif = exif_read_data($src); //获取exif信息
        \AjaxOutput::error('旋转信息ro：'.json_encode($exif), 1);
        if (isset($exif['Orientation'])) {
            //获取源图片信息
            $info = getimagesize($src);
            $image_type = $info[2];
            $img = imagecreatefromstring(file_get_contents($src));
            switch ($exif['Orientation']) {
                case 8:
                    $newimg = imagerotate($img, 90, 0);
                    break;
                case 3:
                    $newimg = imagerotate($img, 180, 0);
                    break;
                case 6:
                    $newimg = imagerotate($img, -90, 0);
                    break;
            }
            switch ($image_type) {
                case 1:
                    imagegif($newimg, $newsrc, 90);
                    break;

                case 2:
                    imagejpeg($newimg, $newsrc, 90);
                    break;

                case 3:
                    imagesavealpha($newimg, true);
                    imagepng($newimg, $newsrc);
                    break;

                default:
                    throw new \Exception('图片格式错误', 1);
                    break;
            }
        }
    }

    //检测访问端（PC/手机）
    public static function get_device_type()
    {
        //全部变成小写字母
        $agent = strtolower($_SERVER['HTTP_USER_AGENT']);
        $type = 'other';
        //分别进行判断
        if (strpos($agent, 'iphone') || strpos($agent, 'ipad')) {
            $type = 'ios';
        }
        if (strpos($agent, 'android')) {
            $type = 'android';
        }

        return $type;
    }

    //检测文件是否存在
    public static function isExist($file, $is_local = false)
    {
//        return file_exists($file);//仅限本地文件

//        $ch = curl_init();
//        curl_setopt($ch, CURLOPT_URL, $file);
//        curl_setopt($ch, CURLOPT_TIMEOUT, 1);//设置超时时间
//        curl_setopt($ch, CURLOPT_NOBODY, 1); // 不下载
//        curl_exec($ch);
//        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
//        if($httpCode == 404){
//            return false;
//        }else{
//            return true;
//        }

        if ($is_local) {
            $dir = APP_PATH.'public/'.$GLOBALS['config']['application']['uploadDir'];
            $filename = str_replace(UPLOAD_URL, $dir, $file);
            if (file_exists($filename)) {
                return true;
            } else {
                return false;
            }
        } else {
            //只有在php的配置开启了“allow_url_fopen= On”，即允许远端访问，才可用，php默认开启
            $fp = @fopen($file, 'r');
            if ($fp) {
                return true;
            } else {
                $uri = parse_url($file);
                $ch = curl_init();
                curl_setopt($ch, CURLOPT_URL, $file);
                curl_setopt($ch, CURLOPT_REFERER, $uri['host']);
                curl_setopt($ch, CURLOPT_TIMEOUT, 1); //设置超时时间
                curl_setopt($ch, CURLOPT_NOBODY, 1); // 不下载
                curl_exec($ch);
                $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
                if ($httpCode == 404) {
                    return false;
                } else {
                    return true;
                }
            }
        }
    }

    //获取目录中的所有文件和子目录
    public static function my_scandir($dir)
    {
        if (is_dir($dir)) {
            $files = array();
            $child_dirs = scandir($dir);
            foreach ($child_dirs as $child_dir) {
                //'.'和'..'是Linux系统中的当前目录和上一级目录，必须排除掉，
                //否则会进入死循环，报segmentation falt 错误
                if ($child_dir != '.' && $child_dir != '..') {
                    if (is_dir($dir.'/'.$child_dir)) {
                        $files[$child_dir] = self::my_scandir($dir.'/'.$child_dir);
                    } else {
                        $files[] = $child_dir;
                    }
                }
            }

            return $files;
        } else {
            return $dir;
        }
    }

    //将扫描出来的文件放到一个数组中（带目录前缀）
    public static function getAllFiles($files, $path = '', $all_files = [])
    {
        //获取文件的路径
        foreach ($files as $key => $file) {
            if (!is_numeric($key)) {
                if ($path) {
                    $files_txt = self::getAllFiles($file, $path.'/'.$key);
                } else {
                    $files_txt = self::getAllFiles($file, $key);
                }
                $all_files = array_merge($all_files, $files_txt);
            } else {
                if ($path) {
                    $all_files[] = $path.'/'.$file;
                } else {
                    $all_files[] = $file;
                }
            }
        }

        return $all_files;
    }

    //将秒数转换为时长
    public static function secToTime($times)
    {
        if ($times >= 3600) {
            $result = gmstrftime('%H:%M:%S', $times);
            $result = gmdate('H:i:s', $times);
        } else {
            $result = gmstrftime('%M:%S', $times);
            $result = gmdate('i:s', $times);
        }

        return $result;
    }

    //将时长转换为秒数
    public static function durationToTime($duration)
    {
        if (!$duration || $duration == '-') {
            return 0;
        }
        $arr = explode(':', $duration);
        $result = 0;
        if (count($arr) == 2) {
            $result = (int) $arr[0] * 60 + (int) $arr[1];
        }
        if (count($arr) == 3) {
            $result = (int) $arr[0] * 3600 + (int) $arr[1] * 60 + (int) $arr[2];
        }

        return $result;
    }

    public static function outputFile($filename, $outputName, $mime)
    {
        header('Content-Description: File Transfer');
        header('Content-Type: '.$mime);
        header('Content-Disposition: attachment; filename="'.$outputName.'"');
        header('Expires: 0');
        header('Cache-Control: must-revalidate');
        header('Pragma: public');
        header('Content-Length: '.filesize($filename));
        readfile($filename);
        exit;
    }

    // 初始化pv
    public static function initViewNum(): int
    {
        $setting = Setting::get('View');

        return mt_rand($setting['initial_min'], $setting['initial_max']);
    }

    // 增加pv
    public static function incrementalViewNum(): int
    {
        $setting = Setting::get('View');

        return mt_rand($setting['Increasing_min'], $setting['Increasing_max']);
    }

    // 增加订阅号订阅数
    public static function incrementalNum(): int
    {
        $setting = Setting::get('View');

        return mt_rand($setting['Increasing_dingyuehao_min'], $setting['Increasing_dingyuehao_max']);
    }

    //简单下载文件       $file_url文件地址，可以是外站地址
    public static function simpleDownload($file_url, $mimetype = '')
    {
        $filename = basename($file_url);
        header('Content-type: '.$mimetype);
        header('Content-Disposition: attachment; filename='.$filename);
        readfile($file_url);
        exit;
    }

    //一般下载文件
    public static function midDownload($file_url, $filename, $mimetype = '')
    {
        header('Content-Description: File Transfer');
        if ($mimetype) {
            header('Content-Type: '.$mimetype);
        } else {
            header('Content-Type: application/octet-stream');
        }
        header('Content-Disposition: attachment; filename='.$filename);
        header('Content-Transfer-Encoding: binary');
        header('Expires: 0');
        header('Cache-Control: must-revalidate');
        header('Pragma: public');
        flush();
        readfile($file_url);
        exit;
    }

    //高级下载文件

    /**
     * 文件直接下载.
     *
     * @uses
     *
     *      sys_download_file('web服务器中的文件地址', 'test.jpg');
     *      sys_download_file('远程文件地址', 'test.jpg', true);
     *
     * @param string $path     文件地址：针对当前服务器环境的相对或绝对地址
     * @param string $name     下载后的文件名（包含扩展名）
     * @param bool   $isRemote 是否是远程文件（通过 url 无法获取文件扩展名的必传参数 name）
     * @param string $proxy    代理，适用于需要使用代理才能访问外网资源的情况
     *
     * @return 下载结果 true|false
     */
    public static function sys_download_file($path, $name = null, $isRemote = false, $proxy = '')
    {
        $fileRelativePath = $path;
        $savedFileName = $name;
        if (!$savedFileName) {
            $file = pathinfo($path);
            if (!empty($file['extension'])) {
                $savedFileName = $file['basename'];
            } else {
//                echo 'Extension get failed, parameter \'name\' is required!';
//                return false;
                \AjaxOutput::error('Extension get failed, parameter \'name\' is required!');
            }
        }

        // 如果是远程文件，先下载到本地
        if ($isRemote) {
            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, $path);
            if ($proxy != '') {
                curl_setopt($ch, CURLOPT_PROXY, $proxy);
            }
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
            curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 50);
            $fileContent = curl_exec($ch);
            curl_close($ch);

            // 写入临时文件
//            $fileRelativePath = tempnam(sys_get_temp_dir(), 'DL');
            $fileRelativePath = APP_PATH.'public/'.$GLOBALS['config']['application']['uploadDir'].'file/111.mp4';
            $fp = @fopen($fileRelativePath, 'w+');
            fwrite($fp, $fileContent);
        }

        // 执行下载
        if (is_file($fileRelativePath)) {
            header('Content-Description: File Transfer');
            header('Content-type: application/octet-stream');
            header('Content-Length:'.filesize($fileRelativePath));
            if (preg_match('/MSIE/', $_SERVER['HTTP_USER_AGENT'])) { // for IE
                header('Content-Disposition: attachment; filename="'.rawurlencode($savedFileName).'"');
            } else {
                header('Content-Disposition: attachment; filename="'.$savedFileName.'"');
            }
            readfile($fileRelativePath);
            if ($isRemote) {
                unlink($fileRelativePath); // 删除下载远程文件时对应的临时文件
            }
            exit;
        } else {
//            echo 'Invalid file: ' . $fileRelativePath;
//            return false;
            \AjaxOutput::error('Invalid file: '.$fileRelativePath);
        }
    }

    /**
     * 字符编码（对称）.
     *
     * @param string $data 待解码内容
     * @param string $key  密钥
     *
     * @return string
     */
    public static function str_encode($data, $key)
    {
        $aes = new Aes();
        $aes->requirePkcs5();
        $aes->setKey($key);

        return $aes->encrypt($data);
    }

    /**
     * 字符解码（对称）.
     *
     * @param string $data 待编码内容
     * @param string $key  密钥
     *
     * @return string
     */
    public static function str_decode($data, $key)
    {
        $aes = new Aes();
        $aes->requirePkcs5();
        $aes->setKey($key);

        return $aes->decrypt($data);
    }

    /***
     * 参数绑定查询sql
     * @param $sql
     * @param $bindArr    ['hid'=>'123']或者[':hid'=>'123']
     * @return mixed
     */
    public static function dbFetchAll($sql,$bindArr=[]){
        $db = \Phalcon\Di::getDefault()->getDb();//$db = \Phalcon\Di::getDefault()->get('db');
        $data = $db->fetchAll($sql,\Phalcon\Db::FETCH_ASSOC,$bindArr);
        return $data;
    }

    /***
     * 参数绑定查询sql   命名占位符绑定
     * @param $sql
     * @param $bindArr  ['hid'=>'123']
     * @param array $bindTyes   ['hid'=>\PDO::PARAM_INT]
     * @return mixed
     */
    public static function dbQueryFetchAll($sql,$bindArr,$bindTyes=[]){
        $db = \Phalcon\Di::getDefault()->getDb();
        $handle = $db->query(
            $sql, $bindArr,$bindTyes
        );
        $handle->setFetchMode(\Phalcon\Db::FETCH_ASSOC);
        $data = $handle->fetchAll();
        return $data;
    }

    /***
     * 参数绑定查询sql     类型占位符
     * @param $modelsManager  $this->modelsManager
     * @param $sql    "SELECT * FROM \LiveShowAnchorGoods WHERE userid = :hid: AND publish = 1"
     * "SELECT * FROM Store\Robots LIMIT {number:int}"
     * @param $bindArr  ['hid'=>'123']
     * @return mixed
     */
    public static function executeQuery($modelsManager,$sql,$bindArr) {
        return $modelsManager->executeQuery($sql, $bindArr)->toArray();
    }

    //判断该字符串是否为 Json格式
    public static function isJsonBool($data = '', $assoc = false)
    {
        $data = json_decode($data, $assoc);
        if (($data && is_object($data)) || (is_array($data) && !empty($data))) {
            return $data;
        }
        return false;
    }

    // 根据url地址生成html页面
    public static function url2html($url) {
        $content = file_get_contents($url);
        $filepath = WWW_PATH.'1/content/'.md5($url).'.html';
        $fileurl = WWW_URL.'content/'.md5($url).'.html';
        file_put_contents($filepath, $content);
        return $fileurl;
    }

    /**
     * 生成订单号
     */
    static function orderNo()
    {
        return date('Ymd') . substr(implode(NULL, array_map('ord', str_split(substr(uniqid(), 7, 13), 1))), 0, 8);
    }

    //文件名
    static function getFileName(){
        return time() .substr(implode(NULL, array_map('ord', str_split(substr(uniqid(), 7, 13), 1))), 4, 8);
    }

    //获取小数点多少位的数字
    static function getShort($string,$bit=0){
        if($bit){
            //按照使用频率排序
            $data = round($string,$bit);//四舍五入，某些时候位数很多
//            $data = number_format($string,$bit);//千位分组来格式化数字
//            $data = sprintf("%.".$bit."f",round($string,$bit));//把百分号（%）符号替换成一个作为参数进行传递的变量
//            $data = floor($string*pow(10,$bit))/pow(10,$bit);//舍去取整
        }else{
            $data = intval($string);
        }
        return $data;
    }

    /**
     * 导出excel.
     *
     * @param $data  数据（二维数组）
     * @param string $name execl表名
     * @param $title  标题
     */
    public static function pushExcel($data, $name = 'Excel', $title)
    {
        require_once APP_PATH.$GLOBALS['config']['application']['libraryDir'].'/Excel/Classes/PHPExcel.php';
        $objPHPExcel = new \PHPExcel();
        /*以下是一些设置 ，什么作者  标题啊之类的*/
        $objPHPExcel->getProperties()->setCreator('转弯的阳光')//创建人
        ->setLastModifiedBy('转弯的阳光')//最近修改者
        ->setTitle('数据EXCEL导出')//标题
        ->setSubject('数据EXCEL导出')//题目
        ->setDescription('备份数据')//描述
        ->setKeywords('excel')//关键字
        ->setCategory('result file'); //分类
        /*以下就是对处理Excel里的数据*/
        //设置标题
        $lan = array('A', 'B', 'C', 'D', 'E', 'F', 'G', 'H', 'I', 'J', 'K', 'L', 'M', 'N', 'O', 'P', 'Q', 'R', 'S', 'T', 'U', 'V', 'W', 'X', 'Y', 'Z');
        foreach ($title as $k => $v) {
            $objPHPExcel->getActiveSheet()->getColumnDimension($lan[$k])->setAutoSize(true); //设置excel表单根据内容大小变化
            $objPHPExcel->getActiveSheet()->setCellValue($lan[$k].'1', $title[$k]);
        }
        //设置值
        $i = 2;
        foreach ($data as $key => $item) {
            foreach ($item as $k => $v) {
                $objPHPExcel->getActiveSheet()->setCellValue($lan[$k].$i, self::filterEmoji($v));
            }
            ++$i;
        }
        $objPHPExcel->getActiveSheet()->setTitle($name);
        $objPHPExcel->setActiveSheetIndex(0);
        //生成xlsx文件
        header('Content-Type: application/vnd.ms-excel');     //'xls'
        header('Content-Disposition: attachment;filename="'.$name.'.xls"');
        header('Cache-Control: max-age=0');
        $objWriter = \PHPExcel_IOFactory::createWriter($objPHPExcel, 'Excel5');
        $objWriter->save('php://output');
        exit;
    }

    /**
     * 过滤表情    将表情符号转换为？   并且将纯数字改为字符串
     * @param $str
     * @return mixed|string
     */
    public static function filterEmoji($str)
    {
        $str = preg_replace_callback(
            '/./u',
            function (array $match) {
                return strlen($match[0]) >= 4 ? '?' : $match[0];
            },
            $str);
        if (is_numeric($str)) {
            $str = $str.' ';
        }

        return $str;
    }


}
