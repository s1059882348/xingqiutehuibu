<?php

class ControllerBase extends \Phalcon\Mvc\Controller
{
    public function initialize()
    {
        $system_name = \Setting::$system_name;
        $this->tag->prependTitle($system_name);
        // $this->view->setTemplateAfter('main');
    }
}
