<?php
/**
 * 验证码相关类
 * @author zhangchao5
 */
class Verif {

    public $saveToSession; //是否保存到session
    public $expired;       //有效时长，以秒为单位，0表示无限制
    public $sessionPrefix; //session前缀
    
    private $sessionCode; //最后一次生成的验证码
    private $sessionTime;//最后一次验证码生成时间

    function __construct($saveToSession = true, $expired = 600, $sessionPrefix = 'verification_session_')
    {
        $this->saveToSession = $saveToSession;
        $this->expired = $expired;
        $this->sessionPrefix = $sessionPrefix;
        $this->sessionCode = $this->sessionPrefix.'code';
        $this->sessionTime = $this->sessionPrefix.'create_time';
    }

    /** q
     * 生成N位随机数字
     * @return [type] [description]
     */
    function getNumCode($length = 4)
    {
        $code = mt_rand(pow(10, $length-1), pow(10, $length)-1);
        if($this->saveToSession)
        {
            session_start();
            $_SESSION[$this->sessionCode] = $code;
            $_SESSION[$this->sessionTime] = time();
        }

        return $code;
    }

    /**
     * 生成N位随机字符
     * @param  [type] $num [description]
     * @return [type]      [description]
     */
    function getCharCode($num){
        $Caracteres = '1a2s3d4f5g6hj8k9qwertyupzxcvbnmABCDEFGHIJKLMOPQRSTUVXWYZ';
        $QuantidadeCaracteres = strlen($Caracteres); 
        $QuantidadeCaracteres--; 

        $code = NULL; 
        for($x=1;$x<=$num;$x++){ 
            $Posicao = mt_rand(0,$QuantidadeCaracteres); 
            $code .= substr($Caracteres,$Posicao,1); 
        }

        if($this->saveToSession)
        {
            session_start();
            $_SESSION[$this->sessionCode] = $code;
            $_SESSION[$this->sessionTime] = time();
        }

        return $code; 
    }

    /**
     * 检查验证码，不区分大小写
     * @param  [type]  $code    [description]
     * @param  boolean $destroy 验证码的销毁方式，越大表示越严格。0：不销毁，1：只有成功时销毁，2：每次检查都会销毁
     * @return int              0：验证码错误，1：成功，2：超时
     */
    function checkCode($code, $destroy = 1)
    {
        $code = strtolower(trim($code));
        session_start();
        $s_code = strtolower($_SESSION[$this->sessionCode]);
        $s_time = $_SESSION[$this->sessionTime];
        if($code == '' || $code != $s_code)
        {
            if($destroy == 2)
            {
                $this->destroy();
            }
            return 0;
        }
        elseif($this->expired != 0 && time() > $s_time + $this->expired)
        {
            if($destroy == 2)
            {
                $this->destroy();
            }
            return 2;
        }
        else
        {
            if($destroy == 1 || $destroy == 2)
            {
                $this->destroy();
            }
            return 1;
        }
    }

    /**
     * 销毁session
     * @return [type] [description]
     */
    private function destroy()
    {
        session_start();
        unset($_SESSION[$this->sessionCode]);
        unset($_SESSION[$this->sessionTime]);
    }


    /**
     * 居民身份证验证验证
     *
     * @author zengmm 2013/12/6
     */
    public static function verifyResidentIdCard($idcard, $y=0, $m=0, $d=0)
    {
        $arrFactor = array(7,9,10,5,8,4,2,1,6,3,7,9,10,5,8,4,2,1);
        $idcard = strval($idcard);
        $length = strlen($idcard);
        // 判断身份证的长度
        if (($length != 15) && ($length != 18)) {
            return false;
        }
        for ($i=0; $i<$length; $i++) {
            $varArray[$i] = intval($idcard[$i]);
            if (($varArray[$i] < 0 || $varArray[$i] > 9) && ($i != 17)) {
                return false;
            } elseif ($i < 17) {
                $varArray[$i] = $varArray[$i]*$arrFactor[$i];
            }
        }
        if ($length == 18) {
            // 计算身份证的总值
            $lngProduct = 0;
            for ($i=0; $i<17; $i++) {
                $lngProduct += $varArray[$i];
            }
            // 算出身份证最后一位的值
            $intCheckDigit = 12 - $lngProduct % 11;
            switch ($intCheckDigit) {
                case 10:
                    $intCheckDigit = 'X';
                    break;
                case 11:
                    $intCheckDigit = 0;
                    break;
                case 12:
                    $intCheckDigit = 1;
                    break;
            }
            // 判断身份证最后一位
            if (strtoupper($varArray[17] != $intCheckDigit)) {
                return false;
            }
        }
        return true;
    }



    /**
     * 手机验证
     *
     * @author zengmm 2013/8/26
     */
    public static function verifyMobile($mobile)
    {
        $pregMobile = array(
            "/^1(34[0-9]|(3[5-9]|4[7]|5[0127-9]|8[2378])\d)\d{7}$/", // 移动
            "/^1(3[0-2]|4[5]|5[256]|8[56])\d{8}$/", // 联通
            "/^1((33|53|77|8[019])[0-9])\d{7}$/", // 电信
        );
        foreach ($pregMobile as $v) {
            if (preg_match($v, $mobile)) {
                return true;
            }
        }
        return false;
    }
}
?>