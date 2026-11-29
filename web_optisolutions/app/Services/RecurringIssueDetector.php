<?php

namespace App\Services;

use App\Support\IssueCategoryScope;

/**
 * Pure detector for complaints that keep coming back for the same doctor or
 * service. A pattern is "recurring" only when, within the reviews given,
 *   - it appears in at least $minReviews reviews,
 *   - from at least $minPatients different patients (so one unhappy patient
 *     is not a trend), and
 *   - across at least $minWeeks different calendar weeks (so a single bad
 *     day is not a trend).
 * Reviews must carry `categories` (array) to count; null/empty are ignored.
 */
class RecurringIssueDetector
{
    public function __construct(
        private int $minReviews = 3,
        private int $minPatients = 3,
        private int $minWeeks = 2,
    ) {
    }

    public function detect(array $reviews): array
    {
        $buckets = [];
        foreach ($reviews as $review) {
            $categories = $review['categories'] ?? null;
            if (!is_array($categories) || !$categories) continue;

            $entities = [];
            if (($review['doctor_id'] ?? null) !== null) {
                $name = trim((string) ($review['doctor_name'] ?? ''));
                $entities[] = ['doctor', (string) $review['doctor_id'], $name !== '' ? $name : 'Doctor #' . $review['doctor_id']];
            }
            $service = trim((string) ($review['service'] ?? ''));
            if ($service !== '') $entities[] = ['service', $service, $service];

            $patient = ($review['patient_id'] ?? null) !== null ? 'p' . $review['patient_id'] : 'r' . $review['feedback_id'];
            $time = strtotime((string) $review['submitted_at']) ?: 0;
            $week = gmdate('o-W', $time);

            foreach ($entities as [$type, $id, $label]) {
                foreach (array_unique($categories) as $category) {
                    $key = "{$type}|{$id}|{$category}";
                    $b = &$buckets[$key];
                    $b ??= [
                        'key' => $key, 'type' => $type, 'entity_id' => $id, 'entity' => $label, 'category' => $category,
                        'scope' => IssueCategoryScope::of($category), 'reviews' => 0, 'patients' => [], 'weeks' => [],
                        'first_seen' => $review['submitted_at'], 'last_seen' => $review['submitted_at'],
                        'rating_sum' => 0, 'rating_n' => 0, 'feedback_ids' => [],
                    ];
                    $b['reviews']++;
                    $b['patients'][$patient] = true;
                    $b['weeks'][$week] = true;
                    if ($review['submitted_at'] < $b['first_seen']) $b['first_seen'] = $review['submitted_at'];
                    if ($review['submitted_at'] > $b['last_seen']) $b['last_seen'] = $review['submitted_at'];
                    if (is_int($review['rating'] ?? null)) { $b['rating_sum'] += $review['rating']; $b['rating_n']++; }
                    $b['feedback_ids'][] = $review['feedback_id'];
                    unset($b);
                }
            }
        }

        $flagged = [];
        foreach ($buckets as $b) {
            $patients = count($b['patients']);
            $weeks = count($b['weeks']);
            if ($b['reviews'] < $this->minReviews || $patients < $this->minPatients || $weeks < $this->minWeeks) continue;
            $flagged[] = [
                'key' => $b['key'], 'type' => $b['type'], 'entity_id' => $b['entity_id'], 'entity' => $b['entity'],
                'category' => $b['category'], 'scope' => $b['scope'],
                'reviews' => $b['reviews'], 'patients' => $patients, 'weeks' => $weeks,
                'first_seen' => $b['first_seen'], 'last_seen' => $b['last_seen'],
                'average_rating' => $b['rating_n'] ? $b['rating_sum'] / $b['rating_n'] : null,
                'feedback_ids' => array_slice(array_reverse($b['feedback_ids']), 0, 5),
            ];
        }

        usort($flagged, fn ($a, $b) =>
            ($b['reviews'] <=> $a['reviews']) ?: ($b['patients'] <=> $a['patients'])
            ?: strcmp($a['entity'], $b['entity']) ?: strcmp($a['category'], $b['category']));

        return $flagged;
    }
}