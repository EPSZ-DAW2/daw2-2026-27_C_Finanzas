<?php
use yii\helpers\Html;
use yii\helpers\Url;
use yii\web\JsExpression;

/* @var $this yii\web\View */

$this->title = 'Test de funcionamiento de extensiones.';
?>
<div class="site-index">

  <div class="row my-3">
<?php
    $idGrupoProgreso= 'progresoGrupo';
    $idProgreso= 'progresoBarra';
    $etiqueta= 'Test';
    echo yii\bootstrap5\Progress::widget([
      'id'=>$idGrupoProgreso,
      'percent' => 0,
      'label' => $etiqueta,
      'options' => ['class'=>'bg-light' ],
      'barOptions' => [ 'id' => $idProgreso, 'aria-label'=>$etiqueta],
    ]);
    $script= 'setInterval(function(){'
        .'var elem= $("#'.$idProgreso.'");'
        .'var lbl= elem.attr("aria-label");'
        .'var min= parseInt( elem.attr("aria-valuemin"));'
        .'var max= parseInt( elem.attr("aria-valuemax"));'
        .'var now= parseInt( elem.attr("aria-valuenow"));'
        .'now+=5; if (now > max) now= min;'
        //.'console.log("lbl= "+lbl+", min= "+min+", max= "+max+", now= "+now+", bg= "+bg_new);'
        .'var clases=["bg-success","bg-info","bg-warning","bg-danger"];'
        .'var bg_now= ""; for(i=0; i<clases.length; i++){ if (elem.hasClass(clases[i])) { bg_now=clases[i]; break;}}'
        .'var bg_new= clases[ Math.floor(now / ((max-min+1)/clases.length)) ];'
        //.'console.log("bg_now= "+bg_now+", bg_new= "+bg_new+", i= "+i+", now= "+now);'
        .'elem.attr("aria-valuenow",now).width(now+"%").text(lbl+" "+now+"%");'
        .'if (bg_now != bg_new){ elem.removeClass(bg_now).addClass(bg_new);}'
      .'}, 1000);';
    $this->registerJs( $script, $this::POS_READY, 'script_'.$idGrupoProgreso);
?>
  </div>
  
  <div class="row my-3">
    <div class="col-4">
      Selectores de Fecha con JUI:
    </div>
    <div class="col-4">
<?php
  echo Html::label( 'Fecha Inicial:', 'selFechaIni', ['class'=>'me-3']);
  echo yii\jui\DatePicker::widget(['id'=>'selFechaIni', 'name' => 'fechaIni']); 
?>
    </div>
    <div class="col-4">
<?php
  echo Html::label( 'Fecha Final:', 'selFechaFin', ['class'=>'me-3']);
  echo yii\jui\DatePicker::widget(['id'=>'selFechaFin', 'name' => 'fechaFin']); 
?>
    </div>
  </div>
  
  <div class="row my-3">
    <div class="col-6 bg-warning">
<?php 
  echo Html::label( 'Elegir un lenguaje que te guste:', 'buscaLenguaje', ['class'=>'me-3']);
  echo yii\jui\Autocomplete::widget([
      //Si el componente esta relacionado con un modelo, indicarlo con su atributo,
      //sino, indicar nombre y valor, y opcionalmente el identificador.
      'id' => 'buscaLenguaje',
      'model' => null, 
      'attribute' => null,
      //'name' => 'txtLenguaje',//Comentar el nombre si no queremos guardar aqui lo seleccionado.
      'value' => '',
      'clientOptions' => [
          'source' => Url::toRoute( 'test/buscar-lenguaje'),//envia "term" como busqueda
          'select' =>  new JsExpression( 'function(ev,ui){'
              //--.'console.log(ui);'
              .'var msg="Seleccionado: ID= "+ui.item.id+", LABEL= "+ui.item.label + ", VALUE= "+ui.item.value;'
              //--.'alert(msg);'
              .'$("<div>").text(msg).prependTo("#log");'
              .'$("#log").scrollTop(0);'
            .'}'),
          'classes'=>'',
          'delay'=>250,
          'minLength' => 1,
          
      ],
      'options' => [
      ],
  ]); 
?>
    </div>
    <div class="col-6 bg-light">
      <div id="log" class=""></div>
    </div>
  </div>
  
  
  <div class="row my-3">
    <div class="col-6 bg-info border rounded p-4">
<?php
  //----------
  //Botón de apertura del diálogo modal con JUI usando "BS5"... ;-)
  $idBotonJui= 'btnOpenJui';
  $idVentanaJui= 'winModalJui';
  
  echo yii\bootstrap5\Button::widget([
    'id' => $idBotonJui,
    'label' => 'Diálogo Modal (JUI)',
    'options' => ['class' => 'btn btn-primary btn-lg'],
  ]);
  
  //Registrar el JS para los eventos de apertura del diálogo.
  $script= '$("#'.$idBotonJui.'").on("click",function(){'
      .'$("#'.$idVentanaJui.'").dialog("open");'
    .'})'
    ;
  $this->registerJs( $script, $this::POS_READY, 'script_'.$idBotonJui);
  
  //----------
  //Inicio del diálogo, configuración de propiedades y comportamientos.
  yii\jui\Dialog::begin([
    'id' => $idVentanaJui,
    'clientOptions' => [
      'modal' => true,
      'autoOpen' => false,
      'width' => '50%',
      'title' => 'Ejemplo de ventana modal con JUI',
      'buttons' => [
        'Aceptar' => new \yii\web\JsExpression('function() { $(this).dialog("close"); }'),
        'Cancelar' => new \yii\web\JsExpression('function() { $(this).dialog("close"); }'),
      ],
    ],
  ]);
  //----------
  //Inicio del diálogo, configuración de propiedades y comportamientos.
  $lineaIni= __LINE__ + 2;
?>
El contenido del diálogo modal va aquí...
<pre style="font-size:1.25rem;">
Archivo: <?php
  //EPSZ-DAW2: La linea comentada equivale a la siguiente, pero no se puede
  //    usar porque aún no está "Yii" iniciado.
  $base= Yii::getAlias('@app');
  //echo $base.PHP_EOL;//DEBUG
  $file= str_replace( $base, '', __FILE__);
  echo '@app'.$file.PHP_EOL;
  $lineaFin= __LINE__ + 3;
  echo sprintf('Líneas: [%s-%s]'.PHP_EOL,$lineaIni,$lineaFin);
?>
</pre>
<?php
  //----------
  //Cierre del diálogo.
  yii\jui\Dialog::end();
?>
    </div>
    <div class="col-6 bg-info border rounded p-4">
<?php
  //----------
  //Botón de apertura del diálogo modal con JUI usando "BS5"... ;-)
  $idBotonBS= 'btnOpenBS';
  $idVentanaBS= 'winModalBS';
  /*---*/
  echo yii\bootstrap5\Button::widget([
    'id' => $idBotonBS,
    'label' => 'Ventana Modal (BS5)',
    'options' => [ 'class' => 'btn btn-success btn-lg',
      'data'=> [ 'bs-toggle'=>'modal', 'bs-target' => '#'.$idVentanaBS ]
    ],
  ]);
  //---*/
  //----------
  //Inicio del diálogo, configuración de propiedades y comportamientos.
  yii\bootstrap5\Modal::begin([
    'id' => $idVentanaBS,
    'title' => 'Ejemplo de ventana modal con BS5',
    /*---*x/
    'toggleButton' => [
        'label' => 'Open modal',
        'class' => 'btn btn-primary',
    ],
    //---*/
    'centerVertical' => true,
    'scrollable' => true,
    'options' => [
      'data'=> [
        'bs-backdrop' => 'static', //No cerrar con click en el fondo.
        //'bs-keyboard' => 'false', //No cerrar con tecla "ESCAPE"
      ]
    ],
    'headerOptions' => [ 'class'=> 'bg-primary bg-gradient' ],
    //'bodyOptions' => [],
    'footerOptions' => [ 'class'=> 'bg-light' ],
    'footer' => (''
      .yii\bootstrap5\Button::widget([
        'id' => $idBotonBS,
        'label' => 'Aceptar',
        'options' => [ 'class' => 'btn btn-primary',
          //En una situación real no debería cerrarse sin más usando la 
          //línea siguiente, habría alguna acción con Javascript.
          'data'=> [ 'bs-dismiss'=>'modal']
        ],
      ])
      .yii\bootstrap5\Button::widget([
        'id' => $idBotonBS,
        'label' => 'Cancelar',
        'options' => [ 'class' => 'btn btn-secondary',
          'data'=> [ 'bs-dismiss'=>'modal']
        ],
      ])
    ),//footer
    
  ]);
  //----------
  //Inicio de la ventana, configuración de propiedades y comportamientos.
  $lineaIni= __LINE__ + 2;
?>
El contenido de la ventana va aquí...
<pre style="font-size:1.25rem;">
Archivo: <?php
  //EPSZ-DAW2: La linea comentada equivale a la siguiente, pero no se puede
  //    usar porque aún no está "Yii" iniciado.
  $base= Yii::getAlias('@app');
  //echo $base.PHP_EOL;//DEBUG
  $file= str_replace( $base, '', __FILE__);
  echo '@app'.$file.PHP_EOL;
  $lineaFin= __LINE__ + 3;
  echo sprintf('Líneas: [%s-%s]'.PHP_EOL,$lineaIni,$lineaFin);
?>
</pre>
<?php
  //----------
  //Cierre del diálogo.
  yii\bootstrap5\Modal::end();
?>

    </div>
  </div>
  
</div>
