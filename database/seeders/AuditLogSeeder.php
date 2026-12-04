<?php

namespace Database\Seeders;

use App\Models\AuditLog;
use App\Models\CommodityLocation;
use Illuminate\Database\Seeder;

class AuditLogSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        AuditLog::factory()->count(300)->create();

        AuditLog::factory()->forSubject(CommodityLocation::class, 'updated')->create();
    }
}
