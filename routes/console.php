<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('issuesDeadlineReminder')->dailyAt('05:30')->environments('production');
