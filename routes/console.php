<?php

use Illuminate\Support\Facades\Schedule;

// AC-45, AC-86: daily maintenance routine.
Schedule::command('library:daily')->daily();
