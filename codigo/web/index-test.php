<?php

declare(strict_types=1);

// NOTE: Make sure this file is not accessible when deployed to production
if (!in_array(@$_SERVER['REMOTE_ADDR'], ['127.0.0.1', '::1'])) {
    die('You are not allowed to access this file.');
}

defined('YII_DEBUG') or define('YII_DEBUG', true);
defined('YII_ENV') or define('YII_ENV', 'test');

//--require __DIR__ . '/../vendor/autoload.php';
//--require __DIR__ . '/../vendor/yiisoft/yii2/Yii.php';
$base= dirname( dirname( __DIR__)).'/librerias/vendor';
defined('YII_VENDOR') or define('YII_VENDOR', $base);
$requires= [ 
    [ YII_VENDOR, 'autoload.php']
  , [ YII_VENDOR, 'yiisoft', 'yii2', 'Yii.php']
];
foreach( $requires as $path) {
  $path= implode( DIRECTORY_SEPARATOR, $path);
  //print_r($path); echo '<br>';
  require $path;
}

$c3 = dirname(__DIR__) . '/c3.php';

if (file_exists($c3)) {
    require_once $c3;
}

//--$config = require __DIR__ . '/../config/web.php';
$config = require dirname( __DIR__) . '/config/web.php';
//--echo '<pre>'; print_r( $config); echo '</pre>'; die();

(new yii\web\Application($config))->run();
