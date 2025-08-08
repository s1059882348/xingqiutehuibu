<?php
/**
 * 错误信息输出，用于ajax接口
 */
class AjaxOutput  {
    
    /**
     * 错误信息输出
     * @param  [type]  $message [description]
     * @param  integer $code    [description]
     * @param  array   $data    [description]
     * @return [type]           [description]
     */
    public static function error($message, $code = 1, $data = array())
    {
        $data['error_code'] = $code;
        $data['error_msg'] = $message;
        header('Content-type: application/json');
        echo json_encode($data);
        \Phalcon\DI::getDefault()->get('response')->send();
        exit;
    }

    /**
     * 正确信息输出
     * @param  array   $data        [description]
     * @param  boolean $contentType [是否带content-type]
     * @return [type]               [description]
     */
    public static function success($data = array(), $contentType = true)
    {
        $data['error_code'] = 0;
        $data['error_msg'] = $data['error_msg'] ? $data['error_msg'] : '';
        if($contentType)
        {
           header('Content-type: application/json;charset=utf-8');
        }
        echo json_encode($data);
        \Phalcon\DI::getDefault()->get('response')->send();
        exit;
    }
}