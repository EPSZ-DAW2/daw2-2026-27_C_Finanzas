<?php
//EPSZ-DAW2: Adaptación para cargar "vendor" en una ubicación compartida.

declare(strict_types=1);

// comment out the following two lines when deployed to production
defined('YII_DEBUG') or define('YII_DEBUG', true);
defined('YII_ENV') or define('YII_ENV', 'dev');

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

//--$config = require __DIR__ . '/../config/web.php';
$config = require dirname( __DIR__) . '/config/web.php';
//--echo '<pre>'; print_r( $config); echo '</pre>'; die();

(new yii\web\Application($config))->run();

