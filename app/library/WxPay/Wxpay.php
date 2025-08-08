<?php
/**
 * @desc 微信APP支付类
 * @author shangheguang@yeah.net
 * @date 2015-08-24
 */

class Wxpay {

    //参数配置
    public $config;

    //服务器异步通知页面路径(必填)
    public $notify_url = '';

    //商户订单号(必填，商户网站订单系统中唯一订单号)
    public $out_refund_no = '';
    public $out_trade_no = '';

    //商品描述(必填，不填则为商品名称)
    public $body = '';

    //付款金额(必填)
    public $total_fee = 0;
    public $refund_fee = 0;
    //自定义超时(选填，支持dhmc)
    public $time_expire = '';
    public $trade_type;

    private $WxPayHelper;

    function __construct($config)
    {
        require_once 'WxPayHelper.php';

        $this->config  	   = $config;
        $this->WxPayHelper = new WxPayHelper();
    }

    public function chkParam()
    {
        //用户网站订单号
        if (empty($this->out_trade_no)) {
            die('out_trade_no error');
        }
        //商品描述
        if (empty($this->body)) {
            die('body error');
        }
        if (empty($this->time_expire)){
            die('time_expire error');
        }
        //检测支付金额
        if (empty($this->total_fee) || !is_numeric($this->total_fee)) {
            die('total_fee error');
        }
        //异步通知URL
        if (empty($this->notify_url)) {
            die('notify_url error');
        }
        if (!preg_match("#^http:\/\/#i", $this->notify_url)) {
            $this->notify_url = "http://" . $_SERVER['HTTP_HOST'] . $this->notify_url;
        }
        return true;
    }

    /**
     * 生成支付(返回给APP)
     * @return boolean|mixed
     */
    public function doPay() {
        //检测构造参数
        $this->chkParam();
        return $this->createAppPara();
    }
    public function doRefund(){
        //检测构造参数
//		$this->chkParam();
        return $this->createRefundPara();
    }

    public function doQuery(){
        return $this->createQueryPara();
    }
    /**
     * 退款接口
     */
    private  function createRefundPara()
    {
        $url = "https://api.mch.weixin.qq.com/secapi/pay/refund";

        $data["appid"] 		  = $this->config['appid'];//微信开放平台审核通过的应用APPID
        $data["mch_id"] 	  = $this->config['mch_id'];//商户号
        $data["nonce_str"] 	  = $this->WxPayHelper->getRandChar(32);//随机字符串
        $data["op_user_id"] 	  = '1303914801';//
        $data["out_refund_no"] = $this->out_refund_no;//退款订单号
        $data["out_trade_no"] = $this->out_trade_no;//商户订单号
        $data["refund_fee"]        = $this->refund_fee;//退款金额
        $data["total_fee"]        = $this->total_fee;//总金额
        $data["sign"] 			  = $this->WxPayHelper->getSign($data, $this->config['api_key']);//签名

        $xml 		= $this->WxPayHelper->arrayToXml($data);
        $response 	= $this->WxPayHelper->postXmlCurl($xml, $url);

        //将微信返回的结果xml转成数组
        $responseArr = $this->WxPayHelper->xmlToArray($response);
//		var_dump($responseArr);exit;
        if(!is_array($responseArr) || count($responseArr)<=0){
            return false;
        }
        return 	$this->getOrder($responseArr['prepay_id']);
    }
    /**
     * APP统一下单
     */
    private  function createAppPara()
    {
        $url = "https://api.mch.weixin.qq.com/pay/unifiedorder";

        $data["appid"] 		  = $this->config['appid'];//微信开放平台审核通过的应用APPID
        $data["body"] 		  = $this->body;//商品或支付单简要描述
        $data["mch_id"] 	  = $this->config['mch_id'];//商户号
        $data["nonce_str"] 	  = $this->WxPayHelper->getRandChar(32);//随机字符串
        $data["notify_url"]   = $this->notify_url;//通知地址
        $data["out_trade_no"] = $this->out_trade_no;//商户订单号
        $data["spbill_create_ip"] = $this->WxPayHelper->get_client_ip();//终端IP
        $data["total_fee"]        = $this->total_fee;//总金额
        $data["time_expire"]	  = $this->time_expire;//交易结束时间
        $data["trade_type"]   	  = "APP";//交易类型
        $data["sign"] 			  = $this->WxPayHelper->getSign($data, $this->config['api_key']);//签名

        $xml 		= $this->WxPayHelper->arrayToXml($data);
        $response 	= $this->WxPayHelper->postXmlCurl($xml, $url);
//        Strings::log('response');
//        Strings::log($response);
        //将微信返回的结果xml转成数组
        $responseArr = $this->WxPayHelper->xmlToArray($response);
//        Strings::log($responseArr);
        if(!is_array($responseArr) || count($responseArr)<=0){
            return false;
        }
        return 	$this->getOrder($responseArr['prepay_id']);
    }

