<?php

namespace Tests\Feature;

use App\Enums\MatchStatus;
use App\Enums\ReportStatus;
use App\Models\Competition;
use App\Models\Dispute;
use App\Models\DisputeAttachment;
use App\Models\GameMatch;
use App\Models\MatchReport;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MatchSchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_match_gets_default_status_and_empty_result(): void
    {
        $match = GameMatch::factory()->create()->fresh();

        $this->assertSame(MatchStatus::Scheduled, $match->status);
        $this->assertNull($match->home_score);
        $this->assertNull($match->winner_team_id);
        $this->assertNull($match->finished_at);
    }

    public function test_bye_match_can_have_no_away_team(): void
    {
        $match = GameMatch::factory()->create(['away_team_id' => null]);

        $this->assertNull($match->fresh()->away_team_id);
    }

    public function test_position_is_unique_within_a_round_of_a_competition(): void
    {
        $competition = Competition::factory()->create();

        GameMatch::factory()->create(['competition_id' => $competition->id, 'round_number' => 1, 'position' => 1]);

        $this->expectException(QueryException::class);

        GameMatch::factory()->create(['competition_id' => $competition->id, 'round_number' => 1, 'position' => 1]);
    }

    public function test_match_knows_its_next_and_previous_matches(): void
    {
        $final = GameMatch::factory()->create(['stage' => 'final', 'round_number' => 2]);
        $semifinal = GameMatch::factory()->create([
            'competition_id' => $final->competition_id,
            'stage' => 'semifinal',
            'round_number' => 1,
            'next_match_id' => $final->id,
        ]);

        $this->assertTrue($semifinal->nextMatch->is($final));
        $this->assertTrue($final->previousMatches->first()->is($semifinal));
    }

    public function test_report_defaults_to_pending_and_a_report_has_one_dispute(): void
    {
        $report = MatchReport::factory()->create()->fresh();

        $this->assertSame(ReportStatus::Pending, $report->status);

        Dispute::factory()->create(['match_report_id' => $report->id]);

        $this->expectException(QueryException::class);

        Dispute::factory()->create(['match_report_id' => $report->id]);
    }

    public function test_deleting_a_match_removes_reports_disputes_and_attachments(): void
    {
        $attachment = DisputeAttachment::factory()->create();
        $match = $attachment->dispute->report->gameMatch;

        $match->delete();

        $this->assertDatabaseCount('match_reports', 0);
        $this->assertDatabaseCount('disputes', 0);
        $this->assertDatabaseCount('dispute_attachments', 0);
    }
}