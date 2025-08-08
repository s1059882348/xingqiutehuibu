<?php
/**
 * volt引擎扩展
 */
class VoltExtend {

    /**
     * 格式化日期
     * @param  [type] $str_time [日期的字符串形式，为空时取当前日期]
     * @param  [type] $format   [格式，例如 Y-m-d H:i]
     * @param  bool   $defaultNow 如果str_time为空，是否返回当前时间
     * @return [type]           [description]
     */
    static function dateFormat($str_time, $format, $defaultNow = false)
    {
        if($str_time)
        {
            return date($format, strtotime($str_time));
        }
        elseif($defaultNow)
        {
            return date($format);
        }
        else
        {
            return NULL;
        }
    }
}
?>