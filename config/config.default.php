<?php

return new \Phalcon\Config([
    'dbOnline' => [
        'adapter' => 'Mysql',
        'host' => '116.62.38.39',
        'port' => '3306',
        'username' => 'root',
        'password' => 'cKghNc7vO0A57qFz',
        'dbname' => 'xmdengji',
        'charset' => 'utf8mb4',
    ],

    'application' => [
        'controllersDir' => 'app/controllers/',
        'modelsDir' => 'app/models/',
        'viewsDir' => 'app/views/',
        'pluginsDir' => 'app/plugins/',
        'libraryDir' => 'app/library/',
        'uploadDir' => $_SERVER['XM_UPLOADDIR'] ?: 'uploadfiles/', //文件上传的路径（相对路径，以public为基），由于可能要递归创建目录，所以需要最大权限
        'baseUri' => $_SERVER['XM_BASEURI'] ?: '/', //url的前缀
        'cacheDir' => $_SERVER['XM_CACHEDIR'] ?: APP_PATH.'cache/', //模板编译写入的目录（绝对路径）
    ],

    'cache' => [
        'redis' => array(
            'host' => '127.0.0.1', //指向本机时不能使用localhost，否则phpredis扩展将耗费长达1s时间建立连接
            'port' => 6379,
            'index' => 1, //数据库，0表示第一个数据库，可选
            'persistent' => true, //保持长连接, 可选
            'prefix' => 'xmdengji', //key前缀，可选
            'auth' => null,
        ),
    ],

    'pageCache' => [
        //'web' => 100,   //页面缓存模块与缓存时间，单位：秒
        //'appapi' => 100,
        //'admin' => 100,
    ],

    //客户端的appkey和appSecret，以后可以考虑将此值配置到数据库中
    'app' => [
        //ios开发用
        'test' => [
            'appSecret' => '',
        ],
    ],

    'appTestMode' => true, //客户端测试模式，在测试模式下，鉴权无效，并且会在header中返回鉴权过程的关键数据
    'platform' => [//第三方平台的配置
    ],

    'adminUserDefaultPassword' => '123qwe', //管理员默认密码
    'isApplog' => false, //是否记录applog
    'text'=>'请确认您是否授权我们从微信获取您的电话号码，我们将对您的信息严格保密，仅用于疫情期间的特殊情况联系与通知。'
]);
