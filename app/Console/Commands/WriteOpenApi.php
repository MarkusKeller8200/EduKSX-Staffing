<?php

namespace App\Console\Commands;

use App\Api\OpenApi;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

class WriteOpenApi extends Command
{
    protected $signature = 'staffing:openapi';

    protected $description = 'API-Beschreibung openapi/staffing-v1.json aus dem Code schreiben';

    public function handle(): int
    {
        File::put(base_path('openapi/staffing-v1.json'), OpenApi::json());
        $this->components->info('openapi/staffing-v1.json geschrieben.');

        return self::SUCCESS;
    }
}
