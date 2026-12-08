<?php

namespace Database\Seeders;

use App\Enums\SchoolLevel;
use App\Enums\ScreeningDomain;
use App\Models\ScreeningInstrument;
use App\Models\ScreeningQuestion;
use Illuminate\Database\Seeder;

class ScreeningInstrumentSeeder extends Seeder
{
    /**
     * Seed grade-appropriate well-being check-in instruments for Elementary, JHS, and SHS idempotently.
     */
    public function run(): void
    {
        $standardFourPoint = [
            ['value' => 0, 'label' => 'Not at all'],
            ['value' => 1, 'label' => 'Sometimes'],
            ['value' => 2, 'label' => 'Often'],
            ['value' => 3, 'label' => 'Almost always'],
        ];

        $elementaryThreePoint = [
            ['value' => 0, 'label' => 'No / Rarely'],
            ['value' => 1, 'label' => 'Sometimes'],
            ['value' => 2, 'label' => 'Yes / A lot'],
        ];

        $elementaryPositiveScale = [
            ['value' => 0, 'label' => 'Hardly ever'],
            ['value' => 1, 'label' => 'Sometimes'],
            ['value' => 2, 'label' => 'Most days'],
        ];

        $instruments = [
            [
                'code' => 'ELEM-WB-V1',
                'title' => 'How Are You Feeling Today? (Elementary Check-In)',
                'school_level' => SchoolLevel::Elementary->value,
                'description' => 'A gentle, kid-friendly check-in to help your school guidance teacher know how to support you.',
                'questions' => [
                    [
                        'domain' => ScreeningDomain::Emotional->value,
                        'prompt' => 'Have you felt happy and calm during most days at school this week?',
                        'response_options' => $elementaryPositiveScale,
                        'weight' => 2,
                        'is_reverse_scored' => true,
                        'is_crisis_indicator' => false,
                    ],
                    [
                        'domain' => ScreeningDomain::Emotional->value,
                        'prompt' => 'Have you felt very worried, sad, or had tummy aches/headaches because of stress?',
                        'response_options' => $elementaryThreePoint,
                        'weight' => 2,
                        'is_reverse_scored' => false,
                        'is_crisis_indicator' => false,
                    ],
                    [
                        'domain' => ScreeningDomain::Academic->value,
                        'prompt' => 'Do you find it hard to finish classwork or understand lessons lately?',
                        'response_options' => $elementaryThreePoint,
                        'weight' => 1,
                        'is_reverse_scored' => false,
                        'is_crisis_indicator' => false,
                    ],
                    [
                        'domain' => ScreeningDomain::SocialPeer->value,
                        'prompt' => 'Has anyone teased, hurt, or left you out at school?',
                        'response_options' => $elementaryThreePoint,
                        'weight' => 2,
                        'is_reverse_scored' => false,
                        'is_crisis_indicator' => false,
                    ],
                    [
                        'domain' => ScreeningDomain::Family->value,
                        'prompt' => 'Do you have a trusted grown-up at home who listens when you are upset?',
                        'response_options' => $elementaryPositiveScale,
                        'weight' => 1,
                        'is_reverse_scored' => true,
                        'is_crisis_indicator' => false,
                    ],
                    [
                        'domain' => ScreeningDomain::SafetyCrisis->value,
                        'prompt' => 'Do you feel unsafe at school or at home and need to talk to a guidance teacher right away?',
                        'response_options' => $elementaryThreePoint,
                        'weight' => 3,
                        'is_reverse_scored' => false,
                        'is_crisis_indicator' => true,
                    ],
                ],
            ],
            [
                'code' => 'JHS-WB-V1',
                'title' => 'Junior High Well-Being & Support Check-In',
                'school_level' => SchoolLevel::JuniorHigh->value,
                'description' => 'Confidential periodic check-in covering emotional well-being, school workload, peer support, and safety.',
                'questions' => [
                    [
                        'domain' => ScreeningDomain::Emotional->value,
                        'prompt' => 'Over the past two weeks, how often have you felt overwhelmed, anxious, or unable to relax?',
                        'response_options' => $standardFourPoint,
                        'weight' => 2,
                        'is_reverse_scored' => false,
                        'is_crisis_indicator' => false,
                    ],
                    [
                        'domain' => ScreeningDomain::Emotional->value,
                        'prompt' => 'How often have you felt down, hopeless, or lost interest in activities you usually enjoy?',
                        'response_options' => $standardFourPoint,
                        'weight' => 2,
                        'is_reverse_scored' => false,
                        'is_crisis_indicator' => false,
                    ],
                    [
                        'domain' => ScreeningDomain::Academic->value,
                        'prompt' => 'How often has schoolwork, exams, or pressure about grades caused you heavy stress or sleep loss?',
                        'response_options' => $standardFourPoint,
                        'weight' => 2,
                        'is_reverse_scored' => false,
                        'is_crisis_indicator' => false,
                    ],
                    [
                        'domain' => ScreeningDomain::SocialPeer->value,
                        'prompt' => 'How often have you experienced bullying, peer conflict, or feeling isolated from classmates?',
                        'response_options' => $standardFourPoint,
                        'weight' => 2,
                        'is_reverse_scored' => false,
                        'is_crisis_indicator' => false,
                    ],
                    [
                        'domain' => ScreeningDomain::Family->value,
                        'prompt' => 'How often have family pressures, financial worries, or conflicts at home made it hard to focus in school?',
                        'response_options' => $standardFourPoint,
                        'weight' => 1,
                        'is_reverse_scored' => false,
                        'is_crisis_indicator' => false,
                    ],
                    [
                        'domain' => ScreeningDomain::SafetyCrisis->value,
                        'prompt' => 'Have you felt unsafe, experienced abuse, or had thoughts of hurting yourself recently?',
                        'response_options' => $standardFourPoint,
                        'weight' => 3,
                        'is_reverse_scored' => false,
                        'is_crisis_indicator' => true,
                    ],
                ],
            ],
            [
                'code' => 'SHS-WB-V1',
                'title' => 'Senior High Wellness, Stress & Readiness Check-In',
                'school_level' => SchoolLevel::SeniorHigh->value,
                'description' => 'Confidential check-in focused on senior high stress management, emotional resilience, career pressure, and safety.',
                'questions' => [
                    [
                        'domain' => ScreeningDomain::Emotional->value,
                        'prompt' => 'Over the past two weeks, how often have you felt emotionally exhausted, anxious, or persistently low?',
                        'response_options' => $standardFourPoint,
                        'weight' => 2,
                        'is_reverse_scored' => false,
                        'is_crisis_indicator' => false,
                    ],
                    [
                        'domain' => ScreeningDomain::Academic->value,
                        'prompt' => 'How often do strand requirements, research deadlines, or college/career worries feel unmanageable?',
                        'response_options' => $standardFourPoint,
                        'weight' => 2,
                        'is_reverse_scored' => false,
                        'is_crisis_indicator' => false,
                    ],
                    [
                        'domain' => ScreeningDomain::SocialPeer->value,
                        'prompt' => 'How often do you feel disconnected from peers or lack someone you can safely confide in?',
                        'response_options' => $standardFourPoint,
                        'weight' => 1,
                        'is_reverse_scored' => false,
                        'is_crisis_indicator' => false,
                    ],
                    [
                        'domain' => ScreeningDomain::Family->value,
                        'prompt' => 'How often are responsibilities or expectations at home affecting your mental well-being or attendance?',
                        'response_options' => $standardFourPoint,
                        'weight' => 2,
                        'is_reverse_scored' => false,
                        'is_crisis_indicator' => false,
                    ],
                    [
                        'domain' => ScreeningDomain::Emotional->value,
                        'prompt' => 'How often have you struggled with sleep, appetite, or concentration due to ongoing stress?',
                        'response_options' => $standardFourPoint,
                        'weight' => 2,
                        'is_reverse_scored' => false,
                        'is_crisis_indicator' => false,
                    ],
                    [
                        'domain' => ScreeningDomain::SafetyCrisis->value,
                        'prompt' => 'Have you felt in immediate danger, experienced harm, or had thoughts of self-harm?',
                        'response_options' => $standardFourPoint,
                        'weight' => 3,
                        'is_reverse_scored' => false,
                        'is_crisis_indicator' => true,
                    ],
                ],
            ],
            [
                'code' => 'COL-WB-V1',
                'title' => 'College Wellness, Academic Stress & Resilience Check-In',
                'school_level' => SchoolLevel::College->value,
                'description' => 'Confidential check-in designed for college students covering emotional resilience, coursework load, social support, family/financial pressures, and safety.',
                'questions' => [
                    [
                        'domain' => ScreeningDomain::Emotional->value,
                        'prompt' => 'Over the past two weeks, how often have you felt emotionally burnt out, anxious, or persistently low?',
                        'response_options' => $standardFourPoint,
                        'weight' => 2,
                        'is_reverse_scored' => false,
                        'is_crisis_indicator' => false,
                    ],
                    [
                        'domain' => ScreeningDomain::Academic->value,
                        'prompt' => 'How often do major coursework loads, thesis/practicum deadlines, or academic expectations feel unmanageable?',
                        'response_options' => $standardFourPoint,
                        'weight' => 2,
                        'is_reverse_scored' => false,
                        'is_crisis_indicator' => false,
                    ],
                    [
                        'domain' => ScreeningDomain::SocialPeer->value,
                        'prompt' => 'How often do you feel isolated from classmates or lack a supportive network on campus?',
                        'response_options' => $standardFourPoint,
                        'weight' => 1,
                        'is_reverse_scored' => false,
                        'is_crisis_indicator' => false,
                    ],
                    [
                        'domain' => ScreeningDomain::Family->value,
                        'prompt' => 'How often are family responsibilities, living conditions, or financial pressures affecting your mental well-being or studies?',
                        'response_options' => $standardFourPoint,
                        'weight' => 2,
                        'is_reverse_scored' => false,
                        'is_crisis_indicator' => false,
                    ],
                    [
                        'domain' => ScreeningDomain::Emotional->value,
                        'prompt' => 'How often have you struggled with sleep, appetite, or focus due to ongoing stress?',
                        'response_options' => $standardFourPoint,
                        'weight' => 2,
                        'is_reverse_scored' => false,
                        'is_crisis_indicator' => false,
                    ],
                    [
                        'domain' => ScreeningDomain::SafetyCrisis->value,
                        'prompt' => 'Have you felt in immediate danger, experienced harm, or had thoughts of self-harm?',
                        'response_options' => $standardFourPoint,
                        'weight' => 3,
                        'is_reverse_scored' => false,
                        'is_crisis_indicator' => true,
                    ],
                ],
            ],
        ];

        foreach ($instruments as $data) {
            $instrument = ScreeningInstrument::query()->updateOrCreate(
                ['code' => $data['code']],
                [
                    'title' => $data['title'],
                    'school_level' => $data['school_level'],
                    'version' => 1,
                    'description' => $data['description'],
                    'is_active' => true,
                ],
            );

            foreach ($data['questions'] as $index => $questionData) {
                ScreeningQuestion::query()->updateOrCreate(
                    [
                        'screening_instrument_id' => $instrument->getKey(),
                        'sort_order' => $index + 1,
                    ],
                    [
                        'domain' => $questionData['domain'],
                        'prompt' => $questionData['prompt'],
                        'response_options' => $questionData['response_options'],
                        'weight' => $questionData['weight'],
                        'is_reverse_scored' => $questionData['is_reverse_scored'],
                        'is_crisis_indicator' => $questionData['is_crisis_indicator'],
                    ],
                );
            }
        }
    }
}
