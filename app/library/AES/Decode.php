<?php
/**
 * @author Zeno Li<zeno-li@qq.com>
 * @date   2017/3/10
 */
//namespace AES;
require APP_PATH . $GLOBALS['config']['application']['libraryDir'] . 'AES/wxBizDataCrypt.php';
class Decrypte {

    public static function decrypt($appid, $params) {
        $sessionKey = $params['session_key'];

        $encryptedData = $params['encryptedData'];

        $iv = $params['iv'];

        $pc = new WXBizDataCrypt($appid, $sessionKey);
        $errCode = $pc->decryptData($encryptedData, $iv, $data);
        if($errCode === 0){
            return $data;
        }else{
            throw new \Exception('数据有误', $errCode);
        }
    }
}