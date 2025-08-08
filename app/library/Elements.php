<?php
/**
 * 生成导航菜单和左侧菜单
 * 左侧菜单的active状态会保存到cookie中，直到可以找到新的active菜单，或者主动清空
 */
class Elements extends Phalcon\Mvc\User\Component
{
    //菜单。仅支持三级菜单：导航栏，左侧一级，左侧二级
    public $menu = NULL;
    //保存以path为key，name为value的数组，用于权限控制
    public $pathArr = array();
    //保存当前路径的各级菜单名的一维数组，用于面包屑
    public $breadCrumb = array();

    public function __construct()
    {
        $this->init();
    }

    /**
     * 初始化菜单
     * @param  [type]  $cur_path       [description]
     * @param  boolean iption]
     * @return [type]                  [description]
     */
    public function init($cur_path = NULL)
    {
        $this->menu = require APP_PATH . 'config/menu.php';

        //获取当前路径
        if($cur_path===NULL)
        {
            $cur_path = $_SERVER['REQUEST_URI'];
        }

        /**
         * 预处理菜单
         * 查找当前当前页所在的菜单，将该项以及父项都增加属性active = true;
         * 为所有的菜单项生成path属性，该属性将用于权限控制;
         * 过滤掉没有权限的菜单项
         */
        $hasActived = false;
        foreach ($this->menu as $Lv2K => &$Lv2) {
            if($Lv2['child'])
            {
                $Lv2childNum = count($Lv2['child']);
                $Lv2hideNum = 0;
                foreach ($Lv2['child'] as $vK => &$v) {
                    if(!$hasActived && strtolower($cur_path) == strtolower(BASE_URI.$v['url']))
                    {
                        $v['active'] = true;
                        $Lv2['active'] = true;
                        $hasActived = true;
                        $this->breadCrumb = array(array('name' => $Lv2['name'], 'icon' => $Lv2['icon']), $v['name']);
                      
                        setcookie('menuActive', $Lv2K.','.$vK, 0, BASE_URI);
                    } 

                    //设置path属性，用于权限控制
                    if(!$v['path'])
                    {
                        $v['path'] = parse_url(strtolower($v['url']), PHP_URL_PATH);
                    }
                    $this->pathArr[$v['path']] = $v['name'];

                    //权限控制
                    $paths = explode('/', $v['url']);
                    if(!AdminUser::isPageAuthed($paths[1],strtolower($paths[2])))
                    {
                        $v['hide'] = true;
                        $Lv2hideNum++;
                    }
                }
                if($Lv2hideNum>=$Lv2childNum)
                {
                    $Lv2['hide'] = true;
                }
            }
        }

        //如果没有激活的菜单，则试图从cookie中读取
        $menuActive = array_diff(explode(',', $_COOKIE['menuActive']), array(''));
        if(!$hasActived && !empty($menuActive))
        {
            foreach ($this->menu as $Lv2K => &$Lv2) {
                if($Lv2['child'])
                {
                    foreach ($Lv2['child'] as $vK => &$v) {
                        if($vK==$menuActive[1])
                        {
                            $v['active'] = true;
                            break;
                        }
                    }
                }
                if($Lv2K==$menuActive[0])
                {
                    $Lv2['active'] = true;
                    break;
                }
            }
        }
    }

    /**
     * 获取左侧菜单
     * @return [type] [description]
     */
    public function getLeftMenu()
    {
        $html = '';
        foreach ($this->menu as $key => $value) {
            if(!$value['hide'])
            {
                $list = '';
                foreach ($value['child'] as $key2 => $value2) {
                    if(!$value2['hide'])
                    {
                        $list .= '<li class="'.($value2['active'] ? 'active' : '').'"><a href="'.BASE_URI.$value2['url'].'"><i class="fa fa-angle-right"></i>'.$value2['name'].'</a></li>';
                    }
                }
//                $html .= '<li class="'.($value['active'] ? 'current open' : '').'"><a href="javascript:void(0);"><i class="'.$value['icon'].'"></i>'.$value['name'].'</a>
//                  <ul class="sub-menu">'.$list.'</ul>
//                </li>';
                $html .= '<li class="'.($value['active'] ? 'active' : '').' treeview">
                      <a href="javascript:void(0);">
                        <i class="'.$value['icon'].'"></i> <span>'.$value['name'].'</span>
                        <span class="pull-right-container">
                          <i class="fa fa-angle-left pull-right"></i>
                        </span>
                      </a>
                      <ul class="treeview-menu">
                      '.$list.'
                      </ul>
                    </li>';
            }
        }
        echo $html;
    }
}
