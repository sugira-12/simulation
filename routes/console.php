<?php

use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function (): void {
    $this->comment('Keep building offline-first services that work when the network does not.');
})->purpose('Display an inspiring message');
