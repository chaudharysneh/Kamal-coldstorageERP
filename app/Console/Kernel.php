<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;
use Illuminate\Support\Facades\Log;

class Kernel extends ConsoleKernel
{
    /**
     * Define the application's command schedule.
     *
     * Shared hosting (no PM2): only ONE cron needed — this schedule keeps the bridge alive:
     *   * * * * * cd /path/to/poojasaman-erp && php artisan schedule:run >> /dev/null 2>&1
     */
    protected function schedule(Schedule $schedule): void
    {
        $schedule->command('license:verify')->daily();

        // Keep Baileys WhatsApp bridge alive without PM2 (shared host / cron only)
        $schedule->call(function () {
            $serverDir = base_path('whatsapp-session-server');
            if (!file_exists($serverDir . '/server.js')) {
                return;
            }

            $isHealthy = false;
            try {
                $isHealthy = app(\App\Services\WhatsappSessionService::class)->isServiceOnline();
            } catch (\Throwable $e) {
                $isHealthy = false;
            }

            if (!$isHealthy) {
                Log::warning('[WhatsApp Session Bridge Monitor] Node server was down. Auto-restarting in background...');
                if (function_exists('exec')) {
                    if (PHP_OS_FAMILY === 'Windows') {
                        if (file_exists('/tmp/wa_session.sock')) {
                            @unlink('/tmp/wa_session.sock');
                        }
                        @pclose(@popen("start /B node \"{$serverDir}\\server.js\" >> \"{$serverDir}\\server.log\" 2>&1", "r"));
                    } else {
                        @exec('pkill -9 -f "whatsapp-session-server/server.js" 2>/dev/null');
                        @exec('pkill -9 -f "whatsapp-session-server.*server.js" 2>/dev/null');
                        usleep(500000);
                        if (file_exists('/tmp/wa_session.sock')) {
                            @unlink('/tmp/wa_session.sock');
                        }

                        $nodeBin = 'node';
                        $which = '';
                        if (\function_exists('shell_exec')) {
                            $which = trim((string) @\shell_exec('which node 2>/dev/null'));
                        } elseif (\function_exists('exec')) {
                            $out = [];
                            @\exec('which node 2>/dev/null', $out);
                            $which = trim((string) ($out[0] ?? ''));
                        }
                        if (!empty($which) && @is_executable($which)) {
                            $nodeBin = $which;
                        } else {
                            $home = getenv('HOME') ?: ('/home/' . (get_current_user() ?: 'u378554361'));
                            $candidates = array_merge(
                                $home ? (@glob($home . '/.nvm/versions/node/*/bin/node') ?: []) : [],
                                ['/usr/local/bin/node', '/usr/bin/node', '/bin/node'],
                                @glob('/opt/alt/alt-nodejs*/root/usr/bin/node') ?: []
                            );
                            // Prefer newest nvm node
                            rsort($candidates);
                            foreach ($candidates as $cand) {
                                if (@file_exists($cand) && @is_executable($cand)) {
                                    $nodeBin = $cand;
                                    break;
                                }
                            }
                        }

                        $cmd = "cd {$serverDir} && export PATH=\"\$PATH:/usr/local/bin:/usr/bin:~/.nvm/versions/node/$(ls ~/.nvm/versions/node 2>/dev/null | tail -n 1)/bin\"; nohup {$nodeBin} server.js >> {$serverDir}/server.log 2>&1 &";
                        @exec($cmd);
                    }
                }
            }
        })
            ->name('whatsapp:keep-session-server-alive')
            ->everyMinute()
            ->withoutOverlapping();
    }

    /**
     * Register the commands for the application.
     */
    protected function commands(): void
    {
        $this->load(__DIR__.'/Commands');

        require base_path('routes/console.php');
    }
}
