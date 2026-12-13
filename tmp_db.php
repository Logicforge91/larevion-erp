<?php

use Illuminate\Contracts\Console\Kernel;

require __DIR__.'/vendor/autoload.php';
$app = require __DIR__.'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
echo 'users: '.DB::table('users')->count().PHP_EOL;
foreach (DB::table('users')->get() as $u) {
    echo $u->id.' '.$u->email.' role='.$u->role.' school='.($u->school_id ?? '-').PHP_EOL;
}
foreach (['hr_designations', 'hr_employees', 'hr_job_openings', 'hr_job_applications', 'hr_onboardings', 'hr_offboardings', 'hr_leaves'] as $t) {
    $exists = DB::table('information_schema.tables')->where('table_schema', 'development')->where('table_name', $t)->count();
    echo $t.' table: '.($exists ? 'yes' : 'no').PHP_EOL;
}
