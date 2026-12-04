<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;

class SettingSeeder extends Seeder
{
    public function run(): void
    {
        $settings = [
            ['key' => 'app.name', 'value' => 'StudyAid', 'type' => 'string', 'group' => 'general'],
            ['key' => 'app.support_email', 'value' => 'support@studyaid.test', 'type' => 'string', 'group' => 'general'],
            ['key' => 'exam.default_duration_minutes', 'value' => '60', 'type' => 'integer', 'group' => 'exam'],
            ['key' => 'exam.negative_marking_default', 'value' => '0', 'type' => 'bool', 'group' => 'exam'],
            ['key' => 'payment.currency', 'value' => 'BDT', 'type' => 'string', 'group' => 'payment'],
        ];

        foreach ($settings as $setting) {
            Setting::query()->updateOrCreate(
                ['key' => $setting['key']],
                $setting
            );
        }
    }
}
