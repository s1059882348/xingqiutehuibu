<?php
/**
 * 地理位置类
 * 计算直线距离，格式化距离字符串等
 */
class Geo 
{
    /**
     * 格式化距离，如果距离小于1km则以m为单位，否则以km为单位
     * @param  [type] $dest 单位：米
     * @return [type]       [description]
     */
    static function formatDest($dest)
    {
        if(is_numeric($dest))
        {
            if($dest > 1000)
            {
                $dest = round($dest/1000, 2)."km";
            }
            else
            {
                $dest =round($dest, 2)."m";
            }
        }
        else
        {
            $dest = '-';
        }

        return $dest;
    }

    /**
     * 计算两个经纬度之间的距离，单位：米
     * @param  [type] $lon1 浮点数，例如116.464959，下同
     * @param  [type] $lat1 [description]
     * @param  [type] $lon2 [description]
     * @param  [type] $lat2 [description]
     * @return [type]       [description]
     */
    static function getDest($lon1, $lat1, $lon2, $lat2)
    {
        $pi = 3.14159265;
        $lat1 = $lat1 * $pi / 180.0;
        $lon1 = $lon1 * $pi / 180.0;

        $lat2 = $lat2 * $pi / 180.0;
        $lon2 = $lon2 * $pi / 180.0;
           
        $s = 2 * asin(sqrt(pow(sin(($lat1 - $lat2) / 2), 2) + cos($lat1) * cos($lat2) * pow(sin(($lon1 - $lon2) / 2), 2))) * 6378.137;
        if ($s < 1) {
            $km = round($s * 1000, 2) . 'm';
        } else {
            $km = round($s, 2) . 'km';
        }
        return $km;
    }
    
    function compare($x,$y)
    { 
        if($x['lbs_sort'] == $y['lbs_sort']){
            return 0; 
        }elseif($x['lbs_sort'] < $y['lbs_sort']) {
            return -1; 
        }else {
            return 1; 
        }
    }

    /**
     * 根据经纬度计算距离
     * @param $lat1
     * @param $lng1
     * @param $lat2
     * @param $lng2
     * @return int
     */
//    function getDistance($lat1, $lng1, $lat2, $lng2)
//    {
//
//        // 将角度转为狐度
//        $radLat1 = deg2rad($lat1);// deg2rad()函数将角度转换为弧度
//        $radLat2 = deg2rad($lat2);
//        $radLng1 = deg2rad($lng1);
//        $radLng2 = deg2rad($lng2);
//
//        $a = $radLat1 - $radLat2;
//        $b = $radLng1 - $radLng2;
//
//        $s = 2 * asin(sqrt(pow(sin($a / 2), 2) + cos($radLat1) * cos($radLat2) * pow(sin($b / 2), 2))) * 6378.137;
//        if ($s < 1) {
//            $km = round($s * 1000, 2) . 'm';
//        } else {
//            $km = round($s, 2) . 'km';
//        }
//        return $km;
//
//    }
}
?>