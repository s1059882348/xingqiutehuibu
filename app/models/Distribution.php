<?php

/**
 * Created by PhpStorm.
 * User: 苏异
 * Date: 2020/5/10
 * Time: 22:37
 */
class Distribution extends \Phalcon\Mvc\Model
{


    public $id;
    public $userid;
    public $oneagents;
    public $twoagents;


    public function getSource()
    {
        return 'xm_distribution';
    }






}