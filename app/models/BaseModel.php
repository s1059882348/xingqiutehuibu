<?php
/**
 * @author Zeno Li<zeno-li@qq.com>
 * @date   2016/10/11
 */

use \Phalcon\Mvc\Model;

class BaseModel extends Model {

    protected $tableName;

    public function initialize(){
        $this->setSource('xm_' . $this->tableName);
        $this->useDynamicUpdate(true);
        $this->setUp([
            'notNullValidations' => false
        ]);
    }

    public function getSource(){
        return 'xm_' . $this->tableName;
    }
}