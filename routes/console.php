<?php

use App\Auth\AccountSetups;
use App\Support\ExpiredRows;
use Illuminate\Support\Facades\Schedule;

Schedule::command('queue:prune-failed --hours=720')->dailyAt('02:45');
Schedule::call(fn (): int => AccountSetups::prune())->name('shop:einrichtungslinks-loeschen')->hourly();
Schedule::call(fn (): int => ExpiredRows::delete())->name('shop:abgelaufenes-loeschen')->hourly();
