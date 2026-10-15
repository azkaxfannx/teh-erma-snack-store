<?php

use Illuminate\Support\Facades\Schedule;

// Di VPS Windows, Task Scheduler menjalankan `php artisan schedule:run` tiap menit (lihat scripts/deploy).
Schedule::command('toko:sinkron-pembayaran')->everyFiveMinutes()->withoutOverlapping(10);

// Antrean (notifikasi lonceng admin) tanpa proses yang hidup terus: diproses tiap menit lalu berhenti.
Schedule::command('queue:work --stop-when-empty --max-time=50 --tries=3')->everyMinute()->withoutOverlapping(2);

Schedule::command('model:prune')->daily();
