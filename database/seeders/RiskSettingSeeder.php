<?php

namespace Database\Seeders;

use App\Models\RiskSetting;
use Illuminate\Database\Seeder;

class RiskSettingSeeder extends Seeder
{
    public function run(): void
    {
        RiskSetting::current();
    }
}
