@echo off
echo Syncing storage files...
cd /d "C:\xampp\htdocs\projekbob"
php storage_link.php
echo Storage sync completed!
pause