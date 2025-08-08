<?php

/**
 * 图片操作类
 * 支持链式调用
 * @author zhuayi
 * @modified by zhangchao
 */
class UploadImage
{
    public $overwrite; //保存图片时是否覆盖同名文件
    public $allowext = array(
        'jpg',
        'jpeg',
        'gif',
        'png'
    );
    public $domain; //生成图片url的域名
    public $basePath; //保存图片时的绝对路径前缀，在保存图片时加上相对路径成为完整路径
    public $baseUri; //在生成图片url时在domain后加的基础路径，用于当项目不在根目录这种情况，例如 localhost/xinmeng/admin/index

    public $filename = NULL; //load后的图片临时文件名，每次save_temp之后会覆盖这个文件的内容
    public $oriFilename = NULL; //load后的原始图片的临时文件名，这个文件的内容只有调用load才会更改
    public $tempFiles = array(); //储存所有的临时文件，用于删除


    /**
     * 构 造 函 数
     *
     * @author zhuayi
     */
    function __construct($basePath = NULL, $baseUri = '/', $overwrite = false)
    {
        $this->domain = $_SERVER['HTTP_HOST'];
        $this->basePath = $basePath !== NULL ? $basePath : $_SERVER['DOCUMENT_ROOT'];
        $this->baseUri = $baseUri;
        $this->overwrite = $overwrite;
    }

    function __destruct()
    {
        foreach ($this->tempFiles as $value) {
            @unlink($value);
        }
    }

    /**
     * 获取图片二进制数据
     *
     * @author zhuayi
     *  int  status 判断该图是否需要压缩
     */
    function load($file, $status = '')
    {
        if (empty($file)) {
            throw new Exception("未传入图片数据", 1);
        }
        $localFile = false;
        $this->width = $this->height = $this->type = '';
        if (is_array($file)) {
            $filename = $file['tmp_name'];
            $localFile = true;
            $this->h = trim(substr(strrchr(strtolower($file['name']), '.'), 1, 100));
        } else {
            $filename = preg_replace('#\?(.*)|&(.*)|#', '', $file);
            /* 取文件后缀 */
            $this->h = trim(substr(strrchr(strtolower($filename), '.'), 1, 100));
        }
        if ($status) {
            $this->compress_image($filename, $filename, 85);
        }
        /* 下载文件数据,并判断是否图片 */
        $opts = array(
            'http' => array(
                'method' => "GET",
                'timeout' => 20
            )
        );
        /* 如果是外部图片增加,来路 */
        if (!$localFile) {
            $refer_url = parse_url($filename);
            $opts['http']['header'] = "Referer:http://" . $refer_url['host'];
        }

        $context = stream_context_create($opts);
        //尝试获取3次，如果3次都不成功再抛出错误 add by zhangchao
        $flag = 0;
        while ($flag <= 2) {
            $fileData = @file_get_contents($filename, false, $context);
            if (!empty($fileData)) {
                break;
            }
            $flag++;
        }

        if (empty($fileData) || $fileData === false) {
            throw new Exception("图片数据获取失败 <!-- {$filename} -->", 1);
        }

        $this->filename = $this->getTempFile();
        if (empty($this->filename)) {
            throw new Exception("创建临时文件失败", 1);
        }
        /*  把图片写入到临时文件 */
        $this->oriFilename = $this->getTempFile();
        file_put_contents($this->filename, $fileData);
        file_put_contents($this->oriFilename, $fileData);

        $this->setInfo($this->filename);

        return $this;
    }

    /**
     * 重新读取原始图片的内容，一个应用场景是对同一张图片生成多张缩略图
     * @return [type] [description]
     */
    function reset()
    {
        $this->filename = $this->getTempFile();
        @copy($this->oriFilename, $this->filename);
        $this->setInfo($this->filename);
        return $this;
    }

    /**
     * 读取文件的信息保存到成员变量
     * @param [type] $filename [description]
     */
    function setInfo($filename)
    {
        $reset = $this->info();
        /* 获取文件长度 */
        $this->size = abs(filesize($filename));
        $this->type = $reset['mime'];
        $this->width = $reset[0];
        $this->height = $reset[1];
        $this->image_type = $reset[2];

        switch ($this->image_type) {
            case 1:
                $this->h = '.gif';
                break;

            case 2:
                $this->h = '.jpg';
                break;

            case 3:
                $this->h = '.png';
                break;

            default:
                throw new Exception("图片格式不正确", 1);

                break;
        }
    }

