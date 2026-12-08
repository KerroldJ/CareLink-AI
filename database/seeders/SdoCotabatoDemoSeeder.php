<?php

namespace Database\Seeders;

use App\Enums\AppointmentMode;
use App\Enums\AppointmentStatus;
use App\Enums\AppointmentType;
use App\Enums\CaseSource;
use App\Enums\CaseStatus;
use App\Enums\InterventionStatus;
use App\Enums\PriorityLevel;
use App\Enums\ReferralDirection;
use App\Enums\ReferralStatus;
use App\Enums\ResourceCategory;
use App\Enums\SchoolActivityType;
use App\Enums\SchoolLevel;
use App\Enums\ScreeningDomain;
use App\Enums\UserRole;
use App\Models\CaseStatusLog;
use App\Models\ClassSchedule;
use App\Models\ConsultationSession;
use App\Models\CounselorAvailability;
use App\Models\GradeLevel;
use App\Models\GuidanceAppointment;
use App\Models\GuidanceCase;
use App\Models\GuidanceReferral;
use App\Models\InterventionPlan;
use App\Models\LearnerProfile;
use App\Models\SchoolActivity;
use App\Models\ScreeningInstrument;
use App\Models\ScreeningSubmission;
use App\Models\Section;
use App\Models\SelfHelpResource;
use App\Models\SevereCaseAlert;
use App\Models\Tenant;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class SdoCotabatoDemoSeeder extends Seeder
{
    /**
     * Seed realistic Schools Division Office of Cotabato campuses, schedules, screenings,
     * cases, appointments, anonymized severe alerts, and self-help guides idempotently.
     */
    public function run(): void
    {
        $this->call([
            RoleAndPermissionSeeder::class,
            ScreeningInstrumentSeeder::class,
            AdminUserSeeder::class,
            TenantAccountSeeder::class,
        ]);

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $admin = User::query()->where('email', 'admin@carelink.edu')->first();

        $this->seedSelfHelpResources($admin);

        $schools = [
            [
                'slug' => 'kabacan-nhs',
                'name' => 'Kabacan National High School',
                'code' => 'CL-KNHS',
                'school_id_code' => '304410',
                'municipality' => 'Kabacan',
                'district' => 'Kabacan North',
                'school_level' => SchoolLevel::Integrated,
                'grade_name' => 'Grade 10',
                'grade_band' => SchoolLevel::JuniorHigh,
                'section_name' => 'Rizal',
                'lat' => 7.1105,
                'lng' => 124.8289,
                'urgent_count' => 3,
                'moderate_count' => 3,
                'low_count' => 2,
            ],
            [
                'slug' => 'midsayap-pilot-es',
                'name' => 'Midsayap Pilot Elementary School',
                'code' => 'CL-MPES',
                'school_id_code' => '130412',
                'municipality' => 'Midsayap',
                'district' => 'Midsayap Central',
                'school_level' => SchoolLevel::Elementary,
                'grade_name' => 'Grade 6',
                'grade_band' => SchoolLevel::Elementary,
                'section_name' => 'Sampaguita',
                'lat' => 7.1904,
                'lng' => 124.5326,
                'urgent_count' => 2,
                'moderate_count' => 2,
                'low_count' => 2,
            ],
            [
                'slug' => 'mlang-nhs',
                'name' => "M'lang National High School",
                'code' => 'CL-MNHS',
                'school_id_code' => '304425',
                'municipality' => "M'lang",
                'district' => "M'lang South",
                'school_level' => SchoolLevel::JuniorHigh,
                'grade_name' => 'Grade 9',
                'grade_band' => SchoolLevel::JuniorHigh,
                'section_name' => 'Mabini',
                'lat' => 6.9467,
                'lng' => 124.8781,
                'urgent_count' => 2,
                'moderate_count' => 3,
                'low_count' => 1,
            ],
            [
                'slug' => 'carmen-nhs',
                'name' => 'Carmen National High School',
                'code' => 'CL-CNHS',
                'school_id_code' => '304431',
                'municipality' => 'Carmen',
                'district' => 'Carmen West',
                'school_level' => SchoolLevel::SeniorHigh,
                'grade_name' => 'Grade 12',
                'grade_band' => SchoolLevel::SeniorHigh,
                'section_name' => 'HUMSS-A',
                'lat' => 7.2041,
                'lng' => 124.7913,
                'urgent_count' => 1,
                'moderate_count' => 2,
                'low_count' => 2,
            ],
            [
                'slug' => 'makilala-central-es',
                'name' => 'Makilala Central Elementary School',
                'code' => 'CL-MCES',
                'school_id_code' => '130445',
                'municipality' => 'Makilala',
                'district' => 'Makilala North',
                'school_level' => SchoolLevel::Elementary,
                'grade_name' => 'Grade 5',
                'grade_band' => SchoolLevel::Elementary,
                'section_name' => 'Acacia',
                'lat' => 6.9612,
                'lng' => 125.0842,
                'urgent_count' => 1,
                'moderate_count' => 1,
                'low_count' => 2,
            ],
            [
                'slug' => 'tulunan-nhs',
                'name' => 'Tulunan National High School',
                'code' => 'CL-TNHS',
                'school_id_code' => '304458',
                'municipality' => 'Tulunan',
                'district' => 'Tulunan Central',
                'school_level' => SchoolLevel::Integrated,
                'grade_name' => 'Grade 11',
                'grade_band' => SchoolLevel::SeniorHigh,
                'section_name' => 'ABM-A',
                'lat' => 6.8359,
                'lng' => 124.8834,
                'urgent_count' => 0,
                'moderate_count' => 2,
                'low_count' => 2,
            ],
        ];

        foreach ($schools as $index => $school) {
            $tenant = Tenant::query()->firstOrCreate(
                ['slug' => $school['slug']],
                [
                    'name' => $school['name'],
                    'code' => $school['code'],
                    'school_id_code' => $school['school_id_code'],
                    'address' => "Poblacion, {$school['municipality']}, Cotabato",
                    'municipality' => $school['municipality'],
                    'district' => $school['district'],
                    'school_level' => $school['school_level']->value,
                    'latitude' => $school['lat'],
                    'longitude' => $school['lng'],
                    'contact_email' => "guidance@{$school['slug']}.deped-cotabato.edu.ph",
                    'contact_phone' => '+63 917 550 '.str_pad((string) (1000 + $index), 4, '0', STR_PAD_LEFT),
                    'is_active' => true,
                ],
            );

            $grade = GradeLevel::query()->firstOrCreate(
                ['tenant_id' => $tenant->getKey(), 'name' => $school['grade_name']],
                ['school_level' => $school['grade_band']->value, 'sort_order' => 10 + $index],
            );

            $section = Section::query()->firstOrCreate([
                'tenant_id' => $tenant->getKey(),
                'grade_level_id' => $grade->getKey(),
                'name' => $school['section_name'],
            ]);

            $this->seedUser(
                email: "principal@{$school['slug']}.edu.ph",
                role: UserRole::Principal,
                attributes: [
                    'tenant_id' => $tenant->getKey(),
                    'name' => "Principal ({$school['municipality']})",
                    'employee_id' => "SDO-P-{$school['school_id_code']}",
                    'password' => 'password',
                ],
            );

            $counselor = $this->seedUser(
                email: "counselor@{$school['slug']}.edu.ph",
                role: UserRole::Counselor,
                attributes: [
                    'tenant_id' => $tenant->getKey(),
                    'name' => "Guidance Associate ({$school['municipality']})",
                    'employee_id' => "SDO-GA-{$school['school_id_code']}",
                    'password' => 'password',
                ],
            );

            $adviser = $this->seedUser(
                email: "adviser@{$school['slug']}.edu.ph",
                role: UserRole::Adviser,
                attributes: [
                    'tenant_id' => $tenant->getKey(),
                    'name' => "Class Adviser ({$school['section_name']})",
                    'employee_id' => "SDO-CA-{$school['school_id_code']}",
                    'password' => 'password',
                ],
            );

            if ($section->adviser_id === null) {
                $section->forceFill(['adviser_id' => $adviser->getKey()])->save();
            }

            $this->seedCampusSchedules($tenant, $section, $counselor);

            $learners = [];
            for ($l = 1; $l <= 3; $l++) {
                $learner = $this->seedUser(
                    email: "learner{$l}@{$school['slug']}.edu.ph",
                    role: UserRole::Student,
                    attributes: [
                        'tenant_id' => $tenant->getKey(),
                        'name' => "{$school['municipality']} Learner {$l}",
                        'student_id_number' => "{$school['school_id_code']}-0{$l}",
                        'grade_level_id' => $grade->getKey(),
                        'section_id' => $section->getKey(),
                        'grade_level' => $grade->name,
                        'section' => $section->name,
                        'password' => 'password',
                    ],
                );

                LearnerProfile::query()->firstOrCreate(
                    ['user_id' => $learner->getKey()],
                    [
                        'tenant_id' => $tenant->getKey(),
                        'lrn' => '12080'.str_pad((string) (($index + 1) * 100000 + $l), 7, '0', STR_PAD_LEFT),
                        'birthdate' => '2011-04-10',
                        'sex' => $l % 2 === 0 ? 'male' : 'female',
                        'guardian_name' => "Guardian of Learner {$l}",
                        'guardian_relationship' => 'Mother',
                        'guardian_phone' => '+63 917 800 '.str_pad((string) ($index * 10 + $l), 4, '0', STR_PAD_LEFT),
                        'home_address' => "Barangay Poblacion, {$school['municipality']}, Cotabato",
                        'parental_consent_signed_at' => now()->subDays(15),
                    ],
                );

                $learners[] = $learner;
            }

            // Seed multi-month screening, case, appointment, and alert records once per school
            if (! ScreeningSubmission::query()->where('tenant_id', $tenant->getKey())->exists()) {
                $this->seedSchoolWorkflowMetrics(
                    tenant: $tenant,
                    schoolBand: $school['grade_band'],
                    counselor: $counselor,
                    adviser: $adviser,
                    learners: $learners,
                    urgentCount: $school['urgent_count'],
                    moderateCount: $school['moderate_count'],
                    lowCount: $school['low_count'],
                    seedOffset: $index,
                );
            }
        }

        // Also seed sample screening, case, appointment, and referral records on default CareLink Main Campus
        $mainTenant = Tenant::query()->where('slug', 'carelink-main-campus')->first();
        $mainCounselor = User::query()->where('email', 'counselor@carelink.edu')->first();
        $mainAdviser = User::query()->where('email', 'adviser@carelink.edu')->first();
        $mainLearner = User::query()->where('email', 'student@carelink.edu')->first();

        if (
            $mainTenant !== null
            && $mainCounselor !== null
            && $mainAdviser !== null
            && $mainLearner !== null
            && ! ScreeningSubmission::query()->where('tenant_id', $mainTenant->getKey())->exists()
        ) {
            $this->seedSchoolWorkflowMetrics(
                tenant: $mainTenant,
                schoolBand: SchoolLevel::JuniorHigh,
                counselor: $mainCounselor,
                adviser: $mainAdviser,
                learners: [$mainLearner],
                urgentCount: 1,
                moderateCount: 2,
                lowCount: 1,
                seedOffset: 99,
            );
        }
    }

    /**
     * Seed curated grade-appropriate self-help coping guides and Philippine crisis hotlines.
     */
    private function seedSelfHelpResources(?User $author): void
    {
        $guides = [
            [
                'slug' => '5-4-3-2-1-grounding-for-calm',
                'title' => '5-4-3-2-1 Grounding Exercise for Calm Moments',
                'category' => ResourceCategory::StressAnxiety->value,
                'school_level' => 'all',
                'summary' => 'A gentle 2-minute sensory exercise to slow down anxious thoughts before class or exams.',
                'reading_minutes' => 2,
                'is_featured' => true,
                'content' => "Whenever your heart races or worries feel overwhelming, pause and gently notice:\n\n• 5 things you can SEE around the room\n• 4 things you can TOUCH (your desk, sleeves, chair)\n• 3 things you can HEAR right now\n• 2 things you can SMELL\n• 1 slow, deep breath out\n\nRemember: You do not have to solve everything in this moment. Your School Guidance Office is always a safe place to check in.",
            ],
            [
                'slug' => 'managing-exam-pressure-study-rhythm',
                'title' => 'Managing Exam Pressure with Healthy Study Rhythms',
                'category' => ResourceCategory::StudySkills->value,
                'school_level' => SchoolLevel::JuniorHigh->value,
                'summary' => 'Practical 25-minute focus blocks and sleep-friendly habits to prevent academic burnout.',
                'reading_minutes' => 4,
                'is_featured' => true,
                'content' => "Heavy exam weeks can make sleep and focus feel impossible. Try this gentle rhythm:\n\n1. Study for 25 minutes on one topic, then take a 5-minute stretch break away from screens.\n2. Write down the 3 most important lessons first instead of re-reading every page.\n3. Protect at least 8 hours of sleep — memory consolidates while you rest.\n4. Ask your teacher or School Guidance Associate early when workload feels too heavy.",
            ],
            [
                'slug' => 'senior-high-burnout-career-clarity',
                'title' => 'Navigating Senior High Stress & Future Readiness',
                'category' => ResourceCategory::StressAnxiety->value,
                'school_level' => SchoolLevel::SeniorHigh->value,
                'summary' => 'Coping strategies for strand deadlines, research projects, and college or career uncertainty.',
                'reading_minutes' => 5,
                'is_featured' => false,
                'content' => "Feeling pressured about grades, research defenses, and what comes after graduation is deeply normal.\n\n• Separate what you can control today (one assignment step) from long-term unknowns.\n• Schedule regular breaks and talk honestly with trusted mentors.\n• Book a confidential consultation with your School Guidance Associate for both emotional support and career planning.",
            ],
            [
                'slug' => 'feeling-weather-report-elementary',
                'title' => 'My Feelings Weather Report (For Young Learners)',
                'category' => ResourceCategory::EmotionalRegulation->value,
                'school_level' => SchoolLevel::Elementary->value,
                'summary' => 'A fun, easy way to name big feelings like sunny, cloudy, rainy, or stormy days.',
                'reading_minutes' => 3,
                'is_featured' => true,
                'content' => "Every feeling is okay to have — just like the weather!\n\n• Sunny: Happy, excited, calm\n• Cloudy: Tired or a little worried\n• Rainy: Sad or missing someone\n• Stormy: Very angry or scared\n\nWhen you have a rainy or stormy day, tell a trusted grown-up, your Class Adviser, or your Guidance Teacher so they can help you feel safe.",
            ],
            [
                'slug' => 'handling-peer-conflict-and-bullying',
                'title' => 'Standing Safe: Handling Peer Conflict & Bullying',
                'category' => ResourceCategory::PeerRelationships->value,
                'school_level' => 'all',
                'summary' => 'Know your rights under DepEd Child Protection Policy and how to seek safe support.',
                'reading_minutes' => 4,
                'is_featured' => false,
                'content' => "Every learner has the right to feel safe and respected at school and online.\n\n• If someone teases, threatens, or excludes you repeatedly, it is never your fault.\n• Save evidence if it happens online and avoid responding in anger.\n• Use CareLink-AI's confidential Counseling Request or speak with your School Guidance Associate right away.",
            ],
            [
                'slug' => 'philippines-cotabato-crisis-support-hotlines',
                'title' => 'Verified Philippine & Cotabato Support Hotlines',
                'category' => ResourceCategory::CrisisHotlines->value,
                'school_level' => 'all',
                'summary' => '24/7 confidential helplines and local school/RHU support channels when you need immediate help.',
                'reading_minutes' => 2,
                'is_featured' => true,
                'content' => "If you or a friend feel unsafe or need someone to talk to immediately:\n\n• National Center for Mental Health (NCMH) Crisis Hotline: 1553 (Luzon/nationwide landline toll-free)\n• NCMH Mobile Hotlines: 0917-899-8727 | 0966-351-4518 | 0908-639-2672\n• Hopeline Philippines: (02) 8804-4673 | 0917-558-4673\n• School Guidance Office: Submit a confidential Well-Being Check-In or Request Counseling directly in CareLink-AI.",
            ],
        ];

        foreach ($guides as $guide) {
            SelfHelpResource::query()->updateOrCreate(
                ['slug' => $guide['slug']],
                [
                    ...$guide,
                    'is_published' => true,
                    'created_by' => $author?->getKey(),
                ],
            );
        }
    }

    private function seedCampusSchedules(Tenant $tenant, Section $section, User $counselor): void
    {
        $periods = [
            ['start' => '08:00:00', 'end' => '09:00:00', 'subject' => 'Mathematics', 'core' => true],
            ['start' => '09:00:00', 'end' => '10:00:00', 'subject' => 'Science', 'core' => true],
            ['start' => '10:15:00', 'end' => '11:15:00', 'subject' => 'English', 'core' => true],
            ['start' => '13:30:00', 'end' => '14:30:00', 'subject' => 'Homeroom Guidance', 'core' => false],
        ];

        for ($day = 1; $day <= 5; $day++) {
            foreach ($periods as $p) {
                ClassSchedule::query()->firstOrCreate(
                    [
                        'tenant_id' => $tenant->getKey(),
                        'section_id' => $section->getKey(),
                        'day_of_week' => $day,
                        'start_time' => $p['start'],
                    ],
                    [
                        'end_time' => $p['end'],
                        'subject_name' => $p['subject'],
                        'teacher_name' => 'Faculty Member',
                        'is_core_subject' => $p['core'],
                    ],
                );
            }

            CounselorAvailability::query()->firstOrCreate(
                [
                    'tenant_id' => $tenant->getKey(),
                    'counselor_id' => $counselor->getKey(),
                    'day_of_week' => $day,
                    'start_time' => '08:00:00',
                ],
                [
                    'end_time' => '12:00:00',
                    'slot_duration_minutes' => 45,
                    'is_active' => true,
                ],
            );

            CounselorAvailability::query()->firstOrCreate(
                [
                    'tenant_id' => $tenant->getKey(),
                    'counselor_id' => $counselor->getKey(),
                    'day_of_week' => $day,
                    'start_time' => '13:00:00',
                ],
                [
                    'end_time' => '16:30:00',
                    'slot_duration_minutes' => 45,
                    'is_active' => true,
                ],
            );
        }

        SchoolActivity::query()->firstOrCreate(
            [
                'tenant_id' => $tenant->getKey(),
                'title' => 'Quarterly Assessment Week',
            ],
            [
                'activity_type' => SchoolActivityType::Exam->value,
                'description' => 'Campus-wide quarterly examinations.',
                'starts_at' => now()->addDays(12)->setTime(7, 30),
                'ends_at' => now()->addDays(13)->setTime(16, 0),
                'blocks_counseling' => true,
            ],
        );
    }

    /**
     * @param  list<User>  $learners
     */
    private function seedSchoolWorkflowMetrics(
        Tenant $tenant,
        SchoolLevel $schoolBand,
        User $counselor,
        User $adviser,
        array $learners,
        int $urgentCount,
        int $moderateCount,
        int $lowCount,
        int $seedOffset,
    ): void {
        $instrument = ScreeningInstrument::query()
            ->where('school_level', $schoolBand->value)
            ->first()
            ?? ScreeningInstrument::query()->firstOrFail();

        $allTiers = [
            ...array_fill(0, $urgentCount, PriorityLevel::HighUrgent),
            ...array_fill(0, $moderateCount, PriorityLevel::Moderate),
            ...array_fill(0, $lowCount, PriorityLevel::Low),
        ];

        $lifecycleCycle = [
            CaseStatus::ScreenedOrReferred,
            CaseStatus::Scheduled,
            CaseStatus::InitialConsultation,
            CaseStatus::ActiveIntervention,
            CaseStatus::ExternalReferralOrFollowUp,
            CaseStatus::ResolvedClosed,
        ];

        foreach ($allTiers as $idx => $priority) {
            $learner = $learners[$idx % count($learners)];
            $submittedAt = CarbonImmutable::now()->subDays(($idx * 11) + ($seedOffset % 7) + 1);

            $domainScores = match ($priority) {
                PriorityLevel::HighUrgent => [
                    ScreeningDomain::Emotional->value => 82,
                    ScreeningDomain::Academic->value => 72,
                    ScreeningDomain::SocialPeer->value => 55,
                    ScreeningDomain::Family->value => 60,
                    ScreeningDomain::SafetyCrisis->value => 75,
                ],
                PriorityLevel::Moderate => [
                    ScreeningDomain::Emotional->value => 54,
                    ScreeningDomain::Academic->value => 62,
                    ScreeningDomain::SocialPeer->value => 40,
                    ScreeningDomain::Family->value => 35,
                    ScreeningDomain::SafetyCrisis->value => 0,
                ],
                PriorityLevel::Low => [
                    ScreeningDomain::Emotional->value => 18,
                    ScreeningDomain::Academic->value => 25,
                    ScreeningDomain::SocialPeer->value => 15,
                    ScreeningDomain::Family->value => 12,
                    ScreeningDomain::SafetyCrisis->value => 0,
                ],
            };

            $score = match ($priority) {
                PriorityLevel::HighUrgent => 78,
                PriorityLevel::Moderate => 49,
                PriorityLevel::Low => 18,
            };

            $submission = ScreeningSubmission::query()->create([
                'tenant_id' => $tenant->getKey(),
                'learner_id' => $learner->getKey(),
                'screening_instrument_id' => $instrument->getKey(),
                'school_level' => $schoolBand->value,
                'learner_reflection' => $priority === PriorityLevel::HighUrgent
                    ? 'Feeling overwhelmed lately and would appreciate talking privately with a counselor.'
                    : null,
                'domain_scores' => $domainScores,
                'normalized_score' => $score,
                'priority_level' => $priority->value,
                'priority_weight' => $priority->weight(),
                'ai_triage_summary' => "Seeded {$priority->label()} screening evaluation for {$schoolBand->label()} learner.",
                'ai_priority_factors' => $priority === PriorityLevel::HighUrgent
                    ? ['Safety override triggered: immediate review recommended', 'High distress indicator in Emotional Well-Being (82/100)']
                    : ['Moderate support need in Academic Stress (62/100)'],
                'recommended_response_window' => $priority->recommendedWindow(),
                'reviewed_by' => $idx > 0 ? $counselor->getKey() : null,
                'reviewed_at' => $idx > 0 ? $submittedAt->addHours(5) : null,
                'submitted_at' => $submittedAt,
            ]);

            if ($priority === PriorityLevel::HighUrgent) {
                SevereCaseAlert::query()->create([
                    'tenant_id' => $tenant->getKey(),
                    'screening_submission_id' => $submission->getKey(),
                    'alert_code' => sprintf('ALERT-%s-%02d%02d', strtoupper(substr($tenant->code, -4)), $seedOffset, $idx + 1),
                    'priority_level' => PriorityLevel::HighUrgent->value,
                    'grade_band' => $schoolBand->value,
                    'concern_domains' => [ScreeningDomain::Emotional->value, ScreeningDomain::SafetyCrisis->value],
                    'summary_message' => "High/Urgent well-being screening flag recorded in {$schoolBand->label()} band. Routed to campus School Guidance Associate for immediate triage (anonymized per RA 12080).",
                ]);
            }

            if ($priority !== PriorityLevel::Low) {
                $caseStage = $lifecycleCycle[($idx + $seedOffset) % count($lifecycleCycle)];

                $case = GuidanceCase::query()->create([
                    'tenant_id' => $tenant->getKey(),
                    'case_code' => sprintf('CASE-%s-%02d%02d', strtoupper(substr($tenant->code, -4)), $seedOffset, $idx + 1),
                    'learner_id' => $learner->getKey(),
                    'counselor_id' => $counselor->getKey(),
                    'screening_submission_id' => $submission->getKey(),
                    'source' => CaseSource::Screening->value,
                    'priority_level' => $priority->value,
                    'status' => $caseStage->value,
                    'primary_concern_domain' => $priority === PriorityLevel::HighUrgent
                        ? ScreeningDomain::Emotional->value
                        : ScreeningDomain::Academic->value,
                    'resolution_category' => $caseStage === CaseStatus::ResolvedClosed ? 'Goals Met' : null,
                    'opened_at' => $submittedAt,
                    'closed_at' => $caseStage === CaseStatus::ResolvedClosed ? $submittedAt->addDays(7) : null,
                ]);

                CaseStatusLog::query()->create([
                    'guidance_case_id' => $case->getKey(),
                    'changed_by' => $counselor->getKey(),
                    'from_status' => null,
                    'to_status' => $caseStage->value,
                    'note' => 'Demo case initialized for SDO Cotabato analytics.',
                ]);

                if ($caseStage->stepOrder() >= 3) {
                    ConsultationSession::query()->create([
                        'tenant_id' => $tenant->getKey(),
                        'guidance_case_id' => $case->getKey(),
                        'counselor_id' => $counselor->getKey(),
                        'conducted_at' => $submittedAt->addDays(1),
                        'duration_minutes' => 45,
                        'modality' => AppointmentMode::InPerson->value,
                        'session_notes' => 'Confidential consultation conducted in the School Guidance Office. Reviewed coping strengths and classroom support adjustments.',
                        'assessment_summary' => 'Learner responsive to structured check-in strategies.',
                    ]);
                }

                if ($caseStage->stepOrder() >= 4) {
                    $completed = $caseStage === CaseStatus::ResolvedClosed || $idx % 2 === 0;
                    InterventionPlan::query()->create([
                        'tenant_id' => $tenant->getKey(),
                        'guidance_case_id' => $case->getKey(),
                        'created_by' => $counselor->getKey(),
                        'goal' => 'Strengthen daily stress-coping routine and academic confidence',
                        'strategy' => 'Weekly 15-minute grounding exercises and study check-in with guidance associate',
                        'target_date' => now()->addWeeks(2)->format('Y-m-d'),
                        'status' => $completed ? InterventionStatus::Completed->value : InterventionStatus::InProgress->value,
                        'outcome_notes' => $completed ? 'Positive improvement observed during follow-up check-in.' : null,
                        'completed_at' => $completed ? now()->subDay() : null,
                    ]);
                }
            }
        }

        // Seed 1 upcoming and 1 completed conflict-free appointment + 1 inbound referral per school
        $primaryLearner = $learners[0];
        $nextMonday = CarbonImmutable::parse('next monday')->setTime(13, 30);

        GuidanceAppointment::query()->create([
            'tenant_id' => $tenant->getKey(),
            'learner_id' => $primaryLearner->getKey(),
            'counselor_id' => $counselor->getKey(),
            'starts_at' => $nextMonday,
            'ends_at' => $nextMonday->addMinutes(45),
            'status' => AppointmentStatus::Scheduled->value,
            'appointment_type' => AppointmentType::Initial->value,
            'mode' => AppointmentMode::InPerson->value,
            'location' => 'School Guidance Office',
            'slot_rationale' => 'Avoids core subjects & exams (overlaps flexible period: Homeroom Guidance)',
            'excuse_pass_code' => sprintf('EXC-%s-%02dA', strtoupper(substr($tenant->code, -4)), $seedOffset),
            'adviser_notified_at' => now(),
        ]);

        GuidanceAppointment::query()->create([
            'tenant_id' => $tenant->getKey(),
            'learner_id' => $primaryLearner->getKey(),
            'counselor_id' => $counselor->getKey(),
            'starts_at' => now()->subDays(5)->setTime(14, 0),
            'ends_at' => now()->subDays(5)->setTime(14, 45),
            'status' => AppointmentStatus::Completed->value,
            'appointment_type' => AppointmentType::FollowUp->value,
            'mode' => AppointmentMode::InPerson->value,
            'location' => 'School Guidance Office',
            'slot_rationale' => 'Vacant period — zero class or exam conflicts',
            'excuse_pass_code' => sprintf('EXC-%s-%02dB', strtoupper(substr($tenant->code, -4)), $seedOffset),
            'adviser_notified_at' => now()->subDays(6),
        ]);

        GuidanceReferral::query()->create([
            'tenant_id' => $tenant->getKey(),
            'learner_id' => $primaryLearner->getKey(),
            'direction' => ReferralDirection::Inbound->value,
            'referred_by_id' => $adviser->getKey(),
            'observable_reason' => 'Observed fatigue and difficulty concentrating during afternoon classes.',
            'urgency' => PriorityLevel::Moderate->value,
            'status' => ReferralStatus::Pending->value,
        ]);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function seedUser(string $email, UserRole $role, array $attributes): User
    {
        $roleModel = Role::firstOrCreate([
            'name' => $role->value,
            'guard_name' => 'web',
        ]);

        $user = User::query()->firstOrCreate(
            ['email' => $email],
            $attributes,
        );

        if ($user->email_verified_at === null) {
            $user->forceFill(['email_verified_at' => now()])->save();
        }

        $user->syncRoles([$roleModel]);

        return $user;
    }
}
