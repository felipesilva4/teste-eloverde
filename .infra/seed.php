<?php

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Symfony\Component\Console\Output\ConsoleOutput;

require __DIR__.'/../vendor/autoload.php';

$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

DB::transaction(function (): void {
    if (DB::table('document_types')->exists()) {
        return;
    }

    $status = Artisan::call('db:seed', ['--force' => true], new ConsoleOutput);

    if ($status !== 0) {
        throw new RuntimeException('The initial seed failed.');
    }
});
