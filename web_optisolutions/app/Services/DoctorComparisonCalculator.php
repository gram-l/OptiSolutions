<?php

namespace App\Services;

use App\Support\IssueCategoryScope;

/**
 * Pure comparison maths for doctor ratings (no database, no framework).
 *
 * Each review is an array:
 *   feedback_id, doctor_id (?int), doctor_name, specialty, service,
 *   rating (?int 1-5), sentiment (?'positive'|'neutral'|'negative'),
 *   has_comment (bool), categories (?array; null = analysis still pending).
 *
 * Differences are reported as associations in the data, never as causes.
 */
class DoctorComparisonCalculator
{
    /** A service counts as a fair comparison only if other doctors have at least this many ratings on it. */
    private const MIN_PEER_REVIEWS = 3;

    public function __construct(
        private int $minReviews = 10,
        private int $lowMax = 3,
        private float $priorWeight = 5.0,
    ) {
    }

    public function compare(array $reviews): array
    {
        $linked = array_values(array_filter($reviews, fn ($r) => $r['doctor_id'] !== null));
        $clinic = $this->summarize($linked);

        $serviceAverages = [];
        $serviceTotals = [];
        foreach ($this->groupBy($linked, fn ($r) => trim((string) ($r['service'] ?? ''))) as $service => $rows) {
            if ($service === '') continue;
            $summary = $this->summarize($rows);
            $serviceAverages[$service] = $summary['average'];
            $serviceTotals[$service] = ['sum' => $summary['sum'], 'n' => $summary['rated']];
        }

        $byDoctor = $this->groupBy($linked, fn ($r) => (string) $r['doctor_id']);
        $specialtyTotals = [];
        foreach ($byDoctor as $doctorId => $rows) {
            $specialty = trim((string) ($rows[0]['specialty'] ?? ''));
            $summary = $this->summarize($rows);
            $specialtyTotals[$specialty]['sum'] = ($specialtyTotals[$specialty]['sum'] ?? 0) + $summary['sum'];
            $specialtyTotals[$specialty]['n'] = ($specialtyTotals[$specialty]['n'] ?? 0) + $summary['rated'];
            $specialtyTotals[$specialty]['doctors'] = ($specialtyTotals[$specialty]['doctors'] ?? 0) + 1;
        }

        $doctors = [];
        foreach ($byDoctor as $doctorId => $rows) {
            $summary = $this->summarize($rows);
            $specialty = trim((string) ($rows[0]['specialty'] ?? ''));
            $name = '';
            foreach ($rows as $row) {
                if (trim((string) ($row['doctor_name'] ?? '')) !== '') { $name = $row['doctor_name']; break; }
            }

            $average = $summary['average'];
            $clinicAverage = $clinic['average'];
            $entry = $summary + [
                'doctor_id' => (int) $doctorId,
                'name' => $name !== '' ? $name : 'Doctor #' . $doctorId,
                'specialty' => $specialty,
                'reliable' => $summary['rated'] >= $this->minReviews,
            ];

            // Shrink small samples toward the clinic mean so 2 five-star reviews
            // do not outrank 40 reviews averaging 4.8.
            $entry['adjusted_average'] = $clinicAverage === null ? $average
                : ($summary['rated'] === 0 ? null
                    : ($this->priorWeight * $clinicAverage + $summary['sum']) / ($this->priorWeight + $summary['rated']));
            $entry['vs_clinic'] = ($average !== null && $clinicAverage !== null) ? $average - $clinicAverage : null;
            $entry['differs_from_clinic'] = $entry['reliable'] && $summary['ci'] !== null && $clinicAverage !== null
                && ($clinicAverage < $summary['ci'][0] || $clinicAverage > $summary['ci'][1]);

            // Same-specialty peers (other doctors only).
            $total = $specialtyTotals[$specialty] ?? null;
            $peerN = $total ? $total['n'] - $summary['rated'] : 0;
            $entry['vs_peers'] = ($specialty !== '' && $total && $total['doctors'] >= 2 && $peerN > 0 && $average !== null)
                ? $average - (($total['sum'] - $summary['sum']) / $peerN) : null;

            // Compare with OTHER doctors on the same services only. Using the doctor's own
            // ratings in the service average would make a single-doctor service look "typical".
            $own = [];
            foreach ($rows as $row) {
                $service = trim((string) ($row['service'] ?? ''));
                if ($service === '' || !is_int($row['rating']) || $row['rating'] < 1 || $row['rating'] > 5) continue;
                $own[$service]['n'] = ($own[$service]['n'] ?? 0) + 1;
                $own[$service]['sum'] = ($own[$service]['sum'] ?? 0) + $row['rating'];
            }
            $comparableN = $comparableSum = $expectedSum = 0;
            foreach ($own as $service => $mine) {
                $peerN = $serviceTotals[$service]['n'] - $mine['n'];
                if ($peerN < self::MIN_PEER_REVIEWS) continue;
                $peerAverage = ($serviceTotals[$service]['sum'] - $mine['sum']) / $peerN;
                $comparableN += $mine['n'];
                $comparableSum += $mine['sum'];
                $expectedSum += $peerAverage * $mine['n'];
            }
            $entry['comparable_reviews'] = $comparableN;
            $entry['comparable_share'] = $summary['rated'] ? $comparableN / $summary['rated'] : null;
            $entry['service_adjusted_gap'] = $comparableN ? ($comparableSum - $expectedSum) / $comparableN : null;
            ksort($own);
            $entry['services'] = array_map(fn ($m) => ['n' => $m['n'], 'average' => $m['sum'] / $m['n']], $own);

            $entry += $this->categoryMix($rows);
            $entry['observations'] = $this->observations($entry);
            $doctors[] = $entry;
        }

        usort($doctors, fn ($a, $b) =>
            ((int) $b['reliable'] <=> (int) $a['reliable'])
            ?: (($b['adjusted_average'] ?? -1) <=> ($a['adjusted_average'] ?? -1))
            ?: ($b['rated'] <=> $a['rated'])
            ?: strcmp($a['name'], $b['name']));

        return ['clinic' => $clinic, 'doctors' => $doctors, 'min_reviews' => $this->minReviews, 'service_averages' => $serviceAverages];
    }

