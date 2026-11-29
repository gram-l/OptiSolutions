<?php

namespace Tests\Feature;

use App\Services\DoctorComparisonService;
use Carbon\CarbonImmutable;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class DoctorComparisonTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        view()->share('errors', new \Illuminate\Support\ViewErrorBag());
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-10-26', 'Asia/Manila'));

        Schema::create('doctors', function (Blueprint $t) { $t->increments('doctor_id'); $t->string('doctor_name'); });
        Schema::create('services', function (Blueprint $t) { $t->increments('service_id'); $t->string('title'); });
        DB::table('services')->insert([['service_id' => 1, 'title' => 'Consultation'], ['service_id' => 2, 'title' => 'Pediatrics']]);
        Schema::create('schedule_visit', function (Blueprint $t) { $t->increments('visit_id'); $t->integer('doctor_id')->nullable(); $t->string('service_type')->nullable(); });
        Schema::create('feedback', function (Blueprint $t) {
            $t->increments('feedback_id'); $t->integer('visit_id')->nullable(); $t->integer('patient_id')->nullable();
            $t->text('feedback_text')->nullable(); $t->integer('star_rating')->default(3); $t->dateTime('submitted_at');
        });
        Schema::create('complaints', function (Blueprint $t) { $t->increments('complaint_id'); $t->text('complaint_text'); $t->string('category')->nullable(); $t->dateTime('created_at'); });
        Schema::create('sentiment_results', function (Blueprint $t) { $t->integer('feedback_id')->unique(); $t->string('sentiment_label'); });
        Schema::create('app_notifications', function (Blueprint $t) {
            $t->increments('notification_id'); $t->integer('user_id')->nullable(); $t->string('type'); $t->string('title'); $t->text('message');
            $t->string('reference_type')->nullable(); $t->integer('reference_id')->nullable(); $t->boolean('is_read')->default(false); $t->timestamps();
        });
        (require database_path('migrations/2026_11_14_000001_add_issue_analysis_to_feedback_and_complaints.php'))->up();
        (require database_path('migrations/2026_11_05_000001_create_doctor_service_table.php'))->up();

        DB::table('doctors')->insert([['doctor_id' => 1, 'doctor_name' => 'Doctor A'], ['doctor_id' => 2, 'doctor_name' => 'Doctor <b>B</b>']]);
        DB::table('doctor_service')->insert([['doctor_id' => 1, 'service_id' => 1], ['doctor_id' => 2, 'service_id' => 2]]);
        DB::table('schedule_visit')->insert([
            ['visit_id' => 1, 'doctor_id' => 1, 'service_type' => 'Consultation'],
            ['visit_id' => 2, 'doctor_id' => 2, 'service_type' => 'Pediatrics'],
        ]);
        Http::fake(fn ($request) => Http::response(['details' => array_map(function ($item) {
            $categories = str_contains($item['text'], 'wait') ? ['waiting_time'] : [];
            return ['id' => $item['id'], 'source' => $item['source'], 'matched_categories' => $categories,
                'findings' => array_map(fn ($c) => ['category' => $c, 'reported_reason' => 'x'], $categories)];
        }, $request['items'])]));

        // Doctor A: the same complaint from four patients in four different weeks.
        foreach (['2026-10-01', '2026-10-08', '2026-10-15', '2026-10-20'] as $i => $date) {
            $this->review(1, $i + 1, $date, 2, 'Long wait again', 'Negative');
        }
        // Doctor B: happy patients.
        foreach ([10, 11, 12] as $i => $patient) {
            $this->review(2, $patient, '2026-10-1' . $i, 5, 'Very good', 'Positive');
        }
        // A review with no visit link.
        $this->review(null, 99, '2026-10-05', 1, 'wait', 'Negative');
    }

    private function review(?int $visit, int $patient, string $date, int $rating, string $text, string $sentiment): void
    {
        $id = DB::table('feedback')->insertGetId(['visit_id' => $visit, 'patient_id' => $patient, 'feedback_text' => $text,
            'star_rating' => $rating, 'submitted_at' => "{$date} 10:00:00"], 'feedback_id');
        DB::table('sentiment_results')->insert(['feedback_id' => $id, 'sentiment_label' => $sentiment]);
    }

    public function test_page_data_compares_doctors_and_flags_the_recurring_complaint(): void
    {
        $data = app(DoctorComparisonService::class)->page(Request::create('/admin_acc/feedback/doctors'));

        $this->assertSame(1, $data['unlinked']);
        $doctors = array_column($data['comparison']['doctors'], null, 'doctor_id');
        $this->assertSame(4, $doctors[1]['rated']);
        $this->assertEqualsWithDelta(2.0, $doctors[1]['average'], 0.0001);
        $this->assertFalse($doctors[1]['reliable'], 'four reviews is below the minimum');
        $this->assertSame(['waiting_time' => 4], $doctors[1]['categories']);

        $recurring = array_column($data['recurring'], null, 'type');
        $this->assertSame(4, $recurring['doctor']['reviews']);
        $this->assertSame(4, $recurring['doctor']['patients']);
        $this->assertSame('waiting_time', $recurring['service']['category']);
        $this->assertSame('Consultation', $recurring['service']['entity']);
    }

    public function test_specialty_filter_limits_the_doctor_rows(): void
    {
        $data = app(DoctorComparisonService::class)->page(Request::create('/x', 'GET', ['specialty' => 'Pediatrics']));
        $this->assertSame([2], array_column($data['comparison']['doctors'], 'doctor_id'));
    }

    public function test_admin_page_renders_and_escapes_doctor_names(): void
    {
        $this->withoutVite();
        $this->actingAs((new \App\Models\admin_models\User([
            'name' => 'Test Admin', 'email' => 'admin@example.test', 'user_role' => 'Admin',
        ]))->forceFill(['status' => 'active']));

        $response = $this->get('/admin_acc/feedback/doctors');

        $response->assertOk();
        $response->assertSee('Doctor Rating Comparison');
        $response->assertSee('Recurring complaints');
        $response->assertSee('Waiting Time');
        $response->assertSee('Doctor A');
        $response->assertSee('Doctor &lt;b&gt;B&lt;/b&gt;', false);
        $response->assertDontSee('Doctor <b>B</b>', false);
        $response->assertSee('Low sample');
    }

    public function test_page_rejects_unknown_period_values(): void
    {
        $this->withoutVite();
        $this->actingAs((new \App\Models\admin_models\User([
            'name' => 'Test Admin', 'email' => 'admin@example.test', 'user_role' => 'Admin',
        ]))->forceFill(['status' => 'active']));

        $this->get('/admin_acc/feedback/doctors?days=7')->assertSessionHasErrors('days');
    }

    public function test_recurring_command_notifies_once_per_pattern(): void
    {
        $this->artisan('issues:recurring --notify')->assertSuccessful();
        $this->assertSame(2, DB::table('app_notifications')->count());
        $this->assertSame(1, DB::table('app_notifications')->where('title', 'like', '%Doctor A%')->count());

        $this->artisan('issues:recurring --notify')->assertSuccessful();
        $this->assertSame(2, DB::table('app_notifications')->count(), 'no duplicate alert for the same pattern');
    }

    public function test_review_sheet_hides_system_answers_and_keeps_them_in_the_key(): void
    {
        $dir = sys_get_temp_dir() . '/issue-review-' . uniqid();
        $this->artisan('issues:review-sheet', ['--dir' => $dir, '--limit' => 50, '--gated' => 5, '--seed' => 1])->assertSuccessful();

        $sheet = file_get_contents($dir . '/review_sheet.csv');
        $key = file_get_contents($dir . '/answer_key.csv');
        $this->assertStringContainsString('Long wait again', $sheet);
        $this->assertStringNotContainsString('waiting_time', $sheet, 'reviewers must not see system categories');
        $this->assertStringContainsString('waiting_time', $key);
        $this->assertStringContainsString('Very good', $sheet, 'unanalyzed positive comments are sampled to measure missed negatives');
        $this->assertStringContainsString(',no,', $key);
        $this->assertFileExists($dir . '/INSTRUCTIONS.txt');
        File::deleteDirectory($dir);
    }
}