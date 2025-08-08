<?php
/**
 * 查询字段和数据库返回字段相关类
 * @author zhangchao <charliezhang@qiyi.com>
 */
class Field {
    
    /**
     * 获取字段的字典数组
     * @param  [type]  $fieldName   [description]
     * @param  boolean $returnValue [是否直接返回value]
     * @return [type]               [description]
     */
    public static function getDic($fieldName, $returnValue = true)
    {
        $config = require APP_PATH . 'config/fieldDictionary.php';
        if($v = $config[$fieldName])
        {
            $res = is_array($v) ? $v : $v();
            return $returnValue ? $res['value'] : $res;
        }
        else
        {
            return false;
        }
    }
}
?>