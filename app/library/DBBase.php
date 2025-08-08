<?php
class DBBase extends \Phalcon\Di\Injectable
{
    //保存性能日志，以sql为key，以时间为value
    static $perfSqlArr = array();
    //保存sql运行的总时间
    static $sql_call_time = 0;
    
    var $db_obj;
    
    var $debug = false;
    var $pref_debug = false;
    var $wait_timeout = 25;
    /**
     * [__construct description]
     * @param string $conName DI中的数据库连接名
     */
    function __construct($conName = 'db', $pref_debug = false)
    {
        if (!Phalcon\DI::getDefault()->has($conName)) {
            throw new \Exception("数据库初始化失败，DI中不存在该Service", 1);
        }
        $this->db_obj = Phalcon\DI::getDefault()->get($conName);
        
        if (isset($_GET["pref_debug"]) || $pref_debug) {
            $this->pref_debug = true;
        }
        
        if (isset($_GET["db_debug"])) {
            $this->debug = true;
        }
    }
    //###################################################################################
    // 性能分析
    public function perf_add_count($sql, $time = 0)
    {
        if ($this->pref_debug) {
            self::$perfSqlArr[$sql] = $time;
        }
    }
    
    public function perf_get_count()
    {
        return count(self::$perfSqlArr);
    }
    
    public function perf_get_sql_list()
    {
        return self::$perfSqlArr;
    }
    //###################################################################################
    // DEBUG
    
    function debug_echo($sql)
    {
        if ($this->debug) {
            $sql_count = $this->perf_get_count();
            $str = "<!-- NO:{$sql_count} {$sql} -->";
            echo $str . "\n";
        }
        
        $this->debug_explain($sql);
        $this->debug_echo_notice();
    }
    
    function debug_echo_notice()
    {
        if ($this->debug) {
            $sql_count = $this->perf_get_count();
            if ($sql_count == 20) {
                echo <<<ZZ
<!-- 
<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
	本次页面查询SQL数超过20个，建议优化。
	优化方法:
	1 对页面进行拆解，分成必须一次性显示的数据和需用户行为后数据或可异步读取数据。
		对于需要用户行为触发后才显示的数据，一般用AJAX模式读取。
		对于可异步读取的数据，一般在页面onready()后用json或jsonp方式读取。
	2 对数据表结构进行优化，对于关联类的表，如活动、奖品相关联肯定需要一个活动奖品关联表，可以在关联表中添加相应的冗余字段，省去查询奖品表。
	3 对SQL进行合并，如查询一组餐厅的名称，属于查询多条属于同一张表的数据，如果数量过多，不宜一条一条获取，则合并为一个SQL都查出来，并缓存到CACHE中，这个CACHE可以不主动更新。
	4 动静分离，类似于1，但比1做得彻底，直接把不变的内容生成HTML静态页，动态内容全部用异步读取再JS渲染。
	5 生成主动型缓存，即利用发布系统生成静态页面，然后在页面展示时network::file__get__contents输出。适用于整个页面更新周期不大的或需要编辑参与的页面。
-->\n
ZZ;
                
            }
        }
    }
    
    function debug_explain($sql)
    {
        if (isset($_GET["e_debug"])) {
            global $explain_sql_count;
            $explain_sql_count++;
            $explain_sql = "explain " . $sql;
            
            echo '<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />';
            echo "<!-- explain::get_listcount:() {$explain_sql} -->\n";
            $lists = $this->db_obj->fetchAll($explain_sql, Phalcon\Db::FETCH_ASSOC);
            echo "<table  style='float:left' width=100% border=1><td style='width:20px'>{$explain_sql_count}</td><td colspan=9><b>{$sql}</b></td><tr>";
            foreach ($lists[0] as $key => $value) {
                echo "<td>{$key}</td>";
            }
            echo "</tr>";
            foreach ($lists as $k => $v) {
                "<tr>";
                
                foreach ($v as $key => $value) {
                    if ($key == "type" || $key == "Extra") {
                        echo "<td style='background-color:red'>{$value}</td>";
                    } 
                    else {
                        echo "<td>{$value}</td>";
                    }
                }
                
                echo "</tr>";
            }
            
            echo "</table><br>&nbsp;<br><br/>";
        }
    }
    //###################################################################################
    // 魔术方法，自动实现对PDO对象的调用
    
