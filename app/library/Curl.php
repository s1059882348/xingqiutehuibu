<?php
/**
 * curl类
 * 搬运自city项目
 */
class Curl   
{   
    public $http_code = NULL; //最后一次请求返回的状态码
    public $info = NULL;      //最后一次请求返回的完整信息
    public $error = NULL;     //最后一次请求的错误信息
    public $connectTimeout = 0; //连接超时秒数
    public $responseTimeout = 3; //接收数据超时秒数

    function check_url($url)
    {
        $url = strtolower($url);
        if (strpos($url, "http://") !== 0 && strpos($url, "https://") !== 0)
        {
            return false;
        }

        return true;
    }    
  
    /**
     * 执行。始终返回curl_exec的返回值
     * @param  [type]  $method      [description]
     * @param  [type]  $url         [description]
     * @param  string  $fields      [description]
     * @param  string  $userAgent   [description]
     * @param  string  $httpHeaders [description]
     * @param  string  $username    [description]
     * @param  string  $password    [description]
     * @return [type]               [description]
     */
    function execute($method, $url, $fields = '', $userAgent = '', $httpHeaders = '', $username = '', $password = '')   
    {   
        if (!$this->check_url($url))
        {
            return false;
        }
        
        $ch = self::create();   
        if (false === $ch)   
        {   
            return false;   
        }   
  
        if (is_string($url) && strlen($url))   
        {   
            $ret = curl_setopt($ch, CURLOPT_URL, $url);   
        }   
        else  
        {   
             return false;   
        }   
        //是否显示头部信息   
        curl_setopt($ch, CURLOPT_HEADER, false);   
        //   
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);   
  
        if ($username != '')   
        {   
            curl_setopt($ch, CURLOPT_USERPWD, $username . ':' . $password);   
        }   
  
        $method = strtolower($method);   
        if ('post' == $method)   
        {   
            curl_setopt($ch, CURLOPT_POST, true);   
            if (is_array($fields))   
            {   
                $sets = array();   
                foreach ($fields AS $key => $val)   
                {   
                    $sets[] = $key . '=' . urlencode($val);   
                }   
                $fields = implode('&',$sets);   
            }   
            curl_setopt($ch, CURLOPT_POSTFIELDS, $fields);   
        }   
        else if ('put' == $method)   
        {   
            curl_setopt($ch, CURLOPT_PUT, true);   
        }   
  
        //curl_setopt($ch, CURLOPT_PROGRESS, true);   
        //curl_setopt($ch, CURLOPT_VERBOSE, true);   
        //curl_setopt($ch, CURLOPT_MUTE, false);   
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, $this->connectTimeout);
        curl_setopt($ch, CURLOPT_TIMEOUT, $this->responseTimeout);  
  
        if (strlen($userAgent))   
        {   
            curl_setopt($ch, CURLOPT_USERAGENT, $userAgent);   
        }   
  
        if (is_array($httpHeaders))   
        {   
            curl_setopt($ch, CURLOPT_HTTPHEADER, $httpHeaders);   
        }

        if (strtolower(parse_url($url, PHP_URL_SCHEME)) == 'https')
        {   
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false); //不验证证书下同
            curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false); //
        }
        $ret = curl_exec($ch);

        $this->info = curl_getinfo($ch);
        $this->http_code = $this->info['http_code'];
        if (curl_errno($ch))
        {
            $this->error = array(curl_errno($ch), curl_error($ch));
        }

        curl_close($ch);
        return $ret;
    }   
  
    function post($url, $fields, $userAgent = '', $httpHeaders = '', $username = '', $password = '')   
    {   
        if (!$this->check_url($url))
        {
            return false;
        }
        
        $ret = self::execute('POST', $url, $fields, $userAgent, $httpHeaders, $username, $password);   
        if (false === $ret)   
        {   
            return false;   
        }   
  
        if (is_array($ret))   
        {   
            return false;   
        }   
        return $ret;   
    }   
  
    function get($url, $userAgent = '', $httpHeaders = '', $username = '', $password = '')   
    {   
        if (!$this->check_url($url))
        {
            return false;
        }
        
        $ret = self::execute('GET', $url, '', $userAgent, $httpHeaders, $username, $password);   
        if (false === $ret)   
        {   
            return false;   
        }   
        if (is_array($ret))   
        {   
            return false;   
        }   
        return $ret;   
    }   
  
    function create()   
    {   
        $ch = null;   
        if (!function_exists('curl_init'))   
        {   
            echo "CURL not installed ... \n";
            return false;   
        }   
        $ch = curl_init();   
        if (!is_resource($ch))   
        {   
            echo "CURL can't create ... \n";
            return false;   
        }   
        return $ch;   
    }   
  
}  
?>