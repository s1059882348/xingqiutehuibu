<?php

/**
 * Services are globally registered in this file.
 */
use Phalcon\Mvc\Router;
use Phalcon\Mvc\Dispatcher;
use Phalcon\Mvc\View;
use Phalcon\Mvc\Url as UrlResolver;
use Phalcon\DI\FactoryDefault;
use Phalcon\Mvc\View\Engine\Volt as VoltEngine;
use Phalcon\Cache\Frontend\Data as FrontendData;

/**
 * The FactoryDefault Dependency Injector automatically register the right services providing a full stack framework.
 */
$di = new FactoryDefault();

$di->set('dispatcher', function () use ($di) {
    $eventsManager = new Phalcon\Events\Manager();

    $eventsManager->attach('dispatch:beforeException', new ExceptionPlugin());
    $eventsManager->attach('dispatch:beforeDispatch', new AdminSecurityPlugin());
    $eventsManager->attach('dispatch:beforeDispatch', new AppAuthPlugin());
    $eventsManager->attach('dispatch:beforeDispatch', new ApiAuthPlugin());
    // $eventsManager->attach('dispatch:beforeDispatch', new AppVersionPlugin);

    $dispatcher = new Dispatcher();
    $dispatcher->setEventsManager($eventsManager);

    return $dispatcher;
});

/*
 * Registering a router
 */
$di->set('router', function () {
    $router = new Router(false);

    //默认
    $router->add('/:controller/:action/:params', array(
        'controller' => 1,
        'action' => 2,
        'params' => 3,
    ));
    $router->add('/:controller', array(
        'controller' => 1,
    ));

    //后台
    $router->add('/admin/:controller/:action/:params', array(
        'namespace' => 'Controllers\Admin',
        'controller' => 1,
        'action' => 2,
        'params' => 3,
    ));
    $router->add('/admin/:controller', array(
        'namespace' => 'Controllers\Admin',
        'controller' => 1,
    ));
    $router->add('/admin(/?)', array(
        'namespace' => 'Controllers\Admin',
        'controller' => 'index',
        'action' => 'index',
    ));

    //APPAPI
    $router->add('/appapi/:controller/:action/:params', array(
        'namespace' => 'Controllers\Appapi',
        'controller' => 1,
        'action' => 2,
        'params' => 3,
    ));
    $router->add('/appapi/:controller', array(
        'namespace' => 'Controllers\Appapi',
        'controller' => 1,
    ));
    $router->add('/appapi/v{version:([1-9]+)}/:controller/:action/:params', array(
        'namespace' => 'Controllers\Appapi',
        'version' => 1,
        'controller' => 2,
        'action' => 3,
        'params' => 4,
    ));
    //Oauth
    $router->add('/oauth/:controller/:action/:params', array(
        'namespace' => 'Controllers\Oauth',
        'controller' => 1,
        'action' => 2,
        'params' => 3,
    ));
    $router->add('/oauth/:controller', array(
        'namespace' => 'Controllers\Oauth',
        'controller' => 1,
    ));
    //Violate
    $router->add('/violate/:controller/:action/:params', array(
        'namespace' => 'Controllers\Violate',
        'controller' => 1,
        'action' => 2,
        'params' => 3,
    ));
//    $router->add('/oauth/:controller', array(
//        'namespace' => 'Controllers\Violate',
//        'controller' => 1,
//    ));

    //OPENAPI
    $router->add('/openapi/:controller/:action/:params', array(
        'namespace' => 'Controllers\Openapi',
        'controller' => 1,
        'action' => 2,
        'params' => 3,
    ));
    $router->add('/openapi/:controller', array(
        'namespace' => 'Controllers\Openapi',
        'controller' => 1,
    ));
    $router->add('/openapi/v{version:([1-9]+)}/:controller/:action/:params', array(
        'namespace' => 'Controllers\Openapi',
        'version' => 1,
        'controller' => 2,
        'action' => 3,
        'params' => 4,
    ));

    //web
    $router->add('/web/:controller/:action/:params', array(
        'namespace' => 'Controllers\Web',
        'controller' => 1,
        'action' => 2,
        'params' => 3,
    ));
    $router->add('/web/:controller', array(
        'namespace' => 'Controllers\Web',
        'controller' => 1,
    ));
    $router->add('/web/:controller/:action/:int', array(
        'namespace' => 'Controllers\Web',
        'controller' => 1,
        'action' => 2,
        'cid' => 3,
    ));
    $router->add('/web/:controller/:action/:int/:int', array(
        'namespace' => 'Controllers\Web',
        'controller' => 1,
        'action' => 2,
        'cid' => 3,
        'cate' => 4,
    ));

    //webAPI
    $router->add('/webapi/:controller/:action/:params', array(
        'namespace' => 'Controllers\Webapi',
        'controller' => 1,
        'action' => 2,
        'params' => 3,
    ));
    $router->add('/webapi/:controller', array(
        'namespace' => 'Controllers\Webapi',
        'controller' => 1,
     ));

    return $router;
}, true);

