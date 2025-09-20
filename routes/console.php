<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;
use App\Jobs\PollSteadfastStatusesJob;

// ডিফল্ট উদাহরণ (থাকতে পারে)
Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// ⏱️ Steadfast status poll: প্রতি ৫ মিনিট
Schedule::job(new PollSteadfastStatusesJob)
    ->everyFiveMinutes()
    ->timezone('Asia/Dhaka'); // চাইলে এখানে আপনার TZ দিন
