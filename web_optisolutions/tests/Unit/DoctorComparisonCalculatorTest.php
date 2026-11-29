<?php

namespace Tests\Unit;

use App\Services\DoctorComparisonCalculator;
use App\Services\RecurringIssueDetector;
use PHPUnit\Framework\TestCase;

class DoctorComparisonCalculatorTest extends TestCase
{
    private int $id = 0;

    private function review(int $doctor, ?int $rating, array $extra = []): array
    {
        return $extra + [
            'feedback_id' => ++$this->id, 'patient_id' => $this->id, 'doctor_id' => $doctor,
            'doctor_name' => "Dr. {$doctor}", 'specialty' => 'General Medicine', 'service' => 'Consultation',
            'rating' => $rating, 'sentiment' => null, 'has_comment' => false, 'categories' => [],
            'submitted_at' => '2026-10-01 10:00:00',
        ];
    }

    private function many(int $doctor, int $count, int $rating, array $extra = []): array
    {
        return array_map(fn () => $this->review($doctor, $rating, $extra), range(1, $count));
    }

    public function test_small_samples_are_flagged_and_shrunk_toward_the_clinic_average(): void
    {
        $reviews = array_merge($this->many(1, 40, 4), $this->many(2, 2, 5));
        $result = (new DoctorComparisonCalculator(minReviews: 10))->compare($reviews);
        $byId = array_column($result['doctors'], null, 'doctor_id');

        $this->assertFalse($byId[2]['reliable']);
        $this->assertTrue($byId[1]['reliable']);
        // Two perfect reviews must not outrank forty solid ones once adjusted.
        $this->assertLessThan($byId[2]['average'], $byId[2]['adjusted_average']);
        $this->assertSame(1, $result['doctors'][0]['doctor_id'], 'reliable doctors are listed first');
        $this->assertStringContainsString('Only 2 rated', $byId[2]['observations'][0]);
    }

    public function test_service_mix_can_explain_a_gap(): void
    {
        // Dr 1 only sees the hard service; everyone rates it lower, whoever the doctor is.
        $reviews = array_merge(
            $this->many(1, 12, 3, ['service' => 'Procedure']),
            $this->many(2, 4, 3, ['service' => 'Procedure']),
            $this->many(2, 24, 5, ['service' => 'Consultation']),
        );
        $d = array_column((new DoctorComparisonCalculator())->compare($reviews)['doctors'], null, 'doctor_id')[1];

        $this->assertLessThan(-0.3, $d['vs_clinic']);
        $this->assertEqualsWithDelta(0.0, $d['service_adjusted_gap'], 0.0001);
        $this->assertStringContainsString('which services this doctor is rated on', implode(' ', $d['observations']));
    }

    public function test_a_single_doctor_service_is_not_treated_as_explaining_the_gap(): void
    {
        // Dr 1 is the only doctor rated on "Procedure": no peers, so no like-for-like comparison.
        $reviews = array_merge(
            $this->many(1, 12, 2, ['service' => 'Procedure']),
            $this->many(2, 30, 5, ['service' => 'Consultation']),
        );
        $d = array_column((new DoctorComparisonCalculator())->compare($reviews)['doctors'], null, 'doctor_id')[1];

        $this->assertNull($d['service_adjusted_gap']);
        $text = implode(' ', $d['observations']);
        $this->assertStringContainsString('Too few other doctors', $text);
        $this->assertStringNotContainsString('part of the gap', $text);
    }

    public function test_clinic_level_issues_are_called_out_as_operations(): void
    {
        $reviews = $this->many(1, 12, 2, ['has_comment' => true, 'sentiment' => 'negative', 'categories' => ['waiting_time']]);
        $d = (new DoctorComparisonCalculator())->compare($reviews)['doctors'][0];

        $this->assertSame(12, $d['category_groups']['clinic']);
        $this->assertStringContainsString('clinic-level', implode(' ', $d['observations']));
    }

    public function test_negative_comment_with_high_rating_and_blank_low_ratings_are_noted(): void
    {
        $reviews = array_merge(
            [$this->review(1, 5, ['has_comment' => true, 'sentiment' => 'negative', 'categories' => ['waiting_time']])],
            $this->many(1, 4, 2), // low ratings with no comment
            $this->many(1, 6, 4),
        );
        $text = implode(' ', (new DoctorComparisonCalculator())->compare($reviews)['doctors'][0]['observations']);

        $this->assertStringContainsString('carry 4–5 stars', $text);
        $this->assertStringContainsString('4 of 4 low ratings have no comment', $text);
    }

    public function test_reviews_without_a_doctor_link_stay_out_of_doctor_rows(): void
    {
        $reviews = array_merge($this->many(1, 3, 5), [$this->review(1, 1, ['doctor_id' => null])]);
        $result = (new DoctorComparisonCalculator())->compare($reviews);

        $this->assertCount(1, $result['doctors']);
        $this->assertSame(3, $result['doctors'][0]['reviews']);
    }

    public function test_recurring_needs_reviews_patients_and_weeks(): void
    {
        $make = fn (int $patient, string $date, string $category = 'waiting_time') =>
            $this->review(1, 2, ['patient_id' => $patient, 'submitted_at' => $date, 'categories' => [$category]]);
        $detector = new RecurringIssueDetector(minReviews: 3, minPatients: 3, minWeeks: 2);

        $recurring = $detector->detect([
            $make(1, '2026-10-01 09:00:00'), $make(2, '2026-10-02 09:00:00'), $make(3, '2026-10-12 09:00:00'),
        ]);
        $this->assertCount(2, $recurring, 'one pattern for the doctor and one for the service');
        $types = array_column($recurring, 'type');
        sort($types);
        $this->assertSame(['doctor', 'service'], $types);
        $this->assertSame(3, $recurring[0]['patients']);
        $this->assertSame(2, $recurring[0]['weeks']);

        // One patient complaining three times is not a trend.
        $this->assertSame([], $detector->detect([
            $make(1, '2026-10-01 09:00:00'), $make(1, '2026-10-08 09:00:00'), $make(1, '2026-10-15 09:00:00'),
        ]));
        // Three patients in one week is a burst, not a recurrence.
        $this->assertSame([], $detector->detect([
            $make(1, '2026-10-05 09:00:00'), $make(2, '2026-10-06 09:00:00'), $make(3, '2026-10-07 09:00:00'),
        ]));
        // Pending (null) or empty analyses never count.
        $pending = $this->review(1, 1, ['categories' => null]);
        $this->assertSame([], $detector->detect([$pending, $pending, $pending]));
    }
}