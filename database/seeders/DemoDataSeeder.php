<?php

namespace Database\Seeders;

use App\Enums\AssignmentType;
use App\Enums\ProjectStatus;
use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Models\Project;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Database\Seeder;

class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::firstOrCreate(
            ['email' => 'admin@example.com'],
            ['name' => '系統管理員', 'password' => 'password']
        );
        $admin->assignRole('admin');

        $manager = User::firstOrCreate(
            ['email' => 'manager@example.com'],
            ['name' => '專案經理 - 王經理', 'password' => 'password']
        );
        $manager->assignRole('manager');

        $reporter = User::firstOrCreate(
            ['email' => 'reporter@example.com'],
            ['name' => '開單人 - 陳小姐', 'password' => 'password']
        );
        $reporter->assignRole('member');

        $maintainer1 = User::firstOrCreate(
            ['email' => 'maintainer1@example.com'],
            ['name' => '維護工程師 - 林先生', 'password' => 'password']
        );
        $maintainer1->assignRole('member');

        $maintainer2 = User::firstOrCreate(
            ['email' => 'maintainer2@example.com'],
            ['name' => '維護工程師 - 黃小姐', 'password' => 'password']
        );
        $maintainer2->assignRole('member');

        $project = Project::firstOrCreate(
            ['code' => 'PRJ-0001'],
            [
                'name' => '官網改版專案',
                'description' => '公司官方網站全面改版，含前後台與金流整合。',
                'status' => ProjectStatus::Active,
                'owner_id' => $manager->id,
                'created_by' => $admin->id,
                'start_date' => now()->subMonth(),
                'end_date' => now()->addMonths(2),
            ]
        );

        $project->members()->syncWithoutDetaching([
            $manager->id => ['is_maintainer' => false],
            $reporter->id => ['is_maintainer' => false],
            $maintainer1->id => ['is_maintainer' => true],
            $maintainer2->id => ['is_maintainer' => true],
        ]);

        $ticket = Ticket::firstOrCreate(
            ['project_id' => $project->id, 'title' => '首頁輪播圖在手機版跑版'],
            [
                'description' => '在 iPhone Safari 上，首頁輪播圖超出版面寬度，請協助修正。',
                'priority' => TicketPriority::High,
                'status' => TicketStatus::InProgress,
                'assignment_type' => AssignmentType::Manual,
                'created_by' => $reporter->id,
                'assigned_to' => $maintainer1->id,
            ]
        );

        if ($ticket->statusLogs()->doesntExist()) {
            $ticket->statusLogs()->create([
                'from_status' => null,
                'to_status' => TicketStatus::Open->value,
                'comment' => '問題回報，已指派維護人。',
                'created_by' => $reporter->id,
            ]);
            $ticket->statusLogs()->create([
                'from_status' => TicketStatus::Open->value,
                'to_status' => TicketStatus::InProgress->value,
                'comment' => '已確認問題，開始修正 CSS。',
                'created_by' => $maintainer1->id,
            ]);
        }
    }
}
