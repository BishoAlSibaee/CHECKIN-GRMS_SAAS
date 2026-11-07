<?php

namespace App\Console\Commands;

use App\Services\TokenService;
use Illuminate\Console\Command;

class PruneTokens extends Command
{
    protected $signature = 'tokens:prune';

    protected $description = 'Delete the login tokens that ended';

    public function handle(TokenService $tokens)
    {
        $this->info($tokens->pruneExpired().' expired tokens deleted.');
        return 0;
    }
}
