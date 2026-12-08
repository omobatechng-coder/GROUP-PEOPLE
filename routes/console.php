<?php

use Illuminate\Support\Facades\Schedule;

// Daily morning check for upcoming staff birthdays (creates drafts for management approval; never auto-sends unapproved)
Schedule::command('teamhub:generate-birthdays --days=30')->dailyAt('06:30')->timezone('Africa/Lagos');

// Daily encrypted/private database backup at 02:00 WAT
Schedule::command('teamhub:backup')->dailyAt('02:00')->timezone('Africa/Lagos');
