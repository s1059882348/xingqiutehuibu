<?php
/**
 * 将数组输出成Excel流
 * @author zhangchao
 * @since 2013-01-16
 *
 */
class ArrayToExcel
{
    /**
     * 输出header
     * @param string $filename
     */
    public static function outputHeader($filename, $in_charset = 'UTF-8', $out_charset = 'GBK')
    {
        $filename = iconv($in_charset, $out_charset.'//IGNORE', $filename);
        header("Expires: 0");
        header("Cache-control: private");
        header("Cache-Control: must-revalidate, post-check=0, pre-check=0");
        header("Content-Description: File Transfer");
        header("Content-Type: application/vnd.ms-excel");
        header("Content-disposition: attachment; filename=\"{$filename}.xls\"");
    }
    
    /**
     * 输出单行
     * @param unknown_type $row 一维数组，例如 array(0,1,2)  array('Nick','Peter','Charlie')
     */
    public static function outputRow($row, $in_charset = 'UTF-8', $out_charset = 'GBK', $inEnotation = array())
    {
        $str = '';
        $i = 0;
        foreach ($row as $k=>$v) {
            if(!in_array($k, $inEnotation, true)){
                $str .= '="'.str_replace('"', '""', $v).'"'; //将所有数据都以字符串单元格形式输出，以避免excel打开时自动转成科学计数法
            }else{
                $str .= $v;
            }
            if($i < count($row)-1)
            {
                $str .= "\t";
            }
            $i++;
        }
        $str .= "\n";
        if($in_charset && $out_charset && $in_charset != $out_charset)
        {
            echo iconv($in_charset, $out_charset.'//IGNORE', $str);
        }
        else
        {
            echo $str;
        }
    }
}
?>