<?php

namespace App\Services;

use App\Enums\CompetitionFormat;
use App\Enums\CompetitionStatus;
use App\Enums\MatchStatus;
use App\Exceptions\ScheduleGenerationException;
use App\Models\Competition;
use App\Models\GameMatch;
use Illuminate\Support\Facades\DB;

class CupBracketService
{
    public function __construct(private BracketGenerator $generator)
    {
    }

    public function generate(Competition $competition): int
    {
        return DB::transaction(function () use ($competition) {
            $locked = Competition::whereKey($competition->id)->lockForUpdate()->firstOrFail();

            if ($locked->format !== CompetitionFormat::Cup) {
                throw new ScheduleGenerationException('The competition is not a cup.');
            }

            if (! in_array($locked->status, [CompetitionStatus::Draft, CompetitionStatus::RegistrationOpen], true)) {
                throw new ScheduleGenerationException('The competition has already started or finished.');
            }

            if ($locked->matches()->exists()) {
                throw new ScheduleGenerationException('The bracket has already been generated.');
            }

            $teamIds = $locked->registeredTeamIds();

            if (count($teamIds) < max(2, $locked->min_teams)) {
                throw new ScheduleGenerationException('Not enough teams to start the cup.');
            }

            shuffle($teamIds);

            $bracket = $this->generator->generate($teamIds);
            $interval = (int) (($locked->rules ?? [])['round_interval_days'] ?? 7);
            $ids = [];

            foreach ($bracket as $match) {
                $created = GameMatch::create([
                    'competition_id' => $locked->id,
                    'round_number' => $match['round'],
                    'stage' => $match['stage'],
                    'position' => $match['position'],
                    'home_team_id' => $match['home_team_id'],
                    'away_team_id' => $match['away_team_id'],
                    'winner_team_id' => $match['winner_team_id'],
                    'status' => $match['is_bye'] ? MatchStatus::Finished : MatchStatus::Scheduled,
                    'scheduled_at' => $locked->starts_at->copy()->addDays($interval * ($match['round'] - 1)),
                    'finished_at' => $match['is_bye'] ? now() : null,
                ]);

                $ids[$match['round']][$match['position']] = $created->id;
            }

            foreach ($bracket as $match) {
                $nextId = $ids[$match['round'] + 1][intdiv($match['position'] + 1, 2)] ?? null;

                if ($nextId !== null) {
                    GameMatch::whereKey($ids[$match['round']][$match['position']])
                        ->update(['next_match_id' => $nextId]);
                }
            }

            $locked->update(['status' => CompetitionStatus::InProgress]);

            return count($bracket);
        });
    }
}