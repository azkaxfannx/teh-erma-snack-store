<?php

use Illuminate\Support\Facades\Schedule;

// Di VPS Windows, task TehErmaSnack-Scheduler menjalankan `php artisan schedule:run` tiap menit
// (scripts/server/pasang-scheduler.ps1 di root repo).
Schedule::command('toko:sinkron-pembayaran')->everyFiveMinutes()->withoutOverlapping(10);

// Antrean (notifikasi lonceng admin) tanpa proses yang hidup terus: diproses tiap menit lalu berhenti.
Schedule::command('queue:work --stop-when-empty --max-time=50 --tries=3')->everyMinute()->withoutOverlapping(2);

Schedule::command('model:prune')->daily();

// Kabari Bing dan anggota IndexNow lain tentang produk dan halaman yang berubah (hanya kirim kalau ada yang berubah).
Schedule::command('toko:indexnow')->everyThirtyMinutes()->withoutOverlapping(10);
