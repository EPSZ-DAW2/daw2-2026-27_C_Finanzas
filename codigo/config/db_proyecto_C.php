<?php
//Configuración de conexión a la BD para el Equipo C.
//*** Sustituir las "xxxxx" de "daw2_2627_C_xxxxx" por la abreviatura o el
//código de proyecto que vas a desarrollar y que debe haber sido 
//proporcionado por el profesor.

return [
    'class' => 'yii\db\Connection',
    'dsn' => 'mysql:host=localhost;dbname=daw2_2627_C_finanzas',
    'username' => 'root',
    'password' => '',
   'charset' => 'utf8mb4',

    // Schema cache options (for production environment)
    //'enableSchemaCache' => true,
    //'schemaCacheDuration' => 60,
    //'schemaCache' => 'cache',
];
