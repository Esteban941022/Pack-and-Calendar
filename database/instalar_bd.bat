@echo off
REM Crea (o reinicia) la base de datos pack_and_calendar con los datos de demostracion.
REM Uso: doble clic con MySQL encendido en XAMPP.
set MYSQL=C:\xampp\mysql\bin\mysql.exe
if not exist "%MYSQL%" (echo No se encontro %MYSQL% - ajuste la ruta en este archivo & pause & exit /b 1)
echo Creando estructura...
"%MYSQL%" -u root --default-character-set=utf8mb4 < "%~dp001_pack_and_calendar.sql" || goto error
echo Cargando datos de demostracion...
"%MYSQL%" -u root --default-character-set=utf8mb4 < "%~dp002_datos_prueba.sql" || goto error
echo Listo. Abra http://localhost/pack-and-calendar/public/
pause
exit /b 0
:error
echo Ocurrio un error. Verifique que MySQL este encendido en XAMPP y que root no tenga clave (si la tiene agregue -p).
pause
exit /b 1
