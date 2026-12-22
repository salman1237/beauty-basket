<?php

namespace FleetCart\Console\Commands;

use FleetCart\Install\App;
use FleetCart\Install\Store;
use FleetCart\Install\AdminAccount;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Modules\User\Entities\User;

/**
 * Non-interactive install for container deploys: migrates, creates the first admin and base settings once,
 * then applies Beauty Basket branding (and optionally the demo catalogue). Safe to run on every start.
 * Admin credentials come from the environment (BB_ADMIN_EMAIL / BB_ADMIN_PASSWORD) and are never stored in the repo.
 */
class ProvisionCommand extends Command
{
    protected $signature = 'beauty-basket:provision {--force : run without the production confirmation}';

    protected $description = 'Migrate and, on first run, create the admin account, base settings and branding';

    public function handle(AdminAccount $admin, Store $store, App $app): int
    {
        Artisan::call('migrate', ['--force' => true]);
        $this->info('Migrations up to date.');

        if (! User::query()->exists()) {
            $email = env('BB_ADMIN_EMAIL');
            $password = env('BB_ADMIN_PASSWORD');

            if (! $email || ! $password) {
                $this->error('BB_ADMIN_EMAIL and BB_ADMIN_PASSWORD are required on first run.');

                return self::FAILURE;
            }

            DB::transaction(function () use ($admin, $store, $app, $email, $password) {
                $admin->setup([
                    'admin_first_name' => env('BB_ADMIN_FIRST_NAME', 'Admin'),
                    'admin_last_name' => env('BB_ADMIN_LAST_NAME', 'Beauty Basket'),
                    'admin_email' => $email,
                    'admin_phone' => env('BB_ADMIN_PHONE', '01700000000'),
                    'admin_password' => $password,
                ]);

                $store->setup([
                    'store_name' => 'Beauty Basket',
                    'store_email' => $email,
                    'store_phone' => env('BB_ADMIN_PHONE', '01700000000'),
                    'store_search_engine' => 'mysql',
                    'algolia_app_id' => null, 'algolia_secret' => null,
                    'meilisearch_host' => null, 'meilisearch_key' => null,
                ]);

                $app->setup();
            });

            $this->info('First-run setup done: admin account and base settings created.');
        }

        Artisan::call('beauty-basket:brand');

        if (filter_var(env('BB_SEED_DEMO', false), FILTER_VALIDATE_BOOL)) {
            Artisan::call('beauty-basket:demo');
            $this->info('Demo catalogue applied.');
        }

        return self::SUCCESS;
    }
}
