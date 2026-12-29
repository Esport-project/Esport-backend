<?php

namespace App\Console\Commands;

use App\Enums\CompetitionFormat;
use App\Exceptions\ScheduleGenerationException;
use App\Models\Competition;
use App\Services\CupBracketService;
use App\Services\LeagueScheduleService;
use Illuminate\Console\Command;

class GenerateCompetitionSchedule extends Command
{
    protected $signature = 'competitions:generate-schedule {competition? : Competition ID; without it all competitions with closed registration are processed}';

    protected $description = 'Generate the schedule of a league or the bracket of a cup and start the competition';

    public function handle(LeagueScheduleService $league, CupBracketService $cup): int
    {
        $id = $this->argument('competition');

        if ($id !== null) {
            $competition = Competition::find($id);

            if ($competition === null) {
                $this->error("Competition {$id} was not found.");

                return self::FAILURE;
            }

            return $this->generate($competition, $league, $cup) ? self::SUCCESS : self::FAILURE;
        }

        foreach (Competition::awaitingSchedule()->get() as $competition) {
            $this->generate($competition, $league, $cup);
        }

        return self::SUCCESS;
    }

    private function generate(Competition $competition, LeagueScheduleService $league, CupBracketService $cup): bool
    {
        $service = match ($competition->format) {
            CompetitionFormat::League => $league,
            CompetitionFormat::Cup => $cup,
        };

        try {
            $count = $service->generate($competition);
        } catch (ScheduleGenerationException $exception) {
            $this->warn("Competition {$competition->id}: {$exception->getMessage()}");

            return false;
        }

        $this->info("Competition {$competition->id}: {$count} matches created.");

        return true;
    }
}