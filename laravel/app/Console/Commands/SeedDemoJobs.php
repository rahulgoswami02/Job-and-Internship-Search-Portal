<?php

namespace App\Console\Commands;

use App\Models\Job;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class SeedDemoJobs extends Command
{
    protected $signature = 'portal:seed-demo-jobs {--count=1000 : Desired total number of sample opportunities}';

    protected $description = 'Create repeatable sample listings without changing employer-posted jobs.';

    public function handle(): int
    {
        $target = filter_var($this->option('count'), FILTER_VALIDATE_INT);
        if ($target === false || $target < 0) {
            $this->error('The count must be a non-negative integer.');

            return self::FAILURE;
        }

        $demoCompany = User::firstOrCreate(
            ['email' => 'demo-employer@example.test'],
            ['name' => 'Demo Employer', 'role' => 'company', 'password' => str()->random(40)],
        );
        $demoCompany->profile()->firstOrCreate([], ['full_name' => 'Demo Employer', 'company_name' => 'Demo Employer']);

        $needed = max(0, $target - Job::where('is_demo', true)->count());
        $titles = ['Software Engineer', 'Data Analyst', 'Graphic Designer', 'Product Intern', 'Marketing Associate'];
        $cities = ['Bengaluru', 'Mumbai', 'Delhi', 'Hyderabad', 'Pune'];
        $types = ['Job', 'Internship'];
        $now = now();

        for ($offset = 0; $offset < $needed; $offset += 500) {
            $rows = [];
            $batchSize = min(500, $needed - $offset);
            for ($index = $offset; $index < $offset + $batchSize; $index++) {
                $rows[] = [
                    'company_id' => $demoCompany->id,
                    'title' => $titles[$index % count($titles)],
                    'job_type' => $types[$index % count($types)],
                    'description' => 'Sample opportunity for local testing. This listing is demonstration data.',
                    'requirements' => 'Relevant skills and a willingness to learn.',
                    'skills_required' => 'Communication, problem solving',
                    'location' => $cities[$index % count($cities)],
                    'salary' => '₹'.(4 + ($index % 12)).' LPA',
                    'last_date' => today()->addDays(30),
                    'is_active' => true,
                    'is_demo' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
            DB::table('portal_jobs')->insert($rows);
        }

        $this->info('Demo listings available: '.Job::where('is_demo', true)->count());

        return self::SUCCESS;
    }
}
