<?php
/**
 * 加密、验证码相关类
 * @author zhangchao5
 */
class Crypt {

    /**
     * 生成N位随机数字
     * @return [type] [description]
     */
    public static function getCode($length = 4)
    {
        return mt_rand(pow(10, $length-1), pow(10, $length)-1);
    }

    /**
     * 生成N位随机字符
     * @param  [type] $num [description]
     * @return [type]      [description]
     */
    public static function getHash($num){ 
        $Caracteres = 'ABCDEFGHIJKLMOPQRSTUVXWYZ0123456789'; 
        $QuantidadeCaracteres = strlen($Caracteres); 
        $QuantidadeCaracteres--; 

        $Hash = NULL; 
        for($x=1;$x<=$num;$x++){ 
            $Posicao = mt_rand(0,$QuantidadeCaracteres); 
            $Hash .= substr($Caracteres,$Posicao,1); 
        } 

        return $Hash; 
    }
}
?>