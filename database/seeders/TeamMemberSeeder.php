<?php

namespace Database\Seeders;

use App\Models\TeamMember;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class TeamMemberSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Clear existing team members first
        TeamMember::unguard();
        TeamMember::query()->delete();

        $members = [
            [
                'name' => 'Mobin hassani',
                'role_title' => 'Founder',
                'department' => 'Executive',
                'bio' => 'Visionary leader providing strategic direction and inspiration behind Edvora ecosystem.',
                'status' => 'active',
            ],
            [
                'name' => 'Sadaf Ahmadzai',
                'role_title' => 'CEO',
                'department' => 'Executive',
                'bio' => 'Leading the company strategic direction and growth initiatives.',
                'status' => 'active',
            ],
            [
                'name' => 'Ismail Farhang',
                'role_title' => 'CTO',
                'department' => 'Technology',
                'bio' => 'Ensuring smooth and reliable technological infrastructure for team and students.',
                'status' => 'active',
            ],
            [
                'name' => 'Fatima Rahmani',
                'role_title' => 'Senior Web Developer',
                'department' => 'Engineering',
                'bio' => 'Building robust and interactive web platform that powers Edvora learning journey.',
                'status' => 'active',
            ],
            [
                'name' => 'Khatira Mohammadi',
                'role_title' => 'Graphic Designer',
                'department' => 'Design',
                'bio' => 'Creating visual assets and design solutions for Edvora brand.',
                'status' => 'active',
            ],
            [
                'name' => 'Shamsia Mohammadi',
                'role_title' => 'Instructor',
                'department' => 'Education',
                'bio' => 'Teaching and guiding students through learning journey with expertise and passion.',
                'status' => 'active',
            ],
            [
                'name' => 'Timor Sidaqat',
                'role_title' => 'Assistant',
                'department' => 'Administration',
                'bio' => 'Assisting executive operations and supporting daily administrative workflows.',
                'status' => 'active',
            ],
        ];

        foreach ($members as $index => $data) {
            TeamMember::create(array_merge($data, [
                'uuid'        => (string) Str::uuid(),
                'order'       => $index,
                'joined_date' => now()->subMonths(7 - $index)->toDateString(),
            ]));
        }
    }
}