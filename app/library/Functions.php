<?php
/**
 * PHP函数兼容
 * @author Zeno Li<zeno-li@qq.com>
 * @date   2016/12/23
 */

class Functions {


    /**
     * array_column
     *
     * @param array        $array
     * @param string       $key
     * @param string|empty $index
     * @return array
     */
    public static function array_column($array, $key, $index = ''){
        if (function_exists('array_column')){
            return self::array_column($array, $key, $index);
        }
        $result = [];
        if(!is_array($array)){
            return $result;
        }
        if(empty($array)){
            return $result;
        }
        foreach ($array as $item) {
            if(!is_array($item)){
                continue;
            }
            if(!array_key_exists($key, $item)){
                continue;
            }
            $elem = $item[$key];
            if($index && array_key_exists($index, $item)){
                $result[$item[$index]] = $elem;
                continue;
            }
            if($index && !array_key_exists($index, $item)){
                $result[] = $elem;
                continue;
            }

            $result[] = $elem;
        }

        return $result;
    }
}
