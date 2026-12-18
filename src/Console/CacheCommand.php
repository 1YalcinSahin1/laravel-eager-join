<?php

namespace Sineld\EagerJoin\Console;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Sineld\EagerJoin\Support\SchemaCache;

class CacheCommand extends Command
{
    protected $signature = 'eager-join:cache {--clear : Only clear the cached schema} {--connection= : The database connection to warm}';

    protected $description = 'Cache the column lists and foreign keys the joined eager loads need';

    public function handle(): int
    {
        SchemaCache::flush();

        if ($this->option('clear')) {
            $this->components->info('The eager join schema cache was cleared.');

            return self::SUCCESS;
        }

        $connection = DB::connection($this->option('connection'));
        $tables = array_column($connection->getSchemaBuilder()->getTables(), 'name');

        foreach ($tables as $table) {
            SchemaCache::table($connection, $table);
        }

        $this->components->info('Cached the schema of '.count($tables).' tables.');

        return self::SUCCESS;
    }
}
