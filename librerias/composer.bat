@echo off
@rem ----------------------------------------------------------------------
@rem Simplificar la ejecución de "php composer" teniendo el "php.exe" en 
@rem la ruta indicada o en el PATH del sistema. Descomentar, crear nueva o 
@rem adaptar la línea según tu equipo de desarrollo.
@rem ----------------------------------------------------------------------
@rem set PHP_PATH=
set PHP_PATH=c:\xampp\php\
@rem set PHP_PATH=c:\zProgramas\php\8_3_36_x64\
%PHP_PATH%php.exe .\composer\composer.phar %*