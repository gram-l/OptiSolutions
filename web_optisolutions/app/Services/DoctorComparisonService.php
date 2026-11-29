<?php

namespace App\Services;

use App\Support\DoctorServices;
use App\Support\DoctorSpecialties;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Loads linked reviews (review -> visit -> doctor/service) with their issue
 * categories, then hands them to the pure calculators.
 */
class DoctorComparisonService
{
    public const RECURRING_DAYS = 90;
    public const RECURRING_MIN_REVIEWS = 3;
    public const RECURRING_MIN_PATIENTS = 3;
    public const RECURRING_MIN_WEEKS = 2;
    public const MIN_REVIEWS_PER_DOCTOR = 10;

    public function __construct(private IssueAnalysisService $issues)
    {
    }

    /** Data for the admin comparison page. */
    public function page(Request $request): array
    {
        $filters = $request->validate([
            'days' => ['nullable', Rule::in(['30', '90', '180', '365', 'all'])],
            'specialty' => ['nullable', 'string', 'max:255'],
        ]);
        $days = $filters['days'] ?? 'all';
        $specialties = DoctorSpecialties::catalog();
        $specialty = $filters['specialty'] ?? '';
        if ($specialty !== '' && !$specialties->contains($specialty)) $specialty = '';

        $window = $days === 'all' ? null : max((int) $days, self::RECURRING_DAYS);
        $loaded = $this->load($window);
        $reviews = $this->since($loaded['reviews'], $days === 'all' ? null : (int) $days);

        $comparison = (new DoctorComparisonCalculator(self::MIN_REVIEWS_PER_DOCTOR))->compare($reviews);
        if ($specialty !== '') {
            $comparison['doctors'] = array_values(array_filter($comparison['doctors'],
                fn ($doctor) => in_array($specialty, DoctorSpecialties::split($doctor['specialty']), true)));
        }

        return [
            'filters' => ['days' => $days, 'specialty' => $specialty],
            'specialties' => $specialties->all(),
            'comparison' => $comparison,
            'recurring' => $this->detect($this->since($loaded['reviews'], self::RECURRING_DAYS)),
            'recurring_rules' => [
                'days' => self::RECURRING_DAYS, 'reviews' => self::RECURRING_MIN_REVIEWS,
                'patients' => self::RECURRING_MIN_PATIENTS, 'weeks' => self::RECURRING_MIN_WEEKS,
            ],
            'total_reviews' => count($reviews),
            'unlinked' => count(array_filter($reviews, fn ($r) => $r['doctor_id'] === null)),
            'pending_issues' => $loaded['pending'],
        ];
    }

    /** Recurring patterns only (used by the scheduled command). */
    public function recurring(int $days, int $minReviews, int $minPatients, int $minWeeks): array
    {
        $loaded = $this->load($days);
        return [
            'items' => (new RecurringIssueDetector($minReviews, $minPatients, $minWeeks))
                ->detect($this->since($loaded['reviews'], $days)),
            'pending_issues' => $loaded['pending'],
        ];
    }

    private function detect(array $reviews): array
    {
        return (new RecurringIssueDetector(self::RECURRING_MIN_REVIEWS, self::RECURRING_MIN_PATIENTS, self::RECURRING_MIN_WEEKS))
            ->detect($reviews);
    }

    private function since(array $reviews, ?int $days): array
    {
        if ($days === null) return $reviews;
        $cutoff = CarbonImmutable::now('Asia/Manila')->subDays($days)->startOfDay()->toDateTimeString();
        return array_values(array_filter($reviews, fn ($r) => $r['submitted_at'] >= $cutoff));
    }

    /** @return array{reviews: array, pending: int} */
    private function load(?int $days): array
    {
        $cutoff = $days === null ? null : CarbonImmutable::now('Asia/Manila')->subDays($days)->startOfDay()->toDateTimeString();
        $rows = DB::table('feedback as f')
            ->leftJoin('sentiment_results as sr', 'sr.feedback_id', '=', 'f.feedback_id')
            ->leftJoin('schedule_visit as v', 'v.visit_id', '=', 'f.visit_id')
            ->leftJoin('doctors as d', 'd.doctor_id', '=', 'v.doctor_id')
            ->when($cutoff, fn ($query) => $query->where('f.submitted_at', '>=', $cutoff))
            ->orderBy('f.submitted_at')
            ->get(['f.feedback_id', 'f.patient_id', 'f.feedback_text', 'f.star_rating', 'f.submitted_at',
                'sr.sentiment_label', 'v.doctor_id', 'd.doctor_name', 'v.service_type']);
        DoctorServices::withLabels($rows, 'doctor_specialty');

        // Same population the rest of the app analyzes: written comments that are
        // negative or rated 1-3.
        $eligible = $rows->filter(fn ($row) => trim((string) $row->feedback_text) !== ''
            && (strtolower((string) $row->sentiment_label) === 'negative'
                || ($row->star_rating >= 1 && $row->star_rating <= 3)));
        $resolved = $this->issues->resolve($eligible->map(fn ($row) => [
            'id' => $row->feedback_id, 'text' => $row->feedback_text, 'source' => 'feedback',
        ])->values());
        $details = $resolved['details'];
        $eligibleIds = $eligible->pluck('feedback_id')->flip();

        $reviews = [];
        foreach ($rows as $row) {
            $isEligible = $eligibleIds->has($row->feedback_id);
            $analysis = $details->get('feedback:' . $row->feedback_id);
            $reviews[] = [
                'feedback_id' => (int) $row->feedback_id,
                'patient_id' => $row->patient_id !== null ? (int) $row->patient_id : null,
                'doctor_id' => $row->doctor_id !== null ? (int) $row->doctor_id : null,
                'doctor_name' => $row->doctor_name,
                'specialty' => (string) ($row->doctor_specialty ?? ''),
                'service' => $row->service_type,
                'rating' => $row->star_rating !== null ? (int) $row->star_rating : null,
                'sentiment' => $row->sentiment_label ? strtolower($row->sentiment_label) : null,
                'has_comment' => trim((string) $row->feedback_text) !== '',
                // [] = not part of the analyzed population, null = analysis pending.
                'categories' => !$isEligible ? [] : (is_array($analysis['matched_categories'] ?? null) ? $analysis['matched_categories'] : null),
                'submitted_at' => (string) $row->submitted_at,
            ];
        }

        return ['reviews' => $reviews, 'pending' => (int) $resolved['pending']];
    }
}