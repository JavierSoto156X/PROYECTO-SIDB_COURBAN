# PROYECTO_CC - versión limpia

Esta carpeta contiene la versión limpia del sistema **SIDB_CC / Courban** con los módulos nuevos de:

- Listados IT
- Importación de Listados IT desde Excel
- Fichas Técnicas importadas desde Excel
- CRUD de fichas técnicas y equipos importados

## Qué se eliminó de la versión original

Se retiraron elementos que causaban conflictos o no eran necesarios para ejecutar el sistema:

- Carpetas `.git` internas.
- Carpeta duplicada `PROYECTO_CC/PROYECTO_CC`.
- Carpetas antiguas de raíz como `PHP`, `HTML`, `AdminLTE-master` duplicadas.
- Archivos ZIP de plantillas ya descomprimidas.
- Archivos Excel cargados de prueba en `uploads/importaciones_it` y `PHP/uploads_fichas`.
- Carpetas `__MACOSX` y archivos temporales de macOS.

## Qué se conservó

Se conservó lo necesario para que el proyecto funcione localmente:

- `PROYECTO-CC-COURBAN/PHP`
- `PROYECTO-CC-COURBAN/vendor` para PhpSpreadsheet
- `PROYECTO-CC-COURBAN/libs` para Dompdf
- `PROYECTO-CC-COURBAN/AdminLTE-master`
- `PROYECTO-CC-COURBAN/LoginCC`
- `PROYECTO-CC-COURBAN/RecoveryCC`
- `PROYECTO-CC-COURBAN/uploads` con imágenes de clientes
- `composer.json` y `composer.lock`
- Scripts SQL de soporte en `PROYECTO-CC-COURBAN/SQL/modulos`

## Requisitos en otra computadora

1. Instalar XAMPP.
2. Activar en `C:\xampp\php\php.ini`:
   - `extension=gd`
   - `extension=zip`
3. Importar la base de datos en phpMyAdmin.
4. Copiar esta carpeta a `C:\xampp\htdocs`.
5. Si no se copia `vendor`, ejecutar dentro de `PROYECTO-CC-COURBAN`:

```cmd
composer install
```

## GitHub

Esta versión ya no trae repositorios Git internos. Para iniciar Git desde cero:

```cmd
cd C:\xampp\htdocs\PROYECTO_CC_LIMPIO
git init
git add .
git commit -m "Version limpia del sistema SIDB_CC"
git branch -M master
git remote add origin URL_DEL_REPOSITORIO
git push -u origin master
```

