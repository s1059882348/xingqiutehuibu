<?php
/**
 * CmsTop API 通讯类示例
 */
class CmsTopClientApi
{
    /**
     * URI前缀
     *
     * @var string     $baseUri
     */
    private $baseUri = 'http://api.dz169.net/mobile/index.php?version=5.0.0&type=mobile';

    /**
     * 错误信息
     *
     * @var string     $error
     */
    private $error;

    const PICTURE_LIST     = 'app=mobile&controller=picture&action=index';
    const PICTURE_CONTENT  = 'app=mobile&controller=picture&action=content';
    const CHANNEL_LIST     = 'app=mobile&controller=content&action=category';
    const STARTUP          = 'app=mobile&controller=index&action=splash';
    const CONTENT_LIST     = 'app=mobile&controller=content&action=index';
    const ARTICLE_LIST     = 'app=mobile&controller=article&action=index';    
    const ARTICLE_CONTENT  = 'app=mobile&controller=article&action=content';
    const VIDEO_LIST       = 'app=mobile&controller=video&action=index';
    const VIDEO_CONTENT    = 'app=mobile&controller=video&action=content';
    const ACTIVITY_LIST    = 'app=mobile&controller=activity&action=index';
    const ACTIVITY_CONTENT = 'app=mobile&controller=activity&action=content';
    const VOTE_LIST        = 'app=mobile&controller=vote&action=index';
    const SURVEY_LIST      = 'app=mobile&controller=survey&action=index';
    const SURVEY_CONTENT   = 'app=mobile&controller=survey&action=content';

    function __construct()
    {

    }

    function __destruct()
    {

    }

    private static function _getUrl(){
        return [
            'picture_list'     => self::PICTURE_LIST,
            'picture_content'  => self::PICTURE_CONTENT,
            'channel_list'     => self::CHANNEL_LIST,
            'startup'          => self::STARTUP,
            'news_list'        => self::CONTENT_LIST,
            'article_list'     => self::ARTICLE_LIST,
            'article_content'  => self::ARTICLE_CONTENT,
            'video_list'       => self::VIDEO_LIST,
            'video_content'    => self::VIDEO_CONTENT,
            'activity_list'    => self::ACTIVITY_LIST,
            'activity_content' => self::ACTIVITY_CONTENT,
            'vote_list'        => self::VOTE_LIST,
            'survey_list'      => self::SURVEY_LIST,
            'survey_content'   => self::SURVEY_CONTENT
        ];
    }
    
    private static function getUrlByKey($key){
        $url = self::_getUrl();
        if(isset($url[$key])){
            return $url[$key];
        }
        throw new Exception('request address error!');
    }

    function requestHTTP($url, $post = array(), $timeout = 40)
    {
        $userAgent = isset($_SERVER['HTTP_USER_AGENT']) ? $_SERVER['HTTP_USER_AGENT'] : 'Mozilla/5.0 (Windows NT 6.1; WOW64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/49.0.2623.110 Safari/537.36';
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_HEADER, 0);
        curl_setopt($ch, CURLOPT_USERAGENT, $userAgent);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, $timeout ? $timeout : 40);
        curl_setopt($ch, CURLOPT_TIMEOUT, $timeout ? $timeout : 40);
        if (!empty($post))
        {
            curl_setopt($ch, CURLOPT_POST, 1);
            curl_setopt($ch, CURLOPT_POSTFIELDS, is_array($post) ? http_build_query($post) : $post);
        }
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 0);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, 0);

        $ret = curl_exec($ch);
        $httpcode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        return array('httpcode'=>$httpcode, 'content'=>$ret);
    }

    function test()
    {
        $this->baseUri = $this->gateway .'?app=mobile&controller=content&action=category&version=5.0.0&type=mobile';
        return $this->requestHTTP($this->baseUri);
    }

    function exec($url,$params = ''){
        $url = self::getUrlByKey($url);
        if(!$url){
            return false;
        }
        
        $url = $this->baseUri . '&' .$url;
        if(is_array($params)) {
            $result = $this->requestHTTP($url, $params);
        }else{
            $url .= $params;
            $result = $this->requestHTTP($url);
        }
        if($result['httpcode'] !== 200){
            $this->error = 'Request http failed!';
            return false;
        }

        $result = json_decode($result['content'], true);
        if(isset($result['state']) && $result['state'] == false) {
            $this->error = isset($result['error']) ? $result['error'] : 'unknow error!';
            return false;
        }
        
        return $result;
    }

    function get_error()
    {
        return $this->error;
    }
}