    /**
     * 查询接口
     */
    private  function createQueryPara()
    {
        $url = "https://api.mch.weixin.qq.com/pay/orderquery";

        $data["appid"] 		  = $this->config['appid'];//微信开放平台审核通过的应用APPID
        $data["mch_id"] 	  = $this->config['mch_id'];//商户号
        $data["nonce_str"] 	  = $this->WxPayHelper->getRandChar(32);//随机字符串
//        $data["out_refund_no"] = $this->out_refund_no;//退款订单号
        $data["out_trade_no"] = $this->out_trade_no;//商户订单号

        $data["sign"] 			  = $this->WxPayHelper->getSign($data, $this->config['api_key']);//签名

        $xml 		= $this->WxPayHelper->arrayToXml($data);
        $response 	= $this->WxPayHelper->postXmlCurl($xml, $url);

        //将微信返回的结果xml转成数组
        $responseArr = $this->WxPayHelper->xmlToArray($response);
//		var_dump($responseArr);exit;
        if(!is_array($responseArr) || count($responseArr)<=0){
            return false;
        }
        return $responseArr;
    }
    /**
     * 执行第二次签名，才能返回给客户端使用
     * @param int $prepayId:预支付交易会话标识
     * @return array
     */
    public function getOrder($prepayId)
    {
        $data["appid"] 		= $this->config['appid'];
        $data["noncestr"] 	= $this->WxPayHelper->getRandChar(32);
        $data["package"] 	= "Sign=WXPay";
        $data["partnerid"] 	= $this->config['mch_id'];
        $data["prepayid"] 	= $prepayId;
        $data["timestamp"] 	= time();
        $data["sign"] 		= $this->WxPayHelper->getSign($data, $this->config['api_key']);
        $data["packagestr"] = "Sign=WXPay";
        return $data;
    }

    /**
     * 异步通知信息验证
     * @return boolean|mixed
     */
    public function verifyNotify($url)
    {
        $xml = file_get_contents("php://input");
        file_put_contents($url, date('Y-m-d h:i:s', time()) . $xml . PHP_EOL, FILE_APPEND);
//		$xml = isset($GLOBALS['HTTP_RAW_POST_DATA']) ? $GLOBALS['HTTP_RAW_POST_DATA'] : '';
        if(!$xml){
            return false;
        }
        $wx_back = $this->WxPayHelper->xmlToArray($xml);
        file_put_contents($url, date('Y-m-d h:i:s', time()) . print_r($wx_back) . PHP_EOL, FILE_APPEND);
        if(empty($wx_back)){
            return false;
        }
        $checkSign = $this->WxPayHelper->getVerifySign($wx_back, $this->config['api_key']);
        if($checkSign==$wx_back['sign']){
            return $wx_back;
        }	return false;
    }

    function __destruct() {

    }