    private function summarize(array $rows): array
    {
        $dist = [1 => 0, 2 => 0, 3 => 0, 4 => 0, 5 => 0];
        $sum = $sumSq = $rated = $low = $lowNoComment = 0;
        $written = $classified = $negative = $pending = $mismatch = 0;
        foreach ($rows as $r) {
            $rating = $r['rating'];
            $valid = is_int($rating) && $rating >= 1 && $rating <= 5;
            if ($valid) {
                $dist[$rating]++;
                $sum += $rating;
                $sumSq += $rating * $rating;
                $rated++;
                if ($rating <= $this->lowMax) {
                    $low++;
                    if (!$r['has_comment']) $lowNoComment++;
                }
            }
            if ($r['has_comment']) {
                $written++;
                if ($r['sentiment'] === null) {
                    $pending++;
                } else {
                    $classified++;
                    if ($r['sentiment'] === 'negative') {
                        $negative++;
                        if ($valid && $rating >= 4) $mismatch++;
                    }
                }
            }
        }

        $average = $rated ? $sum / $rated : null;
        $ci = null;
        if ($rated > 1) {
            $sd = sqrt(max(0.0, ($sumSq - $rated * $average * $average) / ($rated - 1)));
            $margin = 1.96 * $sd / sqrt($rated);
            $ci = [max(1.0, $average - $margin), min(5.0, $average + $margin)];
        }

        return [
            'reviews' => count($rows), 'rated' => $rated, 'sum' => $sum, 'average' => $average, 'ci' => $ci,
            'distribution' => $dist,
            'low' => $low, 'low_rate' => $rated ? $low / $rated : null, 'low_without_comment' => $lowNoComment,
            'written' => $written, 'classified' => $classified, 'pending' => $pending,
            'negative' => $negative, 'negative_rate' => $classified ? $negative / $classified : null,
            'mismatch' => $mismatch,
        ];
    }

