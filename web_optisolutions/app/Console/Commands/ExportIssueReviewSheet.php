<?php

namespace App\Console\Commands;

use App\Services\IssueAnalysisService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ExportIssueReviewSheet extends Command
{
    protected $signature = 'issues:review-sheet
        {--limit=300 : Comments the system analyzed to include}
        {--gated=50 : Extra comments the system did NOT analyze (positive/neutral, 4-5 stars), to measure missed negatives}
        {--seed=42 : Random seed so the sample can be reproduced}
        {--dir= : Output directory (default storage/app/issue-review/<timestamp>)}';

    protected $description = 'Export a blind manual-review sheet and a separate answer key to measure issue-category accuracy';

    // Keep aligned with sentiment_service/sentiment_api/issue_categories.py.
    private const CATEGORIES = [
        'waiting_time', 'staff_attitude', 'consultation_fees', 'medical_certificate', 'doctor_expertise',
        'doctor_availability', 'appointment_scheduling', 'staff_attentiveness', 'billing_payment', 'lab_results',
        'communication_information', 'online_system', 'cleanliness_hygiene', 'privacy_confidentiality',
        'accessibility_facility', 'operating_hours',
    ];

    public function handle(IssueAnalysisService $service): int
    {
        $limit = max(1, (int) $this->option('limit'));
        $gatedLimit = max(0, (int) $this->option('gated'));
        mt_srand((int) $this->option('seed'));

        $feedback = DB::table('feedback as f')
            ->leftJoin('sentiment_results as s', 's.feedback_id', '=', 'f.feedback_id')
            ->whereNotNull('f.feedback_text')->whereRaw("TRIM(f.feedback_text) <> ''")
            ->get(['f.feedback_id as id', 'f.feedback_text as text', 'f.star_rating as rating', 's.sentiment_label as sentiment']);
        $complaints = DB::table('complaints')->get(['complaint_id as id', 'complaint_text as text']);

        $analyzed = $gated = [];
        foreach ($feedback as $row) {
            $in = strtolower((string) $row->sentiment) === 'negative' || ($row->rating >= 1 && $row->rating <= 3);
            $item = ['source' => 'feedback', 'id' => $row->id, 'text' => $row->text, 'rating' => $row->rating, 'sentiment' => $row->sentiment];
            if ($in) $analyzed[] = $item; else $gated[] = $item;
        }
        foreach ($complaints as $row) {
            $analyzed[] = ['source' => 'complaint', 'id' => $row->id, 'text' => $row->text, 'rating' => null, 'sentiment' => null];
        }

        $details = $service->resolve(collect($analyzed)->map(fn ($i) => ['id' => $i['id'], 'text' => $i['text'], 'source' => $i['source']]))['details'];
        $strata = [];
        $skipped = 0;
        foreach ($analyzed as $item) {
            $found = $details->get($item['source'] . ':' . $item['id']);
            if (!is_array($found['matched_categories'] ?? null)) { $skipped++; continue; }
            $item['categories'] = $found['matched_categories'];
            $strata[$item['categories'][0] ?? 'other'][] = $item;
        }

        // Stratified by first predicted category (plus "other"), so rare categories are reviewed too.
        foreach ($strata as &$bucket) shuffle($bucket);
        unset($bucket);
        ksort($strata);
        $picked = [];
        while (count($picked) < $limit && $strata) {
            foreach ($strata as $name => &$bucket) {
                $picked[] = array_pop($bucket);
                if (!$bucket) unset($strata[$name]);
                if (count($picked) >= $limit) break;
            }
            unset($bucket);
        }

        shuffle($gated);
        foreach (array_slice($gated, 0, $gatedLimit) as $item) {
            $picked[] = $item + ['categories' => [], 'not_analyzed' => true];
        }
        shuffle($picked);

        $dir = $this->option('dir') ?: storage_path('app/issue-review/' . now()->format('Ymd_His'));
        if (!is_dir($dir) && !mkdir($dir, 0700, true) && !is_dir($dir)) {
            $this->error("Could not create {$dir}");
            return self::FAILURE;
        }

        $sheet = fopen($dir . '/review_sheet.csv', 'w');
        $key = fopen($dir . '/answer_key.csv', 'w');
        fwrite($sheet, "\xEF\xBB\xBF");
        fwrite($key, "\xEF\xBB\xBF");
        fputcsv($sheet, ['item_id', 'text', 'reviewer_a_categories', 'reviewer_b_categories', 'final_categories', 'final_sentiment']);
        fputcsv($key, ['item_id', 'source', 'record_id', 'rating', 'system_sentiment', 'analyzed', 'system_categories']);
        foreach ($picked as $n => $item) {
            $itemId = sprintf('R%04d', $n + 1);
            fputcsv($sheet, [$itemId, $item['text'], '', '', '', '']);
            fputcsv($key, [$itemId, $item['source'], $item['id'], $item['rating'] ?? '', $item['sentiment'] ?? '',
                empty($item['not_analyzed']) ? 'yes' : 'no', implode(';', $item['categories'])]);
        }
        fclose($sheet);
        fclose($key);

        file_put_contents($dir . '/INSTRUCTIONS.txt', implode("\n", [
            'Fill reviewer_a_categories and reviewer_b_categories INDEPENDENTLY, without looking at answer_key.csv.',
            'Separate several categories with ";". Write "none" if no issue is stated.',
            'Then agree on final_categories (same format) and final_sentiment (negative / neutral / positive).',
            'Judge only what the comment text says. A comment can have several categories.',
            '',
            'Valid categories:', ...array_map(fn ($c) => '  ' . $c, self::CATEGORIES), '',
            'This sheet contains patient text. Keep it private and remove names/phone numbers before sharing.',
        ]) . "\n");

        $this->info(count($picked) . " comments written to {$dir}");
        if ($skipped) $this->warn("{$skipped} comment(s) skipped because their issue analysis is still pending.");
        $this->line('Give reviewers only review_sheet.csv. Keep answer_key.csv for scoring: '
            . 'python sentiment_service/ml_training/score_issue_review.py --sheet review_sheet.csv --key answer_key.csv');

        return self::SUCCESS;
    }
}