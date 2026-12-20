<?php

$params = require __DIR__ . '/params.php';
$db = require __DIR__ . '/db.php';

// Clave secreta de las cookies: cada equipo usa la suya en config/clave-cookies.php
// (ese archivo NO se sube a GitHub). Si no existe se intenta crear; si no se puede, se usa la antigua.
$ficheroClave = __DIR__ . '/clave-cookies.php';
if (!is_file($ficheroClave) && is_writable(__DIR__)) {
    $temporal = $ficheroClave . '.' . bin2hex(random_bytes(4));
    if (@file_put_contents($temporal, "<?php\nreturn '" . bin2hex(random_bytes(32)) . "';\n") !== false) {
        @rename($temporal, $ficheroClave);
    }
}
$claveCookies = is_file($ficheroClave) ? (string) require $ficheroClave : 'EPSZ_DAW2_2026-27';

$config = [
    'id' => 'basic',
    'name' => 'Control de Finanzas',
    'basePath' => dirname(__DIR__),
    'sourceLanguage' => 'es',//EPSZ-DAW2: Lenguaje de los lenguajes de la aplicación.
    'language' => 'es',//EPSZ-DAW2: Lenguaje de salida de la aplicación. Se puede configurar en ejecución.

    // C1 - T04: Zona horaria común de la aplicación.
    'timeZone' => 'Europe/Madrid',

    'vendorPath' => YII_VENDOR,//EPSZ-DAW2: Se define en la entrada "index.php".
    'bootstrap' => ['log'],
    'container' => [
        'singletons' => [
            \yii\mail\MailerInterface::class => [
                'class' => \yii\symfonymailer\Mailer::class,
                // send all mails to a file by default.
                'useFileTransport' => true,
                'viewPath' => '@app/mail',
            ],
        ],
        'definitions' => [
            //EPSZ-DAW2: Hacer que el DI sustituya los LinkPager base por el de BS5.
            \yii\widgets\LinkPager::class => \yii\bootstrap5\LinkPager::class,
        ],
    ],
    'aliases' => [
        //EPSZ-DAW2: Reconocer y aplicar el uso de alias:
        //--> https://www.yiiframework.com/doc/guide/2.0/en/concept-aliases#predefined-aliases
        '@bower' => '@vendor/bower-asset',
        '@npm'   => '@vendor/npm-asset',
    ],
    'components' => [

        // C1 - T04: Configuración regional centralizada.
        // Unifica fechas, horas, números y formatos monetarios.
        // EUR es la divisa predeterminada, no sustituye la de los grupos.
        'formatter' => [
            'class' => \yii\i18n\Formatter::class,
            'locale' => 'es-ES',
            // C1 - T04: Los valores DATETIME se interpretan en hora local.
            // Evita aplicar un desplazamiento horario adicional.
            'defaultTimeZone' => 'Europe/Madrid',
            'timeZone' => 'Europe/Madrid',
            'dateFormat' => 'php:d/m/Y',
            'datetimeFormat' => 'php:d/m/Y H:i',
            'timeFormat' => 'php:H:i',
            'decimalSeparator' => ',',
            'thousandSeparator' => '.',
            'currencyCode' => 'EUR',
        ],

        'request' => [
            // !!! insert a secret key in the following (if it is empty) - this is required by cookie validation
            'cookieValidationKey' => $claveCookies,
        ],
        'cache' => [
            'class' => \yii\caching\FileCache::class,
        ],

        'user' => [
            //--'identityClass' => \app\models\User::class,
            'identityClass' => \app\models\Usuario::class,
            'enableAutoLogin' => true,
        ],
        'authManager' => [
            'class' => \yii\rbac\DbManager::class,
        ],

        'errorHandler' => [
            'errorAction' => 'site/error',
        ],
        'mailer' => \yii\mail\MailerInterface::class,
        'log' => [
            'traceLevel' => YII_DEBUG ? 3 : 0,
            'targets' => [
                [
                    'class' => \yii\log\FileTarget::class,
                    'levels' => ['error', 'warning'],
                ],
            ],
        ],
        'db' => $db,
        /*
        'urlManager' => [
            'enablePrettyUrl' => true,
            'showScriptName' => false,
            'rules' => [
            ],
        ],
        */
    ],
    'params' => $params,
];

if (YII_ENV_DEV) {
    // configuration adjustments for 'dev' environment
    $config['bootstrap'][] = 'debug';
    $config['modules']['debug'] = [
        'class' => \yii\debug\Module::class,
        // uncomment the following to add your IP if you are not connecting from localhost.
        //'allowedIPs' => ['127.0.0.1', '::1'],
    ];

    $config['bootstrap'][] = 'gii';
    $config['modules']['gii'] = [
        'class' => \yii\gii\Module::class,
        // uncomment the following to add your IP if you are not connecting from localhost.
        //'allowedIPs' => ['127.0.0.1', '::1'],
    ];
}

return $config;