    function __call($name, $arguments)
    {
        if (method_exists($this->db_obj, $name)) {
            return call_user_func(array($this->db_obj, $name));
        }
    }
    //###################################################################################
    // DB
    
    
    /**
     * 插入单条记录
     *
     * @param unknown $tblname			表名
     * @param unknown $arr_insert_data  如果是数字字段，需要在调用之前显式地intval()。字符串字段不需要。
     * @param boolean $return_lastid    是否返回lastinsertid，为false时返回bool类型
     * @param string $is_replace    	是否以 replace into模式插入数据
     * @param array  $on_dup_key_update 以insert into ... ON DUPLICATE KEY UPDATE... 的模式插入数据，$is_replace必须为false
     * @return boolean
     */
    function insert($tblname, $arr_insert_data, $return_lastid = false, $is_replace = false, array $on_dup_key_update = array())
    {
        $time_start = microtime(true);
        
        if (!is_array($arr_insert_data) || count($arr_insert_data) < 1) {
            return false;
        }
        
        $str_insert_keys = "";
        $str_insert_values = "";
        $b_isfirst = true;
        foreach ($arr_insert_data as $db_key => $db_value) {
            if ($b_isfirst) {
                $b_isfirst = false;
            } 
            else {
                $str_insert_keys.= ",";
                $str_insert_values.= ",";
            }
            
            $str_insert_keys.= "`{$db_key}`";
            $str_insert_values.= "'" . $db_value. "'";
        }
        
        if ($is_replace) {
            $sql = "REPLACE INTO $tblname ({$str_insert_keys}) VALUES ({$str_insert_values})";
        } 
        else {
            $sql = "INSERT INTO $tblname ({$str_insert_keys}) VALUES ({$str_insert_values})";
            if ($on_dup_key_update) {
                foreach ($on_dup_key_update as $db_key => $db_value) {
                    if (preg_match("/^$db_key\s*([\+\-\*\/])\s*(\d+)\s*$/", $db_value, $matchs)) {
                        $arr_set[] = " `{$db_key}`=`{$db_key}`" . $matchs[1] . $matchs[2];
                    } 
                    else {
                        $arr_set[] = " `{$db_key}`='" . addslashes($db_value) . "'";
                    }
                }
                $sql.= ' ON DUPLICATE KEY UPDATE ' . implode(",", $arr_set);
            }
        }
        // DEBUG
        $this->debug_echo($sql);
        // 执行
        $res = $this->db_obj->execute($sql);
        
        $time_using = microtime(true) - $time_start;
        self::$sql_call_time = self::$sql_call_time + $time_using;
        // 性能监控
        $this->perf_add_count($sql, $time_using);
        
        if ($res) {
            if ($return_lastid) {
                return $this->db_obj->lastInsertId();
            }
            return true;
        }
        
        return false;
    }
    /**
     * 更新一条记录行中的字段值
     *
     * @param unknown $tblname			表名
     * @param unknown $arr_update_data	所需要更新的字段及值
     * @param unknown $str_where		更新条件
     * @param string $affectedRows		true：返回生效的行数而不是执行结果
     * @return boolean
     */
    function update($tblname, $arr_update_data, $str_where, $affectedRows = false)
    {
        $time_start = microtime(true);
        
        if (!is_array($arr_update_data) || count($arr_update_data) < 1) {
            return false;
        }
        
        foreach ($arr_update_data as $db_key => $db_value) {
            if (preg_match("/^$db_key\s*([\+\-\*\/])\s*(\d+)\s*$/", $db_value, $matchs)) {
                $arr_set[] = " `{$db_key}`=`{$db_key}`" . $matchs[1] . $matchs[2];
            } 
            else {
                $arr_set[] = " `{$db_key}`='" . addslashes($db_value) . "'";
            }
        }
        
        $str_set = "SET " . implode(",", $arr_set);
        
        $sql = "UPDATE $tblname {$str_set} WHERE {$str_where}";
        // DEBUG
        $this->debug_echo($sql);
        // 执行
        $res = $this->db_obj->execute($sql);
        $time_using = microtime(true) - $time_start;
        self::$sql_call_time = self::$sql_call_time + $time_using;
        // 性能监控
        $this->perf_add_count($sql, $time_using);
        
        if ($affectedRows) {
            return $this->db_obj->affectedRows();
        } 
        else {
            return $res;
        }
    }
    /**
     * 删除一条记录，一般禁止使用此函数，业务应使用逻辑删除
     *
     * @param unknown $tblname
     * @param unknown $str_where
     * @param string $affectedRows		true：返回生效的行数而不是执行结果
     * @return boolean
     */
    function delete($tblname, $str_where, $affectedRows = false)
    {
        if (!$str_where) {
            return false;
        }
        
        $sql = "delete from $tblname where {$str_where}";
        // DEBUG
        $this->debug_echo($sql);
        // 执行
        $res = $this->db_obj->execute($sql);
        // 性能监控
        $this->perf_add_count($sql, 0);
        
        if ($affectedRows) {
            return $this->db_obj->affectedRows();
        } 
        else {
            return $res;
        }
    }
    /**
     * 查询函数
     *
     * @param unknown $sql			要查询的SQL语句
     * @param string $is_ok			返回查询成功与否还是返回数据行
     * @return boolean|multitype:
     */
    function select($sql, $is_ok = false)
    {
        $time_start = microtime(true);
        // DEBUG
        $this->debug_echo($sql);
        // 执行
        if ($is_ok) {
            $res = $this->db_obj->execute($sql);
            return $res;
        }
        $res = $this->db_obj->fetchAll($sql, Phalcon\Db::FETCH_ASSOC);
        
        $time_using = microtime(true) - $time_start;
        self::$sql_call_time = self::$sql_call_time + $time_using;
        // 性能监控
        $this->perf_add_count($sql, $time_using);
        
        return $res;
    }
    /**
     * 执行一条SQL语句
     *
     * @param unknown $sql		要执行的SQL语句
     * @param string $is_ok		返回执行成功与否还是返回数据行
     * @return boolean|multitype:
     */
    function query($sql, $is_ok = true)
    {
        $time_start = microtime(true);
        // DEBUG
        $this->debug_echo($sql);
        // 执行
        if ($is_ok) {
            $res = $this->db_obj->execute($sql);
            return $res;
        }
        $res = $this->db_obj->fetchAll($sql, Phalcon\Db::FETCH_ASSOC);
        
        $time_using = microtime(true) - $time_start;
        self::$sql_call_time = self::$sql_call_time + $time_using;
        // 性能监控
        $this->perf_add_count($sql, $time_using);
        
        return $res;
    }
    /**
     * 返回上次insert操作时返回的insert ID
     * @return string
     */
    function getLastInsertId()
    {
        return $this->db_obj->lastInsertId();
    }
    /**
     * 获取一些条件下记录集的行数
     *
     * @param unknown $tblname
     * @param string $where
     * @param string $groupby
     * @return number
     */
    function getCount($tblname, $where = "", $groupby = "")
    {
        $time_start = microtime(true);
        
        if ($where) {
            $where = "WHERE " . $where;
        }
        
        $sql = "SELECT COUNT(*) AS `count` FROM $tblname $where $groupby";
        // DEBUG
        $this->debug_echo($sql);
        // 执行
        $res = $this->db_obj->fetchAll($sql, Phalcon\Db::FETCH_ASSOC);
        
        $time_using = microtime(true) - $time_start;
        self::$sql_call_time = self::$sql_call_time + $time_using;
        // 性能监控
        $this->perf_add_count($sql, $time_using);
        
        if ($res) {
            if ($groupby) {
                return count($res);
            }
            return $res[0]["count"];
        }
        return 0;
    }
    /**
     * 获取一定条件下的记录集
     *
     * @param unknown $tblname
     * @param unknown $pageid
     * @param unknown $pagelen
     * @param string $order
     * @param string $where
     * @param string $field
     * @param unknown $force_index
     * @return multitype:
     */
    function getList($tblname, $pageid, $pagelen, $order = "", $where = "", $field = false, $force_index = array())
    {
        $time_start = microtime(true);

        $sqllimit = self::getlimit($pageid, $pagelen);
        
        if ($order) {
            $order = "ORDER BY " . $order;
        }
        if ($where) {
            $where = "WHERE " . $where;
        }
        if ($force_index) {
            $force_index = "FORCE INDEX (`" . implode('`,`', $force_index) . "`)";
        } 
        else {
            $force_index = '';
        }
        if (!$field) {
            $sql = "SELECT * FROM {$tblname} {$force_index} {$where} {$order}" . $sqllimit;
        } 
        else {
            $sql = "SELECT {$field} FROM {$tblname} {$force_index} {$where} {$order}" . $sqllimit;
        }
        // DEBUG
        $this->debug_echo($sql);
        // 执行
        $res = $this->db_obj->fetchAll($sql, Phalcon\Db::FETCH_ASSOC);
        
        $time_using = microtime(true) - $time_start;
        self::$sql_call_time = self::$sql_call_time + $time_using;
        // 性能监控
        $this->perf_add_count($sql, $time_using);
        
        return $res;
    }

    function getlimit($pageid, $pagelen){
        if ($pageid > 0 && $pagelen > 0) {
            $sqllimit = " LIMIT " . ($pageid - 1) * $pagelen . "," . $pagelen . " "; // 鍒嗛?1?7

        }
        else {
            $sqllimit = "";
        }
        return $sqllimit;
    }
	
	/**
	 * 过滤不需要的字段
	 *
	 * @param array $data 输入数据
	 * @param array $keys 需要的字段定义
	 * @return array
	 */
	protected function filterArray($data, $keys)
	{
		foreach ($data as $field=>$v)
		{
			if (!in_array($field, $keys)) unset($data[$field]);
		}
		return $data;
	}
}
?>