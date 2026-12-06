<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\FeedingOccurrenceGenerator;
use Carbon\CarbonImmutable;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Auth;

#[Signature('feeding:generate-occurrences {--from=} {--until=}')]
#[Description('Generate upcoming feeding occurrences without duplicates.')]
class GenerateFeedingOccurrences extends Command
{
    public function handle(FeedingOccurrenceGenerator $generator): int
    {
        $from = $this->option('from') ? CarbonImmutable::parse($this->option('from')) : null;
        $until = $this->option('until') ? CarbonImmutable::parse($this->option('until')) : null;
        $created = 0;
        $originalUser = Auth::user();

        try {
            User::query()->eachById(function (User $user) use ($generator, $from, $until, &$created): void {
                Auth::login($user);
                $created += $generator->generate($from, $until);
            });
        } finally {
            if ($originalUser !== null) {
                Auth::login($originalUser);
            } else {
                Auth::logout();
            }
        }

        $this->info("Generated {$created} feeding occurrence(s).");

        return self::SUCCESS;
    }
}
