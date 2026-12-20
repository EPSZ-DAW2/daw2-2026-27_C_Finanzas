# Programación de los avisos preventivos de vencimientos

Componente C4 - Control de Finanzas (Sprint 1, T16b)

## Qué hace el comando

`yii vencimiento/avisos` busca los vencimientos pendientes cuyo plazo de aviso
ya ha comenzado. Envía un aviso de clase V al titular operativo o a los miembros
activos del grupo, según corresponda. Usa los métodos comunes de C1 para
determinar los destinatarios y comprueba la existencia de un aviso para el mismo
vencimiento y destinatario antes de crearlo.

La aplicación ya proporciona este comando. Para ejecutarlo diariamente sin
intervención manual, el administrador del entorno debe programarlo.

## Requisitos

- PHP CLI compatible con las dependencias del proyecto.
- Dependencias Composer instaladas en `librerias/vendor`.
- Base de datos local o del entorno correspondiente disponible y configurada.
- Permisos suficientes de lectura y escritura para la cuenta que ejecuta PHP.
- El servidor de base de datos debe estar iniciado a la hora programada.

No es necesario abrir el navegador ni mantener una sesión web iniciada.

## Windows (XAMPP)

### 1. Comprobar la ejecución manual

Abrir CMD y ejecutar, adaptando las rutas a la instalación:

```cmd
cd /d C:\xampp\htdocs\daw2-2026-27_C_Finanzas\codigo
C:\xampp\php\php.exe yii vencimiento/avisos
```

La consola muestra `Avisos creados: N`. Si vuelve a ejecutarse sin cambios en
los vencimientos, destinatarios o avisos, no debe crear los mismos avisos de nuevo.

### 2. Crear la tarea diaria

1. Abrir **Programador de tareas** desde el menú Inicio.
2. Elegir **Crear tarea básica** y ponerle el nombre
   `Control de Finanzas - Avisos de vencimientos`.
3. Elegir un desencadenador diario, por ejemplo a las 08:00.
4. Seleccionar la acción **Iniciar un programa**.
5. Introducir los siguientes campos (ajustar las rutas si fuera necesario):

   | Campo | Valor de ejemplo |
   | --- | --- |
   | Programa o script | `C:\xampp\php\php.exe` |
   | Agregar argumentos | `yii vencimiento/avisos` |
   | Iniciar en | `C:\xampp\htdocs\daw2-2026-27_C_Finanzas\codigo` |

6. Finalizar. Revisar las propiedades de la tarea; utilizar una cuenta con los
   permisos suficientes, sin privilegios de administrador innecesarios.
7. Si la máquina lo permite, configurar que no se inicie una segunda instancia
   cuando la tarea ya esté ejecutándose y que se ejecute lo antes posible si se
   omitió la hora programada.
8. Pulsar con el botón derecho sobre la tarea y elegir **Ejecutar**. Consultar
   el resultado y verificar los avisos en la aplicación.

En XAMPP, comprobar que el servicio MySQL/MariaDB esté disponible durante la
ejecución. Si el ordenador está apagado o la base de datos no está iniciada,
los avisos no se generan en ese momento.

## Linux (cron)

Adaptar `/ruta/al/proyecto` y la ruta de PHP a la instalación real. Comprobar
primero el comando desde una terminal:

```bash
cd /ruta/al/proyecto/codigo
/usr/bin/php yii vencimiento/avisos
```

Editar el crontab de la cuenta encargada del servicio:

```bash
crontab -e
```

Ejemplo para ejecutarlo a las 08:00 todos los días:

```cron
0 8 * * * cd /ruta/al/proyecto/codigo && /usr/bin/php yii vencimiento/avisos
```

La hora depende de la configuración horaria del sistema donde se ejecuta cron.
Si se necesita registrar la salida, redirigirla a un fichero de log privado,
fuera del directorio público web y con permisos de escritura apropiados.

## Pruebas de verificación

- Crear un vencimiento de prueba pendiente que ya esté dentro del plazo de
  aviso. Ejecutar el comando y comprobar que el destinatario ve el aviso.
- Ejecutarlo nuevamente sin cambiar los datos: el mismo aviso no se duplica.
- Crear un vencimiento fuera del plazo de aviso: no debe generar el aviso aún.
- Comprobar un vencimiento de grupo: los avisos deben limitarse a sus miembros
  activos autorizados.
- Comprobar el resultado de la tarea programada tras ejecutarla manualmente y
  al llegar la primera hora programada.

Esta guía documenta la configuración; no instala ni activa una tarea programada
en los equipos de los usuarios ni en el servidor.

## Limpieza automática de avisos leídos

El comando `yii aviso/purgar [dias]` borra los avisos leídos más antiguos que los días de retención (parámetro `dias_retencion_avisos`, 30 por defecto). Conserva las consultas sin aceptar, los avisos de vencimientos pendientes y las alertas de presupuestos del periodo actual.

### Windows (XAMPP)

```
cd C:\xampp\htdocs\daw2-2026-27_C_Finanzas\codigo
C:\xampp\php\php.exe yii aviso/purgar
```

En el Programador de tareas se crea una tarea semanal con el programa `C:\xampp\php\php.exe`, los argumentos `yii aviso/purgar` y la carpeta `codigo` del proyecto.

### Linux (cron)

```
0 3 * * 1 cd /ruta/al/proyecto/codigo && /usr/bin/php yii aviso/purgar
```
