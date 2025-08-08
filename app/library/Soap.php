<?php
/**
 * Created by PhpStorm.
 * User: Zeno
 * Date: 2017/8/21
 * Time: 17:15.
 */
class Soap
{
    private static $loginUrl = '';

    private static $apiUrl = '';

    public static $config = null;

    public function __construct($configMode)
    {
        $config = Phalcon\Di::getDefault()->get('config');
        self::$config = $config->$configMode;
        if (self::$config->testMode) {
            self::$loginUrl = self::$config->testLoginUrl;
            self::$apiUrl = self::$config->testApiUrl;
        } else {
            self::$loginUrl = self::$config->loginUrl;
            self::$apiUrl = self::$config->apiUrl;
        }
    }

    public function get($api, $data, $isLogin = false)
    {
        $commonParams = [
            'jgdm' => self::$config->jgdm,
        ];
        if ($isLogin) {
            $url = self::$loginUrl;
        } else {
            $url = self::$apiUrl;
            $commonParams['rcode'] = \Phalcon\Di::getDefault()->get('session')->get('appointment_soap_login_state')['randomAuthCode'];
        }
        $params = array_merge($commonParams, $data);
        $client = new SoapClient($url);
        $out = $client->$api($params);
        $out = $out->return;
        $out = json_decode(json_encode(simplexml_load_string($out)), true);

        return $out;
    }
}
