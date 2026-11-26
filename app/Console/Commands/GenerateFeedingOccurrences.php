<?php

namespace App\Console\Commands;

use App\Services\FeedingOccurrenceGenerator;
use Carbon\CarbonImmutable;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('feeding:generate-occurrences {--from=} {--until=}')]
#[Description('Generate upcoming feeding occurrences without duplicates.')]
class GenerateFeedingOccurrences extends Command
{
    public function handle(FeedingOccurrenceGenerator $generator): int
    {
        $from = $this->option('from') ? CarbonImmutable::parse($this->option('from')) : null;
        $until = $this->option('until') ? CarbonImmutable::parse($this->option('until')) : null;
        $created = $generator->generate($from, $until);
        $this->info("Generated {$created} feeding occurrence(s).");

        return self::SUCCESS;
    }
}
