<?php
//Descomenta la línea que se corresponde con tu proyecto de 
//trabajo y comenta la línea que carga "db_orig.php".
return require( __DIR__.'/db_orig.php');
//return require( __DIR__.'/db_proyecto_A.php');
//return require( __DIR__.'/db_proyecto_B.php');
//return require( __DIR__.'/db_proyecto_C.php');
//return require( __DIR__.'/db_proyecto_D.php');
?>
<p style="font-size:1.75rem;">
Descomenta la línea que se corresponde con tu proyecto de trabajo en el archivo de configuración de la base de datos y establece el código de proyecto asignado en el mismo.
</p>
<pre style="font-size:1.25rem;">
Archivo: <?php
  //EPSZ-DAW2: La linea comentada equivale a la siguiente, pero no se puede
  //    usar porque aún no está "Yii" iniciado.
  //--  $base= Yii::getAlias('@app');
  $base= dirname( __DIR__);
  //--echo $base;//DEBUG
  $file= str_replace( $base, '', __FILE__);
  echo '@app'.$file;
?>
</pre>
<?php
  throw new Exception( 'Configura la conexión a la BD.');
?>
