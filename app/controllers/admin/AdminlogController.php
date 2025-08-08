<?php

namespace Controllers\Admin;

class AdminlogController extends ControllerBase
{
    public function indexAction()
    {
        $range = (int) $this->request->getQuery('range', 'int');
        $page = (int) $this->request->getQuery('page', 'int', 1);
        $pcount = (int) $this->request->getQuery('pcount', 'int', 10);
        $options = $this->request->getQuery('options');
        $options['range'] = $range;
        $data = \AdminLog::adminGetPageList($page, $pcount, $options);
        $page = new \page();
        $page = $page->maxnum($data['sum'], $pcount)->show('page_bootstrap');

        $this->view->setVars(
            [
                'title' => '操作日志',
                'data' => $data['data'],
                'page' => $page,
                'pcount' => $pcount,
                'sum' => $data['sum'],
                'range' => $range,
                'options' => $options,
            ]
        );
    }

    public function ajaxDelAction()
    {
        $range = intval($_GET['range']);
        if (empty($range)) {
            $range = 0;
        }
        \AdminLog::delAll($range);
        \AjaxOutput::success();
    }
}