    private function categoryMix(array $rows): array
    {
        $counts = [];
        $analyzed = 0;
        foreach ($rows as $r) {
            if (!is_array($r['categories'] ?? null) || !$r['categories']) continue;
            $analyzed++;
            foreach (array_unique($r['categories']) as $category) {
                $counts[$category] = ($counts[$category] ?? 0) + 1;
            }
        }
        arsort($counts);
        $groups = ['doctor' => 0, 'mixed' => 0, 'clinic' => 0];
        foreach ($counts as $category => $count) {
            $groups[IssueCategoryScope::of($category)] += $count;
        }

        return ['categories' => $counts, 'category_groups' => $groups, 'mentions' => array_sum($counts), 'reviews_with_issues' => $analyzed];
    }

    private function observations(array $d): array
    {
        $out = [];
        $n = $d['rated'];
        if ($n < $this->minReviews) {
            $out[] = "Only {$n} rated review(s), fewer than {$this->minReviews}; treat any difference from the clinic average as indicative only.";
        } elseif ($d['vs_clinic'] !== null && abs($d['vs_clinic']) >= 0.3) {
            $gap = $d['vs_clinic'];
            $text = sprintf('Average is %.2f stars %s the clinic average.', abs($gap), $gap < 0 ? 'below' : 'above');
            $adjusted = $d['service_adjusted_gap'];
            if ($adjusted !== null && ($d['comparable_share'] ?? 0) >= 0.5) {
                if ($adjusted * $gap < 0 || abs($adjusted) < abs($gap) * 0.5) {
                    $text .= sprintf(' Against other doctors rated on the same services the difference is %+.2f, so part of the gap reflects which services this doctor is rated on.', $adjusted);
                } else {
                    $text .= sprintf(' The difference remains (%+.2f) when compared with other doctors on the same services.', $adjusted);
                }
            } else {
                $text .= ' Too few other doctors share this doctor\'s services to compare like with like.';
            }
            $out[] = $text;
        }

        $total = array_sum($d['category_groups']);
        if ($total >= 3) {
            $messages = [
                'clinic' => 'concern clinic-level matters, which may reflect operations rather than this doctor\'s care',
                'doctor' => 'concern the doctor directly',
                'mixed' => 'could concern either the doctor or other staff; read the comments to tell',
            ];
            foreach (['clinic', 'doctor', 'mixed'] as $group) {
                if ($d['category_groups'][$group] / $total >= 0.5) {
                    $names = [];
                    foreach ($d['categories'] as $category => $count) {
                        if (IssueCategoryScope::of($category) === $group) $names[] = IssueCategoryScope::label($category);
                        if (count($names) === 2) break;
                    }
                    $out[] = sprintf('%d%% of issue mentions (%s) %s.', round($d['category_groups'][$group] / $total * 100), implode(', ', $names), $messages[$group]);
                    break;
                }
            }
        }

        if ($d['low'] >= 3 && $d['low_without_comment'] / $d['low'] >= 0.3) {
            $out[] = "{$d['low_without_comment']} of {$d['low']} low ratings have no comment, so their reasons are unknown.";
        }
        if ($d['mismatch'] > 0) {
            $out[] = "{$d['mismatch']} negative comment(s) carry 4–5 stars; check whether the rating and comment disagree.";
        }
        if ($d['pending'] > 0) {
            $out[] = "{$d['pending']} comment(s) still await sentiment analysis and are not in the negative counts.";
        }

        return $out;
    }

    private function groupBy(array $rows, callable $key): array
    {
        $groups = [];
        foreach ($rows as $row) $groups[$key($row)][] = $row;
        return $groups;
    }
}