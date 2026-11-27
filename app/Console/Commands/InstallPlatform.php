<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;

class InstallPlatform extends Command
{
    protected $signature = 'nexora:install {--fresh : Drop every table first} {--demo : Seed the demo dataset}';

    protected $description = 'Set up the Nexora platform from a clean checkout';

    public function handle(): int
    {
        $this->components->info('Setting up NEXORA');

        if (! file_exists(base_path('.env'))) {
            copy(base_path('.env.example'), base_path('.env'));
            $this->components->task('Created .env', fn () => true);
            Artisan::call('key:generate');
        }

        $this->components->task('Running migrations', function () {
            Artisan::call($this->option('fresh') ? 'migrate:fresh' : 'migrate', ['--force' => true]);

            return true;
        });

        $this->components->task('Seeding roles, permissions and settings', function () {
            Artisan::call('db:seed', ['--class' => 'Database\\Seeders\\CoreSeeder', '--force' => true]);

            return true;
        });

        if ($this->option('demo')) {
            $this->components->task('Seeding demo data (this takes a minute)', function () {
                Artisan::call('db:seed', ['--class' => 'Database\\Seeders\\DemoSeeder', '--force' => true]);

                return true;
            });
        }

        $this->components->task('Linking storage', function () {
            Artisan::call('storage:link');

            return true;
        });

        $this->newLine();
        $this->components->info('NEXORA is ready.');
        $this->line('  Admin       admin@nexora.io / Nexora#2026');
        $this->line('  Customer    dana.whitfield@meridianretail.com / Nexora#2026');
        $this->newLine();
        $this->line('  Start the app:   php artisan serve');
        $this->line('  Start the queue: php artisan queue:work');
        $this->line('  Start the cron:  php artisan schedule:work');

        return self::SUCCESS;
    }
}