    /**
     * 获取微信预付订单号
     */
    public  function getPrePayId($params)
    {
        $url = "https://api.mch.weixin.qq.com/pay/unifiedorder";

        $data["appid"] 		  = $this->config['appid'];//微信开放平台审核通过的应用APPID
        $data["body"] 		  = $this->body;//商品或支付单简要描述
        $data["mch_id"] 	  = $this->config['mch_id'];//商户号
        $data["nonce_str"] 	  = $this->WxPayHelper->getRandChar(32);//随机字符串
        $data["notify_url"]   = $this->notify_url;//通知地址
        $data["out_trade_no"] = $this->out_trade_no;//商户订单号
        $data["spbill_create_ip"] = $this->WxPayHelper->get_client_ip();//终端IP
        $data["total_fee"]        = $this->total_fee;//总金额
        $data["time_expire"]	  = $this->time_expire;//交易结束时间
        $data["trade_type"]   	  = $this->trade_type;//交易类型
        $data["openid"]   	  =    $params['openid'];//trade_type=JSAPI，此参数必传
        $data["sign"] 			  = $this->WxPayHelper->getSign($data, $this->config['api_key']);//签名

        $xml 		= $this->WxPayHelper->arrayToXml($data);
        $response 	= $this->WxPayHelper->postXmlCurl($xml, $url);
        Strings::log('开通会员');
        Strings::log('order_sn:'.$data["out_trade_no"]);
        //将微信返回的结果xml转成数组
        $responseArr = $this->WxPayHelper->xmlToArray($response);
        Strings::log($responseArr);
        if(!is_array($responseArr) || count($responseArr)<=0){
            return false;
        }
        return 	$responseArr['prepay_id'];
    }

    /**
     * 获取小程序支付的参数并签名
     * @param int $prepayId:预支付交易会话标识
     * @return array
     */
    public function getPaySign($prepay_id)
    {
        $data["appId"] 		= $this->config['appid'];
        $data["timeStamp"] 	= time();
        $data["nonceStr"] 	= $this->WxPayHelper->getRandChar(32);
        $data["package"] 	= "prepay_id=".$prepay_id;
        $data["signType"] 	= 'MD5';

        $data["paySign"]  = $this->WxPayHelper->getSign($data, $this->config['api_key'],false);//签名
        return $data;
    }

    //企业付款
    public function enterprisePayment($params){
        $url = "https://api.mch.weixin.qq.com/mmpaymkttransfers/promotion/transfers";

        $data["mch_appid"] 		  = $this->config['appid'];//申请商户号的appid或商户号绑定的appid
        $data["mchid"] 	  = $this->config['mch_id'];//商户号
        $data["nonce_str"] 	  = $this->WxPayHelper->getRandChar(32);//随机字符串
        $data["partner_trade_no"] = $params['order_sn'];//商户订单号
        $data["openid"] = $params['openid'];//商户appid下，某用户的openid
        $data["check_name"] = 'NO_CHECK';//NO_CHECK：不校验真实姓名;FORCE_CHECK：强校验真实姓名
        $data["amount"]     = $params['amount'];//企业付款金额，单位为分
        $data["desc"]        = '提现';//企业付款备注，必填。注意：备注中的敏感词会被转成字符*
        $data["spbill_create_ip"] = $this->WxPayHelper->get_client_ip();//终端IP
        $data["sign"] 			  = $this->WxPayHelper->getSign($data, $this->config['api_key']);//签名

        $xml 		= $this->WxPayHelper->arrayToXml($data);
        $ssl_path = APP_PATH.'./config/cert/';
        $sslcert_path = $ssl_path . 'apiclient_cert.pem';
        $sslkey_path = $ssl_path . 'apiclient_key.pem';
        $response 	= $this->WxPayHelper->postXmlCurl($xml, $url,30,true,$sslcert_path, $sslkey_path);
        Strings::log('提现-企业付款');
        Strings::log('商户订单号:'.$params['order_sn']);
        Strings::log(date('Y-m-d H:i:s'));
        //将微信返回的结果xml转成数组
        $responseArr = $this->WxPayHelper->xmlToArray($response);
        Strings::log($responseArr);
        if(!is_array($responseArr) || count($responseArr)<=0){
            return false;
        }
        return 	$responseArr;
    }


}

