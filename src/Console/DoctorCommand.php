<?php

namespace Sineld\EagerJoin\Console;

use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use ReflectionClass;
use Symfony\Component\Finder\Finder;

class DoctorCommand extends Command
{
    protected $signature = 'eager-join:doctor {--path= : Directory of the models (default: app/Models)}';

    protected $description = 'Check the eager join setup and list the models that do not use it';

    public function handle(): int
    {
        $connection = DB::connection();

        $this->components->twoColumnDetail('Enabled', config('eager-join.enabled') ? 'yes' : 'no');
        $this->components->twoColumnDetail('Mode', (string) config('eager-join.mode'));
        $this->components->twoColumnDetail('Database', $connection->getDriverName().' '.$connection->getServerVersion());

        $path = $this->option('path') ?: app_path('Models');
        $rows = [];

        foreach (is_dir($path) ? Finder::create()->files()->name('*.php')->in($path) : [] as $file) {
            $class = $this->className($file->getContents());

            if ($class === null || ! is_subclass_of($class, Model::class) || (new ReflectionClass($class))->isAbstract()) {
                continue;
            }

            $joins = method_exists((new $class)->newQuery(), 'explainJoins');
            $rows[] = [$class, $joins ? 'joins eager loads' : 'stock eager loading (own builder, opt-in mode or disabled)'];
        }

        $this->table(['Model', 'Eager loading'], $rows);

        return self::SUCCESS;
    }

    private function className(string $source): ?string
    {
        if (! preg_match('/^namespace\s+([^;]+);/m', $source, $namespace) || ! preg_match('/^(?:final\s+|abstract\s+)?class\s+(\w+)/m', $source, $class)) {
            return null;
        }

        return $namespace[1].'\\'.$class[1];
    }
}
