<?php

namespace Sineld\EagerJoin\Console;

use Illuminate\Console\Command;

class ExplainCommand extends Command
{
    protected $signature = 'eager-join:explain {model : The model class} {relations* : The relations to eager load}';

    protected $description = 'Show the joined query of an eager load and why any relation is loaded separately';

    public function handle(): int
    {
        $model = $this->argument('model');
        $query = $model::query()->with($this->argument('relations'));

        if (! method_exists($query, 'explainJoins')) {
            $this->components->error("[{$model}] does not use the eager join builder.");

            return self::FAILURE;
        }

        $explained = $query->explainJoins();

        $this->line($explained['sql'] ?? 'No relation can be joined.');
        $this->newLine();

        foreach ($explained['joins'] as $path => $type) {
            $this->components->twoColumnDetail($path, strtoupper($type).' JOIN');
        }

        foreach ($explained['fallbacks'] as $path => $reason) {
            $this->components->twoColumnDetail($path, "separate query: {$reason}");
        }

        return self::SUCCESS;
    }
}
