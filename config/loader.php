<?php

$loader = new \Phalcon\Loader();

/*
 * We're a registering a set of directories taken from the configuration file
 */
$loader->registerDirs(
    array(
        APP_PATH.$config->application->controllersDir,
        APP_PATH.$config->application->pluginsDir,
        APP_PATH.$config->application->libraryDir,
        APP_PATH.$config->application->libraryDir.'/notification',
        APP_PATH.$config->application->libraryDir.'/page',
        APP_PATH.$config->application->libraryDir.'/Excel',
        //图形验证码
        /*
         * @author 李攀
         */
        APP_PATH.$config->application->libraryDir.'/Verify',
        APP_PATH.$config->application->modelsDir,
        APP_PATH.$config->application->modelsDir.'/db',
    )
)->registerNamespaces(array(
    'Controllers\Appapi' => APP_PATH.$config->application->controllersDir.'/appapi',
    'Controllers\Admin' => APP_PATH.$config->application->controllersDir.'/admin',
    'Controllers\Web' => APP_PATH.$config->application->controllersDir.'/web',
    'Controllers\Oauth' => APP_PATH.$config->application->controllersDir.'/oauth',
))->register();
