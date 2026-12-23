<?php

namespace Database\Seeders;

use App\Models\RoadmapStage;
use Illuminate\Database\Seeder;

class RoadmapStageSeeder extends Seeder
{
    public function run(): void
    {
        $stages = [
            [
                'stage_number' => '1',
                'title' => 'Foundation',
                'description' => 'Learn the fundamentals of programming, including variables, data types, control structures, and basic algorithms. Build a strong programming foundation.',
                'icon' => 'bi-layout-textcenter',
                'duration' => '4 weeks',
                'skills' => ['HTML', 'CSS', 'JavaScript', 'Problem Solving'],
                'is_active' => true,
                'order' => 1,
            ],
            [
                'stage_number' => '2',
                'title' => 'Frontend Development',
                'description' => 'Master modern frontend technologies including React, responsive design, CSS frameworks, and user interface best practices. Build interactive web applications.',
                'icon' => 'bi-mouse',
                'duration' => '6 weeks',
                'skills' => ['React', 'JavaScript ES6+', 'CSS Flexbox', 'CSS Grid', 'Responsive Design'],
                'is_active' => true,
                'order' => 2,
            ],
            [
                'stage_number' => '3',
                'title' => 'Backend Development',
                'description' => 'Explore server-side development with Node.js or Python, APIs, databases, authentication, and backend architecture. Build scalable web services.',
                'icon' => 'bi-server',
                'duration' => '6 weeks',
                'skills' => ['Node.js', 'Express', 'SQL', 'REST APIs', 'Authentication'],
                'is_active' => true,
                'order' => 3,
            ],
            [
                'stage_number' => '4',
                'title' => 'Full-Stack Integration',
                'description' => 'Combine frontend and backend skills to build complete full-stack applications. Learn deployment, CI/CD, and production best practices.',
                'icon' => 'bi-code-split',
                'duration' => '5 weeks',
                'skills' => ['Full-Stack Development', 'Deployment', 'Git', 'CI/CD'],
                'is_active' => true,
                'order' => 4,
            ],
            [
                'stage_number' => '5',
                'title' => 'Specialization',
                'description' => 'Choose a specialization path: Frontend Expert, Backend Expert, DevOps, or Data Science. Deep-dive into advanced topics and career-focused skills.',
                'icon' => 'bi-star',
                'duration' => '8 weeks',
                'skills' => ['Advanced Topics', 'Career Path', 'Portfolio Projects'],
                'is_active' => true,
                'order' => 5,
            ],
            [
                'stage_number' => '6',
                'title' => 'Career Launch',
                'description' => 'Prepare for the job market with resume building, interview preparation, portfolio review, and career coaching. Connect with employers and job opportunities.',
                'icon' => 'bi-briefcase',
                'duration' => '4 weeks',
                'skills' => ['Job Search', 'Interview Prep', 'Portfolio', 'Networking'],
                'is_active' => true,
                'order' => 6,
            ],
        ];

        foreach ($stages as $stage) {
            RoadmapStage::firstOrCreate(
                ['stage_number' => $stage['stage_number']],
                $stage
            );
        }
    }
}