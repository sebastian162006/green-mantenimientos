@echo off
chcp 65001 >nul
title Green Mantenimientos - servidor local
cd /d "%~dp0"

where php >nul 2>nul
if errorlevel 1 (
  echo No se encontro PHP. Instalelo con:  winget install PHP.PHP.8.3
  echo Luego cierre y vuelva a abrir esta ventana.
  pause
  exit /b 1
)

if not exist .env (
  echo Creando configuracion local ^(.env^)...
  > .env echo DB_DRIVER=sqlite
  >> .env echo APP_DEBUG=1
)

if not exist storage\green.sqlite (
  echo Preparando la base de datos con datos de demostracion...
  php database\instalar.php
  php database\semilla.php
)

echo.
echo  Green Mantenimientos funcionando en  http://127.0.0.1:8080
echo  Usuarios de prueba ^(clave Demo2026*^):
echo     admin@demo.green.test      administracion
echo     tecnico1@demo.green.test   tecnico
echo     elena.vargas@demo.test     cliente
echo  Para detenerlo cierre esta ventana o presione Ctrl+C.
echo.
start "" http://127.0.0.1:8080
php -S 127.0.0.1:8080 -t public public\index.php
