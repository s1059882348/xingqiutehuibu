<?php

try {

//    $sapi_type = php_sapi_name();
//    if (strpos($sapi_type, 'cli') === false) {
//        exit;
//    }


//    define('APP_PATH', '/data/wwwroot/xinmem2.0/');
    define('APP_PATH', realpath(__DIR__.'/../').'/');
//    var_dump(APP_PATH);


    //config
    $config = require __DIR__ . '/../config/config.php';
    //di
    require __DIR__ . '/../cli/service.php'; //好像必须用这个，用config下的报错

    //loader
    require __DIR__ . '/../config/loader.php';

    $loader = new \Phalcon\Loader();
//    var_dump(APP_PATH);exit;
    $loader->registerDirs(array(__DIR__. '/../cli/tasks'));
    $loader->register();

    // 创建console应用
    $console = new Phalcon\Cli\Console();

    $di->set('console', $console, true);

    $console->setDI($di);

    /**
     * 处理console应用参数
     */
    $arguments = array();
    foreach ($argv as $k => $arg) {
        if ($k == 1) {
            $arguments['task'] = $arg;
        } elseif ($k == 2) {
            $arguments['action'] = $arg;
        } elseif ($k >= 3) {
            $arguments['params'][] = $arg;
        }
    }

    // 定义全局的参数， 设定当前任务及动作
    define('CURRENT_TASK',   (isset($argv[1]) ? $argv[1] : null));
    define('CURRENT_ACTION', (isset($argv[2]) ? $argv[2] : null));

    // 处理参数
    $console->handle($arguments);
} catch (\Phalcon\Exception $e) {
    echo $e->getMessage();
    exit(255);
}