<?php
/**
 * 公共接口
 */
namespace Controllers\Appapi;

class CommonController extends ControllerBase
{

    protected $emap = array(
        UPLOAD_ERR_INI_SIZE   => '超出系统限制大小',
        UPLOAD_ERR_FORM_SIZE  => '超出应用限制大小',
        UPLOAD_ERR_PARTIAL    => '图片上传不完整',
        UPLOAD_ERR_NO_FILE    => '请选择文件',
        UPLOAD_ERR_NO_TMP_DIR => '文件创建失败',
        UPLOAD_ERR_CANT_WRITE => '文件写入出错'
    );

    //改造上传图片
    public function uploadAction(){
        $params = $this->request->getJsonRawBody(true);
        $thumb_w = $params['thumb_w'];//宽度，多个值用,分隔，代表第N个缩略图的宽度。对于每个图，宽度和高度至少得有一个
        $thumb_h = $params['thumb_h'];//高度，多个值用,分隔，代表第N个缩略图的高度
        $status = intval($params['status'])?:0;//0为图片上传需要压缩 1：不需要压缩
        $thumb_type = $params['thumb_type']?:'fill';////缩放策略。adapt：相当于Win7墙纸的“适应”，可能会有留白；fill：相当于Win7墙纸的“填充”，可能会有裁剪
        $saveRaw = intval($params['saveRaw'])?:1;//是否保留原始图片（1保留，0不保留）

        $thumb_w = array_diff(explode(',', $thumb_w), ['']);
        foreach ($thumb_w as $key=>$value) {
            $thumb_w[$key] = intval($value);
        }
        $thumb_h = array_diff(explode(',', $thumb_h), ['']);
        foreach ($thumb_h as $key=>$value) {
            $thumb_h[$key] = intval($value);
        }
        $thumb_type = array_diff(explode(',', $thumb_type), ['']);

        $pic_name = array_keys($_FILES)[0];
        if ($_FILES[$pic_name]['error'] > 0)
        {
            $ecode = $_FILES[$pic_name]['error'];
            $emsg = isset($this->emap[$ecode]) ? $this->emap[$ecode] : "未知错误[{$ecode}]";
            throw new \Exception("上传文件失败:{$emsg}!", 1);
        }
        $upload         = new \UploadImage(APP_PATH.'public/', BASE_URI);
        $date = date('Y',time()).'/'.date('md',time());
        $savePath       = $GLOBALS['config']['application']['uploadDir'].$date.'/';
        $saveFilename = \Func::getFileName();
        $upload->load($_FILES[$pic_name],$status);
        if($saveRaw)
        {
            $reset1            = $upload->save($savePath, $saveFilename);
            $data["real_name"] = $_FILES[$pic_name]["name"];
            $data["url"]       = $reset1["src"];
            $data["width"]     = $reset1["width"];
            $data["height"]    = $reset1["height"];
        }

        //如果传递了缩略图相关值，则进行缩略图处理
        $max_index = max(count($thumb_w), count($thumb_h));
        if($max_index)
        {
            for ($i=0; $i < $max_index; $i++) {
                $saveFilename_thumb = $saveFilename.'_'.$thumb_w[$i].'x'.$thumb_h[$i];
                $reset2         = $upload->reset()->zoom($thumb_w[$i], $thumb_h[$i], '', $thumb_type[$i])->save($savePath, $saveFilename_thumb);
                $data["thumb"][] = array(
                    'url' => $reset2["src"],
                    'width' => $reset2["width"],
                    'height' => $reset2["height"]
                );
            }
        }
        $res['data'] = $data;
        \AjaxOutput::success($res);
    }


}