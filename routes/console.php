<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('sentinel:prune --days=30')->dailyAt('02:10');
