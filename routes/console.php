<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('koracart:expire-reservations')->everyFiveMinutes();