/*
 * The URL component is used to generate all kind of urls in the application
 */
$di->set('url', function () {
    $url = new UrlResolver();
    $url->setBaseUri(BASE_URI);

    return $url;
}, true);

/*
 * 数据库配置
 */
$di->set('db', function () use ($config) {
    $eventsManager = new Phalcon\Events\Manager();

    $dbclass = 'Phalcon\Db\Adapter\Pdo\\'.$config->dbOnline->adapter;
    $connection = new $dbclass(array(
        'host' => $config->dbOnline->host,
        'port' => $config->dbOnline->port,
        'username' => $config->dbOnline->username,
        'password' => $config->dbOnline->password,
        'dbname' => $config->dbOnline->dbname,
        'charset' => $config->dbOnline->charset,
    ));
    $eventsManager->attach('db', function ($event, $connection) {
        if ($event->getType() == 'beforeQuery') {
            if ($_GET['debug'] == 1) {
                echo $connection->getSQLStatement()."\n<br>";
            }
        }
    });

    $connection->setEventsManager($eventsManager);

    return $connection;
}, true);

/*
 * Register the flash service with custom CSS classes
 */
$di['flash'] = function () {
    return new \Phalcon\Flash\Session();
};

/*
 * Setting up the view component
 */
$di->set('view', function () use ($config) {
    $view = new View();
    $view->setViewsDir(APP_PATH.$config->application->viewsDir);
    $view->registerEngines(array(
        '.html' => 'volt',
    ));

    return $view;
}, true);

$di->set('volt', function ($view, $di) use ($config) {
    $volt = new VoltEngine($view, $di);
    $volt->setOptions(array(
        'compiledPath' => $config->application->cacheDir,
        'compileAlways' => true,
    ));
    //加载volt扩展
    include 'voltExtend.php';

    return $volt;
}, true);

$di->set('elements', function () {
    return new Elements();
}, true);

/*
 * 权限控制
 */
$di->set('acl', function () {
    return include 'acl.php';
}, true);

/*
 * 数据缓存
 */
$di->set('cache', function () use ($config) {
    if ($c = $config['cache']['redis']) {
        $frontCache = new \Phalcon\Cache\Frontend\Data(array(
            'lifetime' => 3600 * 24 * 2,
        ));
        //使用redis，需要redis扩展；
        $option = array(
            'host' => $c['host'],
            'port' => $c['port'],
            'persistent' => $c['persistent'],
         );
        if ($c['auth']) {
            $option['auth'] = $c['auth'];
        }

        return new \Phalcon\Cache\Backend\Redis($frontCache, $option);
    }
}, true);

$di->setShared('session', function () {
    $session = new Phalcon\Session\Adapter\Files();
    $session->start();

    return $session;
});

$di->set('modelsManager', function () {
    return new Phalcon\Mvc\Model\Manager();
});

// Set the models cache service
$di->set(
    'modelsCache',
    function () use ($config) {
        if ($c = $config['cache']['redis']) {
            $frontCache = new FrontendData(array(
                'lifetime' => 3600 * 24,
            ));
            //使用redis，需要redis扩展；
            $option = array(
                'host' => $c['host'],
                'port' => $c['port'],
                'persistent' => $c['persistent'],
            );
            if ($c['auth']) {
                $option['auth'] = $c['auth'];
            }

            return new \Phalcon\Cache\Backend\Redis($frontCache, $option);
        }
    }
);

$di->setShared('config', function () use ($config) {
    return $config;
});
