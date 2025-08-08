<?php

//菜单配置
return array(
    array(
        'name' => '首页',
        'icon' => 'fa fa-list-alt',
        'child' => array(
            array(
                'name' => '首页',
                'url' => 'admin/shop/home',
            ),
        ),
    ),
    array(
        'name' => '商家管理',
        'icon' => 'fa fa-list-alt',
        'child' => array(
            array(
                'name' => '商家列表',
                'url' => 'admin/shop/index',
            ),
            array(
                'name' => '商家活动',
                'url' => 'admin/shop/activity',
            ),
            array(
                'name' => '商家分类',
                'url' => 'admin/shop/category',
            ),
        ),
    ),
    array(
        'name' => '订单管理',
        'icon' => 'fa fa-list-alt',
        'child' => array(
            array(
                'name' => '订单列表',
                'url' => 'admin/order/index',
            ),
        ),
    ),
    array(
        'name' => '会员管理',
        'icon' => 'fa fa-list-alt',
        'child' => array(
            array(
                'name' => '会员列表',
                'url' => 'admin/member/index',
            ),
        ),
    ),
    array(
        'name' => '付费会员管理',
        'icon' => 'fa fa-list-alt',
        'child' => array(
            array(
                'name' => '付费会员列表',
                'url' => 'admin/member/vip',
            ),
            array(
                'name' => '付费会员配置',
                'url' => 'admin/setting/ship',
            ),
            array(
                'name' => '付费周期',
                'url' => 'admin/member/ship',
            ),
        ),
    ),
    array(
        'name' => '分销管理',
        'icon' => 'fa fa-list-alt',
        'child' => array(
            array(
                'name' => '分销规则配置',
                'url' => 'admin/setting/distribution',
            ),
            array(
                'name' => '分销员列表',
                'url' => 'admin/member/distribution',
            ),
        ),
    ),
    array(
        'name' => '提现管理',
        'icon' => 'fa fa-list-alt',
        'child' => array(
            array(
                'name' => '提现规则配置',
                'url' => 'admin/setting/withdraw',
            ),
            array(
                'name' => '提现申请列表',
                'url' => 'admin/withdraw/index',
            ),
        ),
    ),
    array(
        'name' => '资源位管理',
        'icon' => 'fa fa-list-alt',
        'child' => array(
            array(
                'name' => 'banner图',
                'url' => 'admin/banner/index',
            ),
            array(
                'name' => '示例图片配置',
                'url' => 'admin/setting/image',
            ),
            array(
                'name' => '优惠流程配置',
                'url' => 'admin/setting/process',
            ),
            array(
                'name' => '分享信息配置',
                'url' => 'admin/setting/share',
            ),
        ),
    ),
    array(
        'name' => '平台配置',
        'icon' => 'fa fa-list-alt',
        'child' => array(
            array(
                'name' => '平台配置',
                'url' => 'admin/setting/terrace',
            ),
            array(
                'name' => '微信支付配置',
                'url' => 'admin/setting/wechat',
            ),
            array(
                'name' => '小程序配置',
                'url' => 'admin/setting/applet',
            ),
        ),
    ),
    array(
        'name' => '帐号管理',
        'icon' => 'fa fa-user',
        'child' => array(
            array(
                'name' => '管理员',
                'url' => 'admin/adminuser/index',
            ),
            array(
                'name' => '角色管理',
                'url' => 'admin/adminuser/group',
            ),
            array(
                'name' => '权限管理',
                'url' => 'admin/aclresource/index',
            ),
            array(
                'name' => '修改资料',
                'url' => 'admin/adminuser/password',
            ),
            array(
                'name' => '系统配置',
                'url' => 'admin/setting/system',
            ),
        ),
    ),
    array(
        'name' => '日志管理',
        'icon' => 'fa fa-list-alt',
        'child' => array(
            array(
                'name' => '日志列表',
                'url' => 'admin/adminlog/index',
            ),
        ),
    ),



);
