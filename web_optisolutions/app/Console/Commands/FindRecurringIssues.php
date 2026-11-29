<?php

namespace App\Console\Commands;

use App\Services\DoctorComparisonService;
use App\Support\IssueCategoryScope;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class FindRecurringIssues extends Command
{
    protected $signature = 'issues:recurring
        {--days=90 : Look-back window}
        {--min-reviews=3 : Reviews that must mention the issue}
        {--min-patients=3 : Distinct patients who must mention it}
        {--min-weeks=2 : Distinct calendar weeks it must appear in}
        {--notify : Add an admin notification for newly flagged patterns}';

    protected $description = 'Consolidate negative or low-rated feedback into recurring complaints per doctor and service';

    public function handle(DoctorComparisonService $service): int
    {
        $result = $service->recurring(
            max(1, (int) $this->option('days')), max(1, (int) $this->option('min-reviews')),
            max(1, (int) $this->option('min-patients')), max(1, (int) $this->option('min-weeks')),
        );

        if (!$result['items']) {
            $this->info('No recurring complaints met the thresholds.');
        } else {
            $this->table(['Type', 'Name', 'Issue', 'Reviews', 'Patients', 'Weeks', 'Avg rating', 'Last seen'],
                array_map(fn ($i) => [
                    $i['type'], $i['entity'], IssueCategoryScope::label($i['category']), $i['reviews'], $i['patients'],
                    $i['weeks'], $i['average_rating'] === null ? '—' : number_format($i['average_rating'], 1), substr($i['last_seen'], 0, 10),
                ], $result['items']));
        }

        $created = 0;
        if ($this->option('notify')) {
            foreach ($result['items'] as $item) {
                $title = 'Recurring issue: ' . IssueCategoryScope::label($item['category']) . ' · ' . $item['entity'];
                $title = mb_substr($title, 0, 255);
                // One notification per pattern per 30 days; counts may grow without re-alerting.
                $exists = DB::table('app_notifications')->where('title', $title)
                    ->where('created_at', '>=', now()->subDays(30))->exists();
                if ($exists) continue;
                DB::table('app_notifications')->insert([
                    'type' => 'feedback', 'title' => $title,
                    'message' => sprintf('Mentioned in %d low-rated or negative reviews from %d patients over %d weeks (last %d days). '
                        . 'Read the comments before drawing conclusions.', $item['reviews'], $item['patients'], $item['weeks'], (int) $this->option('days')),
                    'is_read' => 0, 'created_at' => now(), 'updated_at' => now(),
                ]);
                $created++;
            }
            $this->info("Notifications created: {$created}.");
        }

        if ($result['pending_issues'] > 0) {
            $this->warn("{$result['pending_issues']} comment(s) still await issue analysis and are not counted.");
        }

        return self::SUCCESS;
    }
}