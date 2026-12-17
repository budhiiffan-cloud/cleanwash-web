@echo off
title Server Web CleanWash Laundry (http://127.0.0.1:8000)
echo Menjalankan Server Laravel CleanWash di http://127.0.0.1:8000 ...
start http://127.0.0.1:8000
php artisan serve --host=127.0.0.1 --port=8000
pause
