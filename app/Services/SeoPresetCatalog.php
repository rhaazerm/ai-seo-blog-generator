<?php

namespace App\Services;

class SeoPresetCatalog
{
    /**
     * Supported editorial writing tones.
     *
     * @return array<int, string>
     */
    public static function tones(): array
    {
        return [
            'Professional & Authoritative',
            'Technical & Developer-Focused',
            'Conversational & Practical',
            'Executive Thought Leadership',
        ];
    }

    /**
     * Sample high-intent keyword presets for quick testing.
     *
     * @return array<int, array{keyword: string, tone: string, label: string}>
     */
    public static function presets(): array
    {
        return [
            [
                'label' => 'Laravel Queue Architecture',
                'keyword' => 'Laravel database queue architecture for SaaS',
                'tone' => 'Technical & Developer-Focused',
            ],
            [
                'label' => 'B2B SaaS Onboarding',
                'keyword' => 'B2B SaaS customer onboarding checklist',
                'tone' => 'Professional & Authoritative',
            ],
            [
                'label' => 'AI Expense Automation',
                'keyword' => 'AI receipt scanning for remote finance teams',
                'tone' => 'Executive Thought Leadership',
            ],
        ];
    }
}
