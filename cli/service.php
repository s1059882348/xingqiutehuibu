<?php
$di = new Phalcon\Di\FactoryDefault\Cli();

/**
 * 数据库配置
 */
$di->set('db', function () use ($config) {
    $eventsManager = new Phalcon\Events\Manager();

    $dbclass = 'Phalcon\Db\Adapter\Pdo\\' . $config->dbOnline->adapter;
    $connection = new $dbclass(array(
        "host" => $config->dbOnline->host,
        "port" => $config->dbOnline->port,
        "username" => $config->dbOnline->username,
        "password" => $config->dbOnline->password,
        "dbname" => $config->dbOnline->dbname,
        "charset" => $config->dbOnline->charset
    ));
//    $eventsManager->attach('db', function($event, $connection) {
//        if ($event->getType() == 'beforeQuery') {
//            if($_GET['debug']==1)
//            {
//                echo $connection->getSQLStatement()."\n<br>";
//            }
//        }
//    });

    $connection->setEventsManager($eventsManager);
    return $connection;
}, true);

/**
 * redis
 */
$di->set('redis', function() use ($config){
    if($c = $config['cache']['redis'])
    {
        $redis = new \Redis();
        $redis->pconnect($c['host'], $c['port']);
        $redis->select($c['index'] ?: 0);
        return $redis;
    }
}, true);



//
//$di->set('dispatcher', function () use ($di) {
//    $eventsManager = new EventsManager;
//
//    $dispatcher = new Dispatcher();
//    $dispatcher->setEventsManager($eventsManager);
//
//    return $dispatcher;
//});