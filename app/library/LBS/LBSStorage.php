<?php
/**
 * 云存储和云检索
 * 目前使用高德API 1.4
 * @author zhangchao
 * 基于https://github.com/iceopen/amap-yuntu
 * 2015-08-10
 */
class LBSStorage
{
    //云图存储 API
    const DATA_URL = 'http://yuntuapi.amap.com/datamanage/data/';
    const DATA_CREATE = 'create';
    const DATA_UPDATA = 'update';
    const DATA_DELETE = 'delete';

    //云图检索 API
    const DATA_SEARCH_URL = 'http://yuntuapi.amap.com/datasearch/';
    const DATA_SEARCH_AROUND = 'around?'; //周边检索
    const DATA_SEARCH_ID = 'id?'; //id检索
    const DATA_SEARCH_LIST = 'list?';//条件检索

    /**
     * GET 请求
     * @param string $url
     */
    private function httpGet($url, $param)
    {
        if (is_array($param)) {
            $url .= http_build_query($param);
        } else if (is_string($param)) {
            $url .= $param;
        }
        $oCurl = curl_init();
        if (stripos($url, "https://") !== FALSE) {
            curl_setopt($oCurl, CURLOPT_SSL_VERIFYPEER, FALSE);
            curl_setopt($oCurl, CURLOPT_SSL_VERIFYHOST, FALSE);
        }
        curl_setopt($oCurl, CURLOPT_URL, $url);
        curl_setopt($oCurl, CURLOPT_RETURNTRANSFER, 1);
        $sContent = curl_exec($oCurl);
        $aStatus = curl_getinfo($oCurl);
        curl_close($oCurl);
        if (intval($aStatus["http_code"]) == 200) {
            return json_decode($sContent, true);
        } else {
            return false;
        }
    }

    /**
     * POST 请求
     * @param string $url
     * @param array $param
     * @return string content
     */
    private function httpPost($url, $param)
    {
        $strPOST = '';
        $oCurl = curl_init();
        if (stripos($url, "https://") !== FALSE) {
            curl_setopt($oCurl, CURLOPT_SSL_VERIFYPEER, FALSE);
            curl_setopt($oCurl, CURLOPT_SSL_VERIFYHOST, false);
        }
        if (is_string($param)) {
            $strPOST = $param;
        } else {
            $aPOST = array();
            foreach ($param as $key => $val) {
                $aPOST[] = $key . "=" . urlencode($val);
            }
            $strPOST = join("&", $aPOST);
        }
        curl_setopt($oCurl, CURLOPT_URL, $url);
        curl_setopt($oCurl, CURLOPT_RETURNTRANSFER, 1);
        curl_setopt($oCurl, CURLOPT_POST, true);
        curl_setopt($oCurl, CURLOPT_POSTFIELDS, $strPOST);
        $sContent = curl_exec($oCurl);
        $aStatus = curl_getinfo($oCurl);
        curl_close($oCurl);
        if (intval($aStatus["http_code"]) == 200) {
            return json_decode($sContent, true);
        } else {
            return false;
        }
    }

    /**
     * @param $param
     * @return array
     */
    protected static function setDateParam($param, $isReturn = false)
    {
        $data = array();
        $data['key'] = $GLOBALS['config']['platform']['amap']['rest_key'];
        $data['tableid'] = $GLOBALS['config']['platform']['amap']['tableid'];
        if (empty($isReturn)) {
            $data['data'] = json_encode($param);
            return $data;
        } else {
            return $data;
        }
    }

    //--------------------------更改数据

    /**
     * 根据参数返回创建 _id 标示
     * @param $param
     * @return string
     * http://lbs.amap.com/yuntu/reference/cloudstorage/#yuntureference_creatdata
     */
    public static function dataCreate($param)
    {
        $rs = self::httpPost(self::DATA_URL . self::DATA_CREATE, self::setDateParam($param));
        if ($rs['status'] == 1) {
            return $rs['_id'];
        } else {
            throw new Exception($rs['info'], 1);
        }
    }

    /**
     * 根据字段修改数据
     * @param $param
     * @return string
     * http://lbs.amap.com/yuntu/reference/cloudstorage/#yuntureference_updatedata
     */
    public static function dataUpdate($param)
    {
        $rs = self::httpPost(self::DATA_URL . self::DATA_UPDATA, self::setDateParam($param));
        if ($rs['status'] == 1) {
            return true;
        } else {
            throw new Exception($rs['info'], 1);
        }
    }

    /**
     * 根据传递的ID删除
     * @param $ids
     * @return mixed
     * http://lbs.amap.com/yuntu/reference/cloudstorage/#yuntureference_deletedata
     */
    public static function dataDelete($ids)
    {
        $data = self::setDateParam(null, true);
        $data['ids'] = $ids;
        $rs = self::httpPost(self::DATA_URL . self::DATA_DELETE, $data);
        if ($rs['status'] == 1) {
            return $rs;
        } else {
            throw new Exception($rs['info'], 1);
        }
    }

    //----------------------------查询数据

    /**
     * 周边检索
     * @param null $keywords
     * @param null $center
     * @param int $radius
     * @param null $filter
     * @param null $sortrule
     * @param int $page
     * @param int $limit
     * http://lbs.amap.com/yuntu/reference/cloudsearch/#yuntureference_roundsearch
     */
    public static function dataSearchAround($center, $keywords = null, $radius = 3000, $filter = null, $sortrule = null, $page = 1, $limit = 100)
    {
        $data = self::setDateParam(null, true);
        if (!empty($keywords)) {
            $data['keywords'] = $keywords;
        }
        if (!empty($filter)) {
            $data['filter'] = $filter;
        }
        if (!empty($sortrule)) {
            $data['sortrule'] = $sortrule;
        }
        $data['center'] = $center;
        $data['radius'] = $radius;
        $data['limit'] = $limit;
        $data['page'] = $page;
        $rs = self::httpGet(self::DATA_SEARCH_URL . self::DATA_SEARCH_AROUND, $data);
        if ($rs['status'] == 1) {
            return $rs;
        } else {
            throw new Exception($rs['info'], 1);
        }
    }

    /**
     * id检索
     * @param $id
     * @return bool
     * http://lbs.amap.com/yuntu/reference/cloudsearch/#yuntureference_idsearch
     */
    public static function dataSearchId($id)
    {
        $data = self::setDateParam(null, true);
        $data['_id'] = $id;
        $rs = self::httpGet(self::DATA_SEARCH_URL . self::DATA_SEARCH_ID, $data);
        if ($rs['status'] == 1) {
            return $rs;
        } else {
            throw new Exception($rs['info'], 1);
        }
    }

    /**
     * 根据筛选条件查询指定tableid数据表中的数据。服务协议：HTTP/GET。
     * @param null $filter
     * @param null $sortrule
     * @param int $page
     * @param int $limit
     * @return bool
     * http://lbs.amap.com/yuntu/reference/cloudsearch/#yuntureference_datalist
     */
    public static function dataSearchList($filter = null, $sortrule = null, $page = 1, $limit = 100)
    {
        $data = self::setDateParam(null, true);
        if (!empty($filter)) {
            $data['filter'] = $filter;
        }
        if (!empty($sortrule)) {
            $data['sortrule'] = $sortrule;
        }
        $data['limit'] = $limit;
        $data['page'] = $page;
        $rs = self::httpGet(self::DATA_SEARCH_URL . self::DATA_SEARCH_LIST, $data);
        if ($rs['status'] == 1) {
            return $rs;
        } else {
            throw new Exception($rs['info'], 1);
        }
    }
}