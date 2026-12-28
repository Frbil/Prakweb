<?php

use Illuminate\Support\Facades\Artisan;

Artisan::command('flipplay:about', function (): void {
    $this->info('FlipPlay API demo is ready.');
})->purpose('Display a short FlipPlay API status message');
