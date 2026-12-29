<?php

namespace App\Services;

use App\Enums\CompetitionFormat;
use App\Enums\CompetitionStatus;
use App\Enums\MatchStatus;
use App\Exceptions\ScheduleGenerationException;
use App\Models\Competition;
use App\Models\GameMatch;
use Illuminate\Support\Facades\DB;

class LeagueScheduleService
{
    public function __construct(private RoundRobinScheduler $scheduler)
    {
    }

    public function generate(Competition $competition): int
    {
        return DB::transaction(function () use ($competition) {
            $locked = Competition::whereKey($competition->id)->lockForUpdate()->firstOrFail();

            if ($locked->format !== CompetitionFormat::League) {
                throw new ScheduleGenerationException('The competition is not a league.');
            }

            if (! in_array($locked->status, [CompetitionStatus::Draft, CompetitionStatus::RegistrationOpen], true)) {
                throw new ScheduleGenerationException('The competition has already started or finished.');
            }

            if ($locked->matches()->exists()) {
                throw new ScheduleGenerationException('The schedule has already been generated.');
            }

            $teamIds = $locked->registeredTeamIds();

            if (count($teamIds) < max(2, $locked->min_teams)) {
                throw new ScheduleGenerationException('Not enough teams to start the league.');
            }

            $interval = (int) (($locked->rules ?? [])['round_interval_days'] ?? 7);
            $created = 0;

            foreach ($this->scheduler->generate($teamIds) as $roundIndex => $pairs) {
                $scheduledAt = $locked->starts_at->copy()->addDays($interval * $roundIndex);

                foreach ($pairs as $pairIndex => [$homeId, $awayId]) {
                    GameMatch::create([
                        'competition_id' => $locked->id,
                        'round_number' => $roundIndex + 1,
                        'stage' => 'league',
                        'position' => $pairIndex + 1,
                        'home_team_id' => $homeId,
                        'away_team_id' => $awayId,
                        'status' => MatchStatus::Scheduled,
                        'scheduled_at' => $scheduledAt,
                    ]);

                    $created++;
                }
            }

            $locked->update(['status' => CompetitionStatus::InProgress]);

            return $created;
        });
    }
}