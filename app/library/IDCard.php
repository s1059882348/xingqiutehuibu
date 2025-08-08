<?php
/**
 * 身份证号验证
 *
 * Created by PhpStorm.
 * User: Zeno
 * Date: 2017/7/6
 * Time: 17:38
 */

class IDCard {

    /**
     * 身份证号验证
     *
     * @param string  $cardNo  身份证号
     *
     * @throws \Exception
     *
     * @return boolean
     */
    public static function validate($cardNo){
        $route = [
            15 => 'validate15',
            18 => 'validate18'
        ];

        if(!array_key_exists(strlen($cardNo), $route)){
            throw new \Exception('身份证号长度不是15或18位', 1);
        }

        return call_user_func([__CLASS__, $route[strlen($cardNo)]], $cardNo);
    }

    /**
     * 验证18位身份证号
     *
     * @param  $cardNo
     * @return bool
     */
    private static function validate18($cardNo){
        $powers     = array("7","9","10","5","8","4","2","1","6","3","7","9","10","5","8","4","2");
        $parityBit  = array("1","0","X","9","8","7","6","5","4","3","2");
        $_num       = substr($cardNo, 0,17);
        $_parityBit = substr($cardNo, 17);
        $_power     = 0;
        $arr        = str_split($_num);
        $isValid    = true;
        foreach ($arr as $key => $item) {
            if(!is_numeric($item)){
                $isValid = false;
                break;
            }

            $_power += $item * $powers[$key];
        }

        if(!$isValid){
            return $isValid;
        }

        $mode = $_power % 11;

        return $parityBit[$mode] == $_parityBit;
    }

    /**
     * 验证15位身份证号
     *
     * @param $cardNo
     * @return bool
     */
    private static function validate15($cardNo){
        $isValid = true;
        foreach (str_split($cardNo) as $item) {
            if(!is_numeric($item)){
                $isValid = false;
                break;
            }
        }
        if(!$isValid){
            return $isValid;
        }
        $year = substr($cardNo, 6, 2);
        $mon  = substr($cardNo, 8, 2);
        $day  = substr($cardNo, 10, 2);
        if($year < '01' || $year > '99'){
            return false;
        }
        if($mon < '01' || $mon > '12'){
            return false;
        }
        if($day < '01' || $day > 31){
            return false;
        }

        return true;

        return true;
    }
}