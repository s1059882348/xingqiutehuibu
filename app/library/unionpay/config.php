<?php


class  Uniconfig
{
//;;;;;;;;;;;;;;SDK配置文件（证书方式签名）;;;;;;;;;;;;;;;;
//; 说明：
//; 1. 使用时请删除后缀的“.证书”，并将此文件复制到根文件夹下替换原来的acp_sdk.ini。
//; 2. 具体配置项请根据注释修改。
//; 3. sdk默认读取的配置文件路径为sdk文件夹的acp_sdk.ini文件，如果需修改路径，请自行到sdk/SDKConfig.php中修改。
//;
//;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;
//
//[acpsdk]
//;;;;;;;;;;;;;;;;;;;;;;;;;;入网测试环境交易发送地址（线上测试需要使用生产环境交易请求地址）;;;;;;;;;;;;;;;;;;;;;;;;;;;;;
//
    private static function  pz()
    {
//;;交易请求地址
        $configpay["frontTransUrl"] = "https://gateway.95516.com/gateway/api/frontTransReq.do";
        $configpay["backTransUrl"] = "https://gateway.95516.com/gateway/api/backTransReq.do";
        $configpay["singleQueryUrl"] = "https://gateway.95516.com/gateway/api/queryTrans.do";
        $configpay["batchTransUrl"] = "https://gateway.95516.com/gateway/api/batchTrans.do";
        $configpay["fileTransUrl"] = "https://filedownload.95516.com/";
        $configpay["appTransUrl"] = "https://gateway.95516.com/gateway/api/appTransReq.do";
        $configpay["cardTransUrl"] = "https://gateway.95516.com/gateway/api/cardTransReq.do";

// ; 报文版本号，固定5.1.0，请勿改动
        $configpay['version'] = '5.1.0';

//; 签名方式，证书方式固定01，请勿改动
        $configpay['signMethod'] = '01';

//; 是否验证验签证书的CN，测试环境请设置false，生产环境请设置true。非false的值默认都当true处理。
        $configpay['ifValidateCNName'] = TRUE;

//; 是否验证https证书，测试环境请设置false，生产环境建议优先尝试true，不行再false。非true的值默认都当false处理。
        $configpay['ifValidateRemoteCert'] = TRUE;

//;前台通知地址，填写后台接收银联前台通知的地址
        $configpay['backUrl'] = URL_PREFIX . 'web/violate2/index';

//;后台通知地址，填写后台接收银联后台通知的地址，必须外网能访问
        $configpay['frontUrl'] = URL_PREFIX . 'web/violate2/pyback';

//;;;;;;;;;;;;;;;;;;;;;;;;;入网测试环境签名证书配置 ;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;
//; 多证书的情况证书路径为代码指定，可不对此块做配置。
//; 签名证书路径，必须使用绝对路径，如果不想使用绝对路径，可以自行实现相对路径获取证书的方法；测试证书所有商户共用开发包中的测试签名证书，生产环境请从cfca下载得到。
//; 测试环境证书位于assets/测试环境证书/文件夹下，请复制到d:/certs文件夹。生产环境证书由业务部门邮件发送。
//; windows样例：
        $configpay['signCert.path'] = APP_PATH . 'config/key/jiangmengwangyin.pfx';
//; linux样例（注意：在linux下读取证书需要保证证书有被应用读的权限）（后续其他路径配置也同此条说明）
//;acpsdk.signCert.path=/SERVICE01/usr/ac_frnas/conf/ACPtest/acp700000000000001.pfx

//; 签名证书密码，测试环境固定000000，生产环境请修改为从cfca下载的正式证书的密码，正式环境证书密码位数需小于等于6位，否则上传到商户服务网站会失败
        $configpay['signCert.pwd'] = '123456';
//商户号
        $configpay['merId'] = '105440792221001';

//;;;;;;;;;;;;;;;;;;;;;;;;;;加密证书配置;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;
//; 敏感信息加密证书路径(商户号开通了商户对敏感信息加密的权限，需要对 卡号accNo，pin和phoneNo，cvn2，expired加密（如果这些上送的话），对敏感信息加密使用)
        $configpay['encryptCert.path'] = APP_PATH . 'config/key/verify_sign_acp.cer';

//;;;;;;;;;;;;;;;;;;;;;;;;;;验签证书配置;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;
//; 验签中级证书（证书位于assets/测试环境证书/文件夹下，请复制到d:/certs文件夹）
        $configpay["middleCert.path"] = APP_PATH . 'config/key/acp_prod_middle.cer';
//; 验签根证书（证书位于assets/测试环境证书/文件夹下，请复制到d:/certs文件夹）
        $configpay['rootCert.path'] = APP_PATH . 'config/key/acp_prod_root.cer';

//;;;;;;;;;;;;;;;;;;;;;;;;;;日志配置;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;;
//; 日志打印路径，linux注意要有写权限
        $configpay['log.file.path'] = APP_PATH . 'cache/logs/';
//; 日志级别，debug级别会打印密钥，生产请用info或以上级别
        $configpay['log.level'] = 'INFO';

        return $configpay;
    }

   //
    static function  getpayparmt($name)
    {
        $data = self::pz();
        return $data[$name];
    }

}