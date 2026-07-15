<?php

namespace App\Console\Commands;

use App\Services\ScheduledReportService;
use Carbon\Carbon;
use Illuminate\Console\Command;

class SendScheduledReports extends Command
{
    protected $signature = 'asafo:reports {--at= : Check due reports at an ISO date/time} {--daily= : Send a daily report for YYYY-MM-DD} {--monthly= : Send a monthly report for YYYY-MM}';

    protected $description = 'Send idempotent Asafo POS daily and monthly reports';

    public function handle(ScheduledReportService $reports): int
    {
        $result = match (true) {
            filled($this->option('daily')) => $reports->sendDaily(Carbon::parse($this->option('daily')), 'manual'),
            filled($this->option('monthly')) => $reports->sendMonthly(Carbon::parse($this->option('monthly').'-01')),
            default => $reports->runDue(filled($this->option('at')) ? Carbon::parse($this->option('at')) : null),
        };
        $this->line(json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

        return self::SUCCESS;
    }
}
