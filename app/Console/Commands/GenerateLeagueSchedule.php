<?php

namespace App\Console\Commands;

use App\Exceptions\ScheduleGenerationException;
use App\Models\Competition;
use App\Services\LeagueScheduleService;
use Illuminate\Console\Command;

class GenerateLeagueSchedule extends Command
{
    protected $signature = 'competitions:generate-schedule {competition? : Competition ID; without it all leagues with closed registration are processed}';

    protected $description = 'Generate the round robin schedule of a league and start it';

    public function handle(LeagueScheduleService $service): int
    {
        $id = $this->argument('competition');

        if ($id !== null) {
            $competition = Competition::find($id);

            if ($competition === null) {
                $this->error("Competition {$id} was not found.");

                return self::FAILURE;
            }

            return $this->generate($service, $competition) ? self::SUCCESS : self::FAILURE;
        }

        foreach (Competition::awaitingLeagueSchedule()->get() as $competition) {
            $this->generate($service, $competition);
        }

        return self::SUCCESS;
    }

    private function generate(LeagueScheduleService $service, Competition $competition): bool
    {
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