    /**
     * 将目标图片缩放至指定尺寸。可以通过type来指定多种缩放策略
     * @param  [type] $dst_w   [description]
     * @param  [type] $dst_h   [description]
     * @param  [type] $type    adapt：相当于Win7墙纸的“适应”，fill：相当于Win7墙纸的“填充”，当$dst_w 或$dst_h 为空时与adapt等效
     * @param  [type] $limit   0：无限制，1：仅处理当原图需要缩小的情况，2：仅处理当原图需要放大的情况
     * @param  [string] $file_name 临时文件名，如果不指定则使用$this->filename，可以指向一个外部的临时文件来对这个图片进行处理
     * @return [type]          [description]
     *
     * @author zhangchao
     * @since 2014-08-25
     */
    function zoom($dst_w, $dst_h, $file_name = '', $type = 'adapt', $limit = 0)
    {
        //获取源图片信息
        $info = $this->info($file_name);
        $src_w = $info[0];
        $src_h = $info[1];
        $image_type = $info[2];
        if (empty($file_name)) {
            $src_res = $this->create($info[2], $this->filename);
        } else {
            $src_res = $this->create($info[2], $file_name);
        }
        if ($src_res == '-1') {
            throw new Exception("图片格式错误了", 1);
        }
        //检查参数
        if (!in_array($type, array(
            'adapt',
            'fill'
        ))
        ) {
            $type = 'adapt';
        }
        if ($dst_w <= 0 && $dst_h <= 0) {
            return $this;
        }
        //如果只提供了宽或高，则等比缩放至此值，不会裁切或留白，此时参数$type实际无效果
        if ($dst_w <= 0) {
            $dst_w = $dst_h / $src_h * $src_w;
        }
        if ($dst_h <= 0) {
            $dst_h = $dst_w / $src_w * $src_h;
        }
        if (abs($src_w - $dst_w) < 1 && abs($src_h - $dst_h) < 1) {
            return $this;
        }
        if ($limit == 1 && $src_w < $dst_w && $src_h < $dst_h) {
            return $this;
        }
        if ($limit == 2 && $src_w > $dst_w && $src_h > $dst_h) {
            return $this;
        }
        //判断原图相比目标尺寸，是瘦高还是扁平，并根据不同情况设置参数
        $dst_x = $dst_y = $src_x = $src_y = 0;
        $ori_dst_w = $dst_w;
        $ori_dst_h = $dst_h;
        //瘦高
        if ($src_w / $dst_w < $src_h / $dst_h) {
            if ($type == 'adapt') {
                $dst_x = round(($dst_w - $dst_h / $src_h * $src_w) / 2);
                $dst_w = round($dst_h / $src_h * $src_w);
            } else {
                $src_y = round(($src_h - $src_w / $dst_w * $dst_h) / 2);
                $src_h = round($src_w / $dst_w * $dst_h);
            }
        } //扁平
        else {
            if ($type == 'adapt') {
                $dst_y = round(($dst_h - $dst_w / $src_w * $src_h) / 2);
                $dst_h = round($dst_w / $src_w * $src_h);
            } else {
                $src_x = round(($src_w - $src_h / $dst_h * $dst_w) / 2);
                $src_w = round($src_h / $dst_h * $dst_w);
            }
        }

        $dst_res = imagecreatetruecolor($ori_dst_w, $ori_dst_h);
        //填充背景色
        $white = imagecolorallocatealpha($dst_res, 255, 255, 255, 127);
        imagefill($dst_res, 0, 0, $white);
        //缩放
        imagecopyresampled($dst_res, $src_res, $dst_x, $dst_y, $src_x, $src_y, $dst_w, $dst_h, $src_w, $src_h);
        $this->save_temp($dst_res, $image_type, $file_name);
        return $this;
    }

    /**
     * 合并图片
     * @param  [type]  $merge_image [description]
     * @param  integer $x [description]
     * @param  integer $y [description]
     * @param  integer $width [description]
     * @param  integer $height [description]
     * @return [type]               [description]
     */
    function merge($merge_image, $x = 0, $y = 0, $width = 0, $height = 0)
    {
        /* 写入文件 */
        $merge_image_data = @file_get_contents($merge_image);
        if (empty($merge_image_data) || $merge_image_data === false) {
            throw new Exception("合并图片数据获取失败 <!-- {$merge_image} -->", 1);
        }

        $merge_image_filename = $this->getTempFile();
        file_put_contents($merge_image_filename, $merge_image_data);

        if ($width > 0) {
            $this->zoom($width, $height, $merge_image_filename);
        }
        //exit;
        $original_image_info = $this->info();
        $original_image = $this->create($original_image_info[2], $this->filename);

        $merge_image_info = $this->info($merge_image_filename);
        $merge_image = $this->create($merge_image_info[2], $merge_image_filename);

        $width = empty($width) ? $merge_image_info[0] : $width;
        $height = empty($height) ? $merge_image_info[1] : $height;

        imagecopymerge($original_image, $merge_image, $x, $y, 0, 0, $width, $height, 100);

        $this->save_temp($original_image, $original_image_info[2]);

        return $this;
    }

    /**
     * 文字水印
     * @param  [type] $text        [description]
     * @param  [type] $x           [description]
     * @param  [type] $y           [description]
     * @param  [type] $font_size   [description]
     * @param  array $color [description]
     * @param  string $font_family [description]
     * @return [type]              [description]
     */
    function merge_text($text, $x, $y, $font_size, $color = array(), $font_family = 'msyh.ttf')
    {
        $original_image_info = $this->info();
        $original_image = $this->create($original_image_info[2], $this->filename);
        /* 如果坐标X 小于0,则按右侧为准*/
        if ($x < 0) {
            $x = 0 - $x - strlen($text) * 3 * 1.5 - 2;
        }

        list($R, $G, $B) = $color;
        $bg = imagecolorallocate($original_image, $R, $G, $B);
        imagettftext($original_image, $font_size, 0, $x, $y, $bg, $_SERVER["SINASRV_TTF_PATH"] . '/' . $font_family, $text);
        $this->save_temp($original_image, $original_image_info[2]);
        return $this;
    }

    /**
     * 将图片二进制数据转化为实际图片并保存到临时文件
     * filename指向的内容会被更新
     * @param  [type] $image_p   图片二进制数据
     * @param  [type] $type      图片格式
     * @param  string $file_name 为空则使用$this->filename。可以指定临时文件保存路径，用于与zoom配合直接处理外部图片的情况
     * @return [type]            [description]
     */
    function save_temp($image_p, $type, $file_name = '')
    {
        if (empty($file_name)) {
            $filename = $this->filename;
        } else {
            $filename = $file_name;
        }
        switch ($type) {
            case 1:
                imagegif($image_p, $filename, 90);
                break;

            case 2:
                imagejpeg($image_p, $filename, 90);
                break;

            case 3:
                imagesavealpha($image_p, true);
                imagepng($image_p, $filename);
                break;

            default:
                throw new Exception("图片格式错误", 1);
                break;
        }
        //如果处理的是内部图片，则将信息更新
        if (empty($file_name)) {
            $this->setInfo($file_name);
        }
    }

    /**
     * 保存图片
     * 将$this->filename指向的文件复制到目标路径
     * @param $relativePath 文件要保存到的相对路径，此路径决定了文件的实际写入路径和生成的url；上传的文件将被起名并保存到此目录中
     * @param $basename 最终保存的文件名（不含扩展名），如果不指定则会自动生成
     * @author zhuayi
     */
    function save($relativePath, $basename = '')
    {
        $relativePath = rtrim($relativePath, '/');
        //组装文件名
        if (!$basename) {
            $basename = md5_file($this->filename);
        }

        //创建目录
        $absolutePath = $this->basePath . $relativePath;
        if (!file_exists($absolutePath)) {
            $res = @mkdir($absolutePath, 0777, true); //由于要递归创建子目录，所以权限必须为777
            if (!$res) {
                throw new Exception("创建目录'" . $absolutePath . "'失败，请检查权限", 1);
            }
        }

        $fileFullPath = $absolutePath . '/' . $basename . $this->h;
        $scheme = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] == 'on') ? 'https' : 'http';
        $array['src'] = "{$scheme}://{$this->domain}{$this->baseUri}{$relativePath}/{$basename}{$this->h}";
        $array['height'] = $this->height;
        $array['width'] = $this->width;
        $array['basename'] = $basename;
        $array['extension'] = ltrim($this->h, '.');

        if (!$this->overwrite && file_exists($fileFullPath)) {
            return $array;
        } else {
            $reset = @copy($this->filename, $fileFullPath);
            if ($reset) {
                return $array;
            } else {
                throw new Exception("复制临时文件到'{$fileFullPath}'失败，请检查权限", 1);
            }
        }
    }

    /**
     * 获 取 图 片 信 息
     *
     * @author zhuayi
     */
    function info($filename = '')
    {
        if (empty($filename)) {
            return getimagesize($this->filename);
        } else {
            return getimagesize($filename);
        }
    }

    /**
     * 返回图像资源句柄
     *
     * @author zhuayi
     */
    function create($type, $filename)
    {
        switch ($type) {
            case 1:
                return imagecreatefromgif($filename);
                break;

            case 2:
                return imagecreatefromjpeg($filename);
                break;

            case 3:
                return imagecreatefrompng($filename);
                break;

            default:
                return -1;
        }
    }

    /**
     * 生成临时文件
     * @return [type] [description]
     */
    function getTempFile()
    {
        return $this->tempFiles[] = tempnam(sys_get_temp_dir(), 'zhuayi');
    }

    //压缩原图
    function compress_image($source_url, $destination_url, $quality)
    {
        $info = getimagesize($source_url);
        if ($info ['mime'] == 'image/jpeg') {
            $image = imagecreatefromjpeg($source_url);
        } elseif ($info ['mime'] == 'image/gif') {
            $image = imagecreatefromgif($source_url);
        } elseif ($info ['mime'] == 'image/png') {
            $image = imagecreatefrompng($source_url);
        }
        imagejpeg($image, $destination_url, $quality);
    }
}
