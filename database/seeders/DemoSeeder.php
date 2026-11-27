<?php

namespace Database\Seeders;

use App\Models\Alert;
use App\Models\AlertRule;
use App\Models\CaseStudy;
use App\Models\Category;
use App\Models\ContactMessage;
use App\Models\DataSource;
use App\Models\DemoRequest;
use App\Models\Faq;
use App\Models\Integration;
use App\Models\JobOpening;
use App\Models\Metric;
use App\Models\NewsletterSubscriber;
use App\Models\Organization;
use App\Models\Page;
use App\Models\Plan;
use App\Models\Post;
use App\Models\Role;
use App\Models\Tag;
use App\Models\TeamMember;
use App\Models\Testimonial;
use App\Models\Ticket;
use App\Models\User;
use App\Services\BillingService;
use App\Services\InsightService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * A believable dataset: eight companies, two years of metric history, real
 * invoices, real editorial. Written so a demo looks like a working business
 * rather than a lorem-ipsum shell.
 */
class DemoSeeder extends Seeder
{
    protected const PASSWORD = 'Nexora#2026';

    public function run(): void
    {

        \Illuminate\Support\Facades\Schema::disableForeignKeyConstraints();
    
    DB::table('invoice_items')->truncate();
    DB::table('invoices')->truncate();
    DB::table('transactions')->truncate(); // Also clear transactions that reference invoices
    
    \Illuminate\Support\Facades\Schema::enableForeignKeyConstraints();
        $this->command?->info('  Seeding staff…');
        $staff = $this->staff();

        $this->command?->info('  Seeding customers and workspaces…');
        $workspaces = $this->customers();

        $this->command?->info('  Generating 24 months of metric history…');
        foreach ($workspaces as $workspace) {
            $this->metricHistory($workspace['organization'], $workspace['profile']);
        }

        $this->command?->info('  Building forecasts and insights…');
        $this->forecastsAndInsights($workspaces);

        $this->command?->info('  Seeding billing…');
        $this->billing($workspaces);

        $this->command?->info('  Seeding alerts and data sources…');
        $this->operations($workspaces);

        $this->command?->info('  Seeding editorial and marketing content…');
        $this->editorial($staff);
        $this->caseStudies();
        $this->testimonials();
        $this->faqs();
        $this->pages();
        $this->team();
        $this->jobs();

        $this->command?->info('  Seeding inbound enquiries…');
        $this->inbound($staff, $workspaces);
    }

    /* ================================================================ Staff */

    protected function staff(): array
    {
        $people = [
            ['super-admin', 'Adaeze', 'Okonkwo', 'admin@nexora.io', 'Chief Technology Officer', 'US', 'America/Los_Angeles'],
            ['admin', 'Tomas', 'Lindqvist', 'tomas.lindqvist@nexora.io', 'Head of Platform', 'SE', 'Europe/Stockholm'],
            ['finance', 'Priya', 'Raghunathan', 'priya.raghunathan@nexora.io', 'Financial Controller', 'GB', 'Europe/London'],
            ['editor', 'Marcus', 'Bellweather', 'marcus.bellweather@nexora.io', 'Editorial Lead', 'GB', 'Europe/London'],
            ['support', 'Yusuf', 'Demirci', 'yusuf.demirci@nexora.io', 'Support Manager', 'TR', 'Europe/Istanbul'],
            ['sales', 'Renata', 'Vasconcelos', 'renata.vasconcelos@nexora.io', 'Account Executive', 'BR', 'America/Sao_Paulo'],
            ['support', 'Hannah', 'Okafor', 'hannah.okafor@nexora.io', 'Support Specialist', 'NG', 'Africa/Lagos'],
        ];

        $staff = [];

        foreach ($people as $i => [$roleSlug, $first, $last, $email, $title, $country, $timezone]) {
            $user = User::updateOrCreate(['email' => $email], [
                'first_name'          => $first,
                'last_name'           => $last,
                'password'            => Hash::make(self::PASSWORD),
                'password_changed_at' => now()->subMonths(2),
                'job_title'           => $title,
                'company'             => 'Nexora',
                'country_code'        => $country,
                'timezone'            => $timezone,
                'locale'              => 'en',
                'currency'            => 'USD',
                'status'              => 'active',
                'email_verified_at'   => now()->subMonths(rand(6, 30)),
                'created_at'          => now()->subMonths(rand(8, 34)),
                'last_login_at'       => now()->subHours(rand(1, 60)),
                'login_count'         => rand(120, 900),
                'two_factor_enabled'  => $i < 3,
                'avatar_path'         => $this->assetIfPresent('assets/img/team/'.Str::slug("$first $last").'.jpg'),
                'notification_preferences' => $this->defaultPreferences(),
            ]);

            $user->syncRoles([Role::where('slug', $roleSlug)->value('id')]);
            $staff[$roleSlug][] = $user;
        }

        return $staff;
    }

    /* ============================================================ Customers */

    /**
     * Each profile carries the shape of that business: a revenue base, a growth
     * rate, seasonality and which segments carry the total. That is what makes
     * the generated history look like a real company instead of noise.
     */
    protected function customerProfiles(): array
    {
        return [
            [
                'company' => 'Meridian Retail', 'industry' => 'Retail', 'size' => '201-1000',
                'country' => 'US', 'timezone' => 'America/Chicago', 'currency' => 'USD', 'plan' => 'scale',
                'owner' => ['Dana', 'Whitfield', 'dana.whitfield@meridianretail.com', 'VP Commercial Finance'],
                'team' => [
                    ['Colin', 'Baptiste', 'colin.baptiste@meridianretail.com', 'Analyst', 'analyst'],
                    ['Sofia', 'Marchetti', 'sofia.marchetti@meridianretail.com', 'Merchandise Planner', 'analyst'],
                    ['Ray', 'Osei', 'ray.osei@meridianretail.com', 'Regional Director', 'viewer'],
                ],
                'base' => 8400, 'growth' => 0.0022, 'noise' => 0.11, 'seasonal' => 'retail',
                'channels' => ['Direct' => .34, 'Paid search' => .21, 'Partner' => .19, 'Email' => .14, 'Social' => .12],
                'regions'  => ['Midwest' => .31, 'Northeast' => .27, 'South' => .24, 'West' => .18],
                'sources' => ['shopify', 'stripe', 'google-analytics', 'klaviyo', 'quickbooks'],
            ],
            [
                'company' => 'Northgate Logistics', 'industry' => 'Logistics', 'size' => '1000+',
                'country' => 'GB', 'timezone' => 'Europe/London', 'currency' => 'GBP', 'plan' => 'scale',
                'owner' => ['Eleanor', 'Fairhurst', 'eleanor.fairhurst@northgatelogistics.co.uk', 'Group Finance Director'],
                'team' => [
                    ['Idris', 'Bello', 'idris.bello@northgatelogistics.co.uk', 'Operations Analyst', 'analyst'],
                    ['Katrin', 'Halvorsen', 'katrin.halvorsen@northgatelogistics.co.uk', 'Network Planner', 'analyst'],
                ],
                'base' => 14200, 'growth' => 0.0011, 'noise' => 0.07, 'seasonal' => 'logistics',
                'channels' => ['Contract' => .52, 'Spot freight' => .23, 'Partner' => .15, 'Direct' => .10],
                'regions'  => ['UK' => .44, 'Benelux' => .22, 'Nordics' => .18, 'DACH' => .16],
                'sources' => ['netsuite', 'postgresql', 'salesforce', 'zendesk'],
            ],
            [
                'company' => 'Kestrel Health', 'industry' => 'Healthcare', 'size' => '51-200',
                'country' => 'CA', 'timezone' => 'America/Toronto', 'currency' => 'CAD', 'plan' => 'growth',
                'owner' => ['Marcus', 'Adeyemi', 'marcus.adeyemi@kestrelhealth.ca', 'Head of Operations'],
                'team' => [
                    ['Lena', 'Novak', 'lena.novak@kestrelhealth.ca', 'Clinical Data Lead', 'analyst'],
                ],
                'base' => 5100, 'growth' => 0.0034, 'noise' => 0.09, 'seasonal' => 'steady',
                'channels' => ['Referral' => .41, 'Direct' => .28, 'Insurer' => .19, 'Partner' => .12],
                'regions'  => ['Ontario' => .38, 'Quebec' => .24, 'British Columbia' => .21, 'Prairies' => .17],
                'sources' => ['stripe', 'hubspot', 'google-sheets'],
            ],
            [
                'company' => 'Voltari Energy', 'industry' => 'Energy', 'size' => '201-1000',
                'country' => 'DE', 'timezone' => 'Europe/Berlin', 'currency' => 'EUR', 'plan' => 'scale',
                'owner' => ['Johanna', 'Reinhardt', 'johanna.reinhardt@voltari.de', 'Director of Commercial Analytics'],
                'team' => [
                    ['Pieter', 'van Dijk', 'pieter.vandijk@voltari.de', 'Market Analyst', 'analyst'],
                    ['Amara', 'Diallo', 'amara.diallo@voltari.de', 'Sustainability Lead', 'viewer'],
                ],
                'base' => 19800, 'growth' => 0.0008, 'noise' => 0.14, 'seasonal' => 'energy',
                'channels' => ['Industrial' => .47, 'Commercial' => .29, 'Residential' => .16, 'Wholesale' => .08],
                'regions'  => ['Bavaria' => .29, 'NRW' => .27, 'Baden-Württemberg' => .23, 'Berlin' => .21],
                'sources' => ['postgresql', 'xero', 'salesforce'],
            ],
            [
                'company' => 'Sable & Finch', 'industry' => 'Retail', 'size' => '11-50',
                'country' => 'AU', 'timezone' => 'Australia/Sydney', 'currency' => 'AUD', 'plan' => 'growth',
                'owner' => ['Tobias', 'Ng', 'tobias.ng@sableandfinch.com.au', 'Founder'],
                'team' => [
                    ['Georgia', 'Whitlam', 'georgia.whitlam@sableandfinch.com.au', 'Growth Lead', 'analyst'],
                ],
                'base' => 2300, 'growth' => 0.0051, 'noise' => 0.16, 'seasonal' => 'retail',
                'channels' => ['Social' => .36, 'Direct' => .27, 'Paid search' => .21, 'Email' => .16],
                'regions'  => ['NSW' => .35, 'Victoria' => .28, 'Queensland' => .22, 'WA' => .15],
                'sources' => ['shopify', 'stripe', 'meta-ads', 'klaviyo'],
            ],
            [
                'company' => 'Arcadia Bank', 'industry' => 'Financial services', 'size' => '1000+',
                'country' => 'SG', 'timezone' => 'Asia/Singapore', 'currency' => 'SGD', 'plan' => 'scale',
                'owner' => ['Wei Lin', 'Tan', 'weilin.tan@arcadiabank.sg', 'Head of Business Intelligence'],
                'team' => [
                    ['Rahul', 'Menon', 'rahul.menon@arcadiabank.sg', 'Risk Analyst', 'analyst'],
                    ['Farah', 'Ismail', 'farah.ismail@arcadiabank.sg', 'Product Owner', 'analyst'],
                ],
                'base' => 26400, 'growth' => 0.0014, 'noise' => 0.06, 'seasonal' => 'steady',
                'channels' => ['Retail banking' => .38, 'Business banking' => .31, 'Wealth' => .20, 'Cards' => .11],
                'regions'  => ['Singapore' => .52, 'Malaysia' => .21, 'Indonesia' => .16, 'Hong Kong' => .11],
                'sources' => ['snowflake', 'salesforce', 'zendesk', 'postgresql'],
            ],
            [
                'company' => 'Halcyon Studios', 'industry' => 'Media', 'size' => '11-50',
                'country' => 'ES', 'timezone' => 'Europe/Madrid', 'currency' => 'EUR', 'plan' => 'starter',
                'owner' => ['Beatriz', 'Solano', 'beatriz.solano@halcyonstudios.es', 'Managing Partner'],
                'team' => [],
                'base' => 1400, 'growth' => 0.0038, 'noise' => 0.19, 'seasonal' => 'steady',
                'channels' => ['Retainer' => .58, 'Project' => .29, 'Licensing' => .13],
                'regions'  => ['Spain' => .48, 'Portugal' => .22, 'France' => .18, 'Italy' => .12],
                'sources' => ['xero', 'google-sheets'],
            ],
            [
                'company' => 'Ridgeway Manufacturing', 'industry' => 'Manufacturing', 'size' => '201-1000',
                'country' => 'US', 'timezone' => 'America/New_York', 'currency' => 'USD', 'plan' => 'growth',
                'owner' => ['Curtis', 'Halloway', 'curtis.halloway@ridgewaymfg.com', 'Plant Controller'],
                'team' => [
                    ['Nadia', 'Petrova', 'nadia.petrova@ridgewaymfg.com', 'Supply Chain Analyst', 'analyst'],
                ],
                'base' => 11700, 'growth' => -0.0004, 'noise' => 0.10, 'seasonal' => 'steady',
                'channels' => ['OEM' => .49, 'Distribution' => .27, 'Aftermarket' => .16, 'Direct' => .08],
                'regions'  => ['Northeast' => .34, 'Midwest' => .31, 'South' => .21, 'West' => .14],
                'sources' => ['netsuite', 'mysql', 'quickbooks'],
            ],
        ];
    }

    protected function customers(): array
    {
        $ownerRole = Role::where('slug', 'workspace-owner')->first();
        $roles = Role::pluck('id', 'slug');
        $workspaces = [];

        foreach ($this->customerProfiles() as $profile) {
            [$first, $last, $email, $title] = $profile['owner'];
            $joined = now()->subMonths(rand(9, 26))->subDays(rand(0, 28));

            $owner = User::updateOrCreate(['email' => $email], [
                'first_name'          => $first,
                'last_name'           => $last,
                'password'            => Hash::make(self::PASSWORD),
                'password_changed_at' => $joined,
                'job_title'           => $title,
                'company'             => $profile['company'],
                'country_code'        => $profile['country'],
                'timezone'            => $profile['timezone'],
                'currency'            => $profile['currency'],
                'locale'              => 'en',
                'status'              => 'active',
                'email_verified_at'   => $joined,
                'created_at'          => $joined,
                'last_login_at'       => now()->subHours(rand(2, 96)),
                'login_count'         => rand(40, 480),
                'avatar_path'         => $this->assetIfPresent('assets/img/avatars/'.Str::slug("$first $last").'.jpg'),
                'notification_preferences' => $this->defaultPreferences(),
            ]);

            $owner->syncRoles([$ownerRole->id]);

            $organization = Organization::updateOrCreate(
                ['slug' => Str::slug($profile['company'])],
                [
                    'name'          => $profile['company'],
                    'owner_id'      => $owner->id,
                    'industry'      => $profile['industry'],
                    'company_size'  => $profile['size'],
                    'country_code'  => $profile['country'],
                    'timezone'      => $profile['timezone'],
                    'currency'      => $profile['currency'],
                    'website'       => 'https://'.Str::slug($profile['company']).'.example.com',
                    'billing_email' => $email,
                    'created_at'    => $joined,
                ]
            );

            $organization->members()->syncWithoutDetaching([$owner->id => ['joined_at' => $joined]]);
            $owner->forceFill(['current_organization_id' => $organization->id])->save();

            foreach ($profile['team'] as [$tFirst, $tLast, $tEmail, $tTitle, $tRole]) {
                $memberJoined = $joined->copy()->addDays(rand(5, 120));

                $member = User::updateOrCreate(['email' => $tEmail], [
                    'first_name'        => $tFirst,
                    'last_name'         => $tLast,
                    'password'          => Hash::make(self::PASSWORD),
                    'job_title'         => $tTitle,
                    'company'           => $profile['company'],
                    'country_code'      => $profile['country'],
                    'timezone'          => $profile['timezone'],
                    'currency'          => $profile['currency'],
                    'status'            => 'active',
                    'email_verified_at' => $memberJoined,
                    'created_at'        => $memberJoined,
                    'last_login_at'     => now()->subDays(rand(0, 14)),
                    'login_count'       => rand(10, 220),
                    'current_organization_id' => $organization->id,
                    'notification_preferences' => $this->defaultPreferences(),
                ]);

                $member->syncRoles([$roles[$tRole]]);
                $organization->members()->syncWithoutDetaching([$member->id => ['joined_at' => $memberJoined]]);
            }

            $workspaces[] = ['organization' => $organization, 'owner' => $owner, 'profile' => $profile];
        }

        // A handful of accounts that never got going — every real platform has them.
        $this->strays();

        return $workspaces;
    }

    protected function strays(): void
    {
        $strays = [
            ['Owen', 'Brackley', 'owen.brackley@hollowaypartners.com', 'pending', 'Holloway Partners', 'GB'],
            ['Ines', 'Castellanos', 'ines.castellanos@quintarra.mx', 'pending', 'Quintarra', 'MX'],
            ['Dmitri', 'Volkov', 'dmitri.volkov@severin-group.com', 'suspended', 'Severin Group', 'PL'],
            ['Aiko', 'Tanaka', 'aiko.tanaka@mirai-retail.jp', 'active', 'Mirai Retail', 'JP'],
            ['Samuel', 'Ndlovu', 'samuel.ndlovu@ubuntufresh.co.za', 'active', 'Ubuntu Fresh', 'ZA'],
            ['Clara', 'Bergmann', 'clara.bergmann@nordwind.de', 'active', 'Nordwind', 'DE'],
        ];

        $defaultRole = Role::where('is_default', true)->first();

        foreach ($strays as [$first, $last, $email, $status, $company, $country]) {
            $created = now()->subDays(rand(3, 200));

            $user = User::updateOrCreate(['email' => $email], [
                'first_name'        => $first,
                'last_name'         => $last,
                'password'          => Hash::make(self::PASSWORD),
                'company'           => $company,
                'country_code'      => $country,
                'status'            => $status,
                'suspension_reason' => $status === 'suspended' ? 'Payment disputed and unresolved after 30 days' : null,
                'email_verified_at' => $status === 'pending' ? null : $created,
                'created_at'        => $created,
                'last_login_at'     => $status === 'pending' ? null : now()->subDays(rand(1, 90)),
                'login_count'       => $status === 'pending' ? 0 : rand(1, 40),
                'trial_ends_at'     => $created->copy()->addDays(14),
                'notification_preferences' => $this->defaultPreferences(),
            ]);

            $user->syncRoles([$defaultRole->id]);
        }
    }

    /* ====================================================== Metric history */

    protected function metricHistory(Organization $org, array $profile): void
    {
        $metrics = Metric::pluck('id', 'key');
        $start = Carbon::today()->subDays(729);
        $rows = [];

        // Derived series stay proportional to revenue so the numbers agree with
        // one another the way they would in a real business.
        $customerBase = (int) round($profile['base'] / 6);
        $runningCustomers = $customerBase;

        for ($day = 0; $day <= 729; $day++) {
            $date = $start->copy()->addDays($day);
            $trend = 1 + ($profile['growth'] * $day);
            $seasonal = $this->seasonalFactor($profile['seasonal'], $date);
            $weekday = $this->weekdayFactor($profile['seasonal'], $date);
            $noise = 1 + ((mt_rand(-1000, 1000) / 1000) * $profile['noise']);

            $revenue = round($profile['base'] * $trend * $seasonal * $weekday * $noise, 2);
            $revenue = max(0, $revenue);

            $orders = max(1, (int) round($revenue / (rand(9200, 15800) / 100)));
            $aov = round($revenue / $orders, 2);
            $sessions = (int) round($orders * rand(2600, 4400) / 100);
            $conversion = round(($orders / max($sessions, 1)) * 100, 2);
            $signups = (int) round($sessions * (rand(180, 340) / 10000));
            $newCustomers = (int) round($signups * (rand(2200, 3800) / 10000));

            $runningCustomers = (int) round($runningCustomers + $newCustomers - ($runningCustomers * (rand(60, 190) / 100000)));
            $churn = round((rand(90, 320) / 100), 2);
            $retention = round(100 - $churn, 2);

            $unsegmented = [
                'revenue' => $revenue,
                'orders' => $orders,
                'average_order_value' => $aov,
                'sessions' => $sessions,
                'signups' => $signups,
                'new_customers' => $newCustomers,
                'customers' => $runningCustomers,
                'conversion_rate' => $conversion,
                'churn_rate' => $churn,
                'retention_rate' => $retention,
                'mrr' => round($revenue * 30 * 0.34, 2),
                'lifetime_value' => round($aov * (rand(310, 680) / 100), 2),
                'gross_margin' => round(rand(3400, 5900) / 100, 1),
                'refund_rate' => round(rand(40, 260) / 100, 2),
                'cost_per_acquisition' => round($aov * (rand(18, 44) / 100), 2),
                'pipeline_value' => round($revenue * (rand(280, 520) / 100), 2),
                'support_tickets' => (int) round($orders * (rand(60, 190) / 10000)),
            ];

            foreach ($unsegmented as $key => $value) {
                if (! isset($metrics[$key])) {
                    continue;
                }

                $rows[] = [
                    'organization_id' => $org->id,
                    'metric_id'       => $metrics[$key],
                    'recorded_on'     => $date->toDateString(),
                    'segment'         => null,
                    'value'           => $value,
                    'created_at'      => $date,
                    'updated_at'      => $date,
                ];
            }

            // Segment splits, only on the last 120 days — that is all the UI reads.
            if ($day > 609) {
                foreach ($profile['channels'] as $channel => $share) {
                    $rows[] = [
                        'organization_id' => $org->id,
                        'metric_id'       => $metrics['revenue'],
                        'recorded_on'     => $date->toDateString(),
                        'segment'         => $channel,
                        'value'           => round($revenue * $share * (1 + (mt_rand(-140, 140) / 1000)), 2),
                        'created_at'      => $date,
                        'updated_at'      => $date,
                    ];
                }

                foreach ($profile['regions'] as $region => $share) {
                    $rows[] = [
                        'organization_id' => $org->id,
                        'metric_id'       => $metrics['customers'],
                        'recorded_on'     => $date->toDateString(),
                        'segment'         => $region,
                        'value'           => round($runningCustomers * $share, 0),
                        'created_at'      => $date,
                        'updated_at'      => $date,
                    ];
                }
            }

            if (count($rows) >= 2000) {
                DB::table('metric_values')->insertOrIgnore($rows);
                $rows = [];
            }
        }

        if ($rows) {
            DB::table('metric_values')->insertOrIgnore($rows);
        }
    }

    /** Shape of the year, by industry. */
    protected function seasonalFactor(string $shape, Carbon $date): float
    {
        $month = (int) $date->month;

        return match ($shape) {
            'retail' => [1 => .78, 2 => .81, 3 => .92, 4 => .95, 5 => 1.02, 6 => .98,
                         7 => .94, 8 => 1.04, 9 => 1.01, 10 => 1.09, 11 => 1.38, 12 => 1.46][$month],
            'logistics' => [1 => .88, 2 => .90, 3 => 1.03, 4 => 1.01, 5 => 1.04, 6 => 1.06,
                            7 => .96, 8 => .93, 9 => 1.08, 10 => 1.12, 11 => 1.18, 12 => 1.05][$month],
            'energy' => [1 => 1.31, 2 => 1.26, 3 => 1.08, 4 => .93, 5 => .84, 6 => .82,
                         7 => .88, 8 => .91, 9 => .89, 10 => 1.02, 11 => 1.19, 12 => 1.29][$month],
            default => 1 + (sin(($month / 12) * 2 * M_PI) * 0.06),
        };
    }

    protected function weekdayFactor(string $shape, Carbon $date): float
    {
        $day = (int) $date->dayOfWeek; // 0 = Sunday

        return match ($shape) {
            'retail'    => [0 => .84, 1 => .96, 2 => 1.01, 3 => 1.03, 4 => 1.06, 5 => 1.14, 6 => .96][$day],
            'logistics' => [0 => .38, 1 => 1.18, 2 => 1.21, 3 => 1.19, 4 => 1.16, 5 => 1.08, 6 => .48][$day],
            'energy'    => [0 => .82, 1 => 1.08, 2 => 1.09, 3 => 1.09, 4 => 1.07, 5 => 1.03, 6 => .84][$day],
            default     => [0 => .62, 1 => 1.14, 2 => 1.16, 3 => 1.15, 4 => 1.12, 5 => 1.05, 6 => .68][$day],
        };
    }

    protected function forecastsAndInsights(array $workspaces): void
    {
        \Illuminate\Support\Facades\Artisan::call('nexora:build-forecasts', ['--days' => 90]);

        $insights = app(InsightService::class);

        foreach ($workspaces as $workspace) {
            $insights->generateFor($workspace['organization'], '30d');
            $insights->generateFor($workspace['organization'], '7d');
        }
    }

    /* ============================================================== Billing */

    // protected function billing(array $workspaces): void
    // {
    //     $billing = app(BillingService::class);

    //     foreach ($workspaces as $index => $workspace) {
    //         $plan = Plan::where('slug', $workspace['profile']['plan'])->first();
    //         $owner = $workspace['owner'];
    //         $interval = $index % 3 === 0 ? 'yearly' : 'monthly';
    //         $seats = max(1, $workspace['organization']->members()->count());

    //         $subscription = $billing->subscribe($owner, $plan, $interval, null, $seats);

    //         // Backdate so the account has a plausible payment history.
    //         $started = $owner->created_at->copy()->addDays(rand(3, 16));
    //         $subscription->forceFill([
    //             'status'               => 'active',
    //             'trial_ends_at'        => $started->copy()->addDays($plan->trial_days),
    //             'current_period_start' => $interval === 'yearly' ? now()->subMonths(rand(1, 8)) : now()->subDays(rand(2, 26)),
    //             'created_at'           => $started,
    //         ])->save();

    //         $subscription->forceFill([
    //             'current_period_end' => $interval === 'yearly'
    //                 ? $subscription->current_period_start->copy()->addYear()
    //                 : $subscription->current_period_start->copy()->addMonthNoOverflow(),
    //         ])->save();

    //         // Wipe the invoice subscribe() created, then write a real history.
    //         $owner->invoices()->delete();

    //         $periods = $interval === 'yearly' ? 2 : min(14, (int) $started->diffInMonths(now()));

    //         for ($p = $periods; $p >= 0; $p--) {
    //             $issued = $interval === 'yearly'
    //                 ? now()->subYears($p)->subDays(rand(0, 5))
    //                 : now()->subMonthsNoOverflow($p)->subDays(rand(0, 4));

    //             if ($issued->lt($started)) {
    //                 continue;
    //             }

    //             $invoice = $billing->issueInvoice($subscription);

    //             $isCurrent = $p === 0;
    //             $overdue = $p === 1 && $index === 7; // one genuinely overdue account

    //             $invoice->forceFill([
    //                 'issued_on'  => $issued->toDateString(),
    //                 'due_on'     => $issued->copy()->addDays(14)->toDateString(),
    //                 'created_at' => $issued,
    //                 'status'     => $overdue ? 'open' : ($isCurrent && $index % 4 === 1 ? 'open' : 'paid'),
    //             ])->save();

    //             if ($invoice->status === 'paid') {
    //                 $invoice->forceFill([
    //                     'amount_paid' => $invoice->total,
    //                     'paid_at'     => $issued->copy()->addDays(rand(0, 9)),
    //                 ])->save();

    //                 \App\Models\Transaction::create([
    //                     'user_id'      => $owner->id,
    //                     'invoice_id'   => $invoice->id,
    //                     'type'         => 'charge',
    //                     'status'       => 'succeeded',
    //                     'amount'       => $invoice->total,
    //                     'currency'     => $invoice->currency,
    //                     'gateway'      => 'stripe',
    //                     'gateway_reference' => 'ch_'.Str::lower(Str::random(20)),
    //                     'processed_at' => $invoice->paid_at,
    //                     'created_at'   => $invoice->paid_at,
    //                 ]);
    //             }
    //         }

    //         $owner->paymentMethods()->create([
    //             'holder_name' => $owner->name,
    //             'brand'       => ['visa', 'mastercard', 'amex'][$index % 3],
    //             'last_four'   => (string) rand(1000, 9999),
    //             'exp_month'   => rand(1, 12),
    //             'exp_year'    => now()->year + rand(1, 5),
    //             'is_default'  => true,
    //         ]);
    //     }

    //     $this->coupons();
    // }
    protected function billing(array $workspaces): void
{
    $billing = app(BillingService::class);
    $invoiceCounter = 1; // Start counter for this seed run

    foreach ($workspaces as $index => $workspace) {
        $plan = Plan::where('slug', $workspace['profile']['plan'])->first();
        $owner = $workspace['owner'];
        $interval = $index % 3 === 0 ? 'yearly' : 'monthly';
        $seats = max(1, $workspace['organization']->members()->count());

        $subscription = $billing->subscribe($owner, $plan, $interval, null, $seats);

        // Backdate so the account has a plausible payment history.
        $started = $owner->created_at->copy()->addDays(rand(3, 16));
        $subscription->forceFill([
            'status'               => 'active',
            'trial_ends_at'        => $started->copy()->addDays($plan->trial_days),
            'current_period_start' => $interval === 'yearly' ? now()->subMonths(rand(1, 8)) : now()->subDays(rand(2, 26)),
            'created_at'           => $started,
        ])->save();

        $subscription->forceFill([
            'current_period_end' => $interval === 'yearly'
                ? $subscription->current_period_start->copy()->addYear()
                : $subscription->current_period_start->copy()->addMonthNoOverflow(),
        ])->save();

        // Wipe the invoice subscribe() created, then write a real history.
        $owner->invoices()->each(function ($invoice) {
            $invoice->items()->delete();
            $invoice->delete();
        });

        $periods = $interval === 'yearly' ? 2 : min(14, (int) $started->diffInMonths(now()));

        for ($p = $periods; $p >= 0; $p--) {
            $issued = $interval === 'yearly'
                ? now()->subYears($p)->subDays(rand(0, 5))
                : now()->subMonthsNoOverflow($p)->subDays(rand(0, 4));

            if ($issued->lt($started)) {
                continue;
            }

            // Generate a unique invoice number
            $year = $issued->format('Y');
            $number = "NX-{$year}-" . str_pad($invoiceCounter, 5, '0', STR_PAD_LEFT);
            $invoiceCounter++;

            // Create invoice manually instead of using issueInvoice
            $invoice = \App\Models\Invoice::create([
                'number' => $number,
                'user_id' => $owner->id,
                'organization_id' => $workspace['organization']->id,
                'subscription_id' => $subscription->id,
                'status' => 'draft',
                'subtotal' => $subscription->amount,
                'discount_total' => 0,
                'tax_total' => 0,
                'total' => $subscription->amount,
                'currency' => $subscription->currency,
                'tax_label' => 'VAT',
                'tax_rate' => 0,
                'billing_address' => 'Demo billing address',
                'issued_on' => $issued->toDateString(),
                'due_on' => $issued->copy()->addDays(14)->toDateString(),
                'created_at' => $issued,
            ]);

            $isCurrent = $p === 0;
            $overdue = $p === 1 && $index === 7; // one genuinely overdue account

            $invoice->forceFill([
                'status' => $overdue ? 'open' : ($isCurrent && $index % 4 === 1 ? 'open' : 'paid'),
            ])->save();

            if ($invoice->status === 'paid') {
                $paidAt = $issued->copy()->addDays(rand(0, 9));
                $invoice->forceFill([
                    'amount_paid' => $invoice->total,
                    'paid_at' => $paidAt,
                ])->save();

                \App\Models\Transaction::create([
                    'user_id' => $owner->id,
                    'invoice_id' => $invoice->id,
                    'type' => 'charge',
                    'status' => 'succeeded',
                    'amount' => $invoice->total,
                    'currency' => $invoice->currency,
                    'gateway' => 'stripe',
                    'gateway_reference' => 'ch_' . Str::lower(Str::random(20)),
                    'processed_at' => $paidAt,
                    'created_at' => $paidAt,
                ]);
            }
        }

        $owner->paymentMethods()->create([
            'holder_name' => $owner->name,
            'brand' => ['visa', 'mastercard', 'amex'][$index % 3],
            'last_four' => (string) rand(1000, 9999),
            'exp_month' => rand(1, 12),
            'exp_year' => now()->year + rand(1, 5),
            'is_default' => true,
        ]);
    }

    $this->coupons();
}

    protected function coupons(): void
    {
        $coupons = [
            ['LAUNCH25', 'Launch promotion, first three months', 'percent', 25, 500, 3, now()->subMonths(8), now()->addMonths(2)],
            ['PARTNER15', 'Referred by an integration partner', 'percent', 15, null, 12, now()->subYear(), null],
            ['WELCOME50', 'First invoice discount for new workspaces', 'fixed', 50, 200, 1, now()->subMonths(3), now()->addMonths(6)],
            ['CONF2025', 'Conference stand signups', 'percent', 30, 150, 2, now()->subYear(), now()->subMonths(4)],
        ];

        foreach ($coupons as [$code, $description, $type, $value, $max, $months, $starts, $expires]) {
            \App\Models\Coupon::updateOrCreate(['code' => $code], [
                'description'     => $description,
                'type'            => $type,
                'value'           => $value,
                'max_redemptions' => $max,
                'duration_months' => $months,
                'redemption_count'=> $max ? rand(0, (int) ($max * 0.4)) : rand(5, 90),
                'starts_at'       => $starts,
                'expires_at'      => $expires,
                'is_active'       => $expires === null || $expires->isFuture(),
            ]);
        }
    }

    /* =========================================================== Operations */

    protected function operations(array $workspaces): void
    {
        $integrations = Integration::pluck('id', 'slug');
        $metrics = Metric::pluck('id', 'key');

        foreach ($workspaces as $workspace) {
            $org = $workspace['organization'];
            $owner = $workspace['owner'];

            foreach ($workspace['profile']['sources'] as $i => $slug) {
                if (! isset($integrations[$slug])) {
                    continue;
                }

                $errored = $i === 0 && $org->id % 5 === 0;

                DataSource::updateOrCreate(
                    ['organization_id' => $org->id, 'type' => $slug],
                    [
                        'integration_id' => $integrations[$slug],
                        'created_by'     => $owner->id,
                        'name'           => Integration::where('slug', $slug)->value('name'),
                        'status'         => $errored ? 'error' : 'connected',
                        'sync_frequency' => ['hourly', 'hourly', 'daily', 'realtime'][$i % 4],
                        'last_synced_at' => $errored ? now()->subHours(9) : now()->subMinutes(rand(3, 90)),
                        'rows_synced'    => rand(48000, 2400000),
                        'last_error'     => $errored ? 'Authentication rejected — the access token was revoked at the source.' : null,
                        'created_at'     => $owner->created_at->copy()->addDays(rand(0, 6)),
                    ]
                );
            }

            $rules = [
                ['Revenue falls below daily floor', 'revenue', 'lt', round($workspace['profile']['base'] * 0.72, 2), '1d', ['email', 'in_app']],
                ['Conversion rate drops under 2%', 'conversion_rate', 'lt', 2.0, '7d', ['email']],
                ['Churn climbs above 3%', 'churn_rate', 'gt', 3.0, '30d', ['email', 'in_app']],
                ['Any metric swings 20% in a week', 'revenue', 'change_pct', 20, '7d', ['email']],
            ];

            foreach ($rules as $i => [$name, $metricKey, $operator, $threshold, $window, $channels]) {
                $rule = AlertRule::updateOrCreate(
                    ['organization_id' => $org->id, 'name' => $name],
                    [
                        'metric_id' => $metrics[$metricKey],
                        'user_id'   => $owner->id,
                        'operator'  => $operator,
                        'threshold' => $threshold,
                        'window'    => $window,
                        'channels'  => $channels,
                        'is_active' => $i < 3,
                    ]
                );

                // A couple of these have actually fired recently.
                if ($i < 2 && $org->id % 2 === 0) {
                    Alert::updateOrCreate(
                        ['organization_id' => $org->id, 'alert_rule_id' => $rule->id, 'title' => $name],
                        [
                            'body'           => $this->alertBody($name, $workspace['profile']),
                            'category'       => 'metric',
                            'severity'       => $i === 0 ? 'critical' : 'warning',
                            'observed_value' => $threshold * (rand(70, 95) / 100),
                            'created_at'     => now()->subDays(rand(0, 6))->subHours(rand(1, 20)),
                        ]
                    );
                }
            }
        }
    }

    protected function alertBody(string $name, array $profile): string
    {
        return match (true) {
            str_contains($name, 'Revenue') => sprintf(
                'Daily revenue came in below your floor for the second day running. %s is carrying less than usual — it normally accounts for about %d%% of the total.',
                array_key_first($profile['channels']),
                (int) (reset($profile['channels']) * 100),
            ),
            str_contains($name, 'Conversion') => 'Checkout conversion has sat under 2% for four consecutive days. Sessions are steady, so this is a conversion problem rather than a traffic one.',
            str_contains($name, 'Churn') => 'Churn crossed 3% for the first time this quarter, concentrated in accounts that connected only one data source.',
            default => 'This metric moved more than the threshold you set over the window you chose.',
        };
    }

    /* ============================================================ Editorial */

    protected function editorial(array $staff): void
    {
        $categories = [
            ['Method', 'How we calculate things, and why', '#17324F'],
            ['Research', 'Findings from aggregate, anonymised data', '#14705B'],
            ['Product', 'What we shipped and what it is for', '#BC3B22'],
            ['Practice', 'How teams actually run their reporting', '#9A6412'],
        ];

        foreach ($categories as $i => [$name, $description, $color]) {
            Category::updateOrCreate(['slug' => Str::slug($name)], [
                'name' => $name, 'description' => $description, 'color' => $color, 'sort_order' => $i,
            ]);
        }

        foreach (['forecasting', 'retention', 'attribution', 'unit economics', 'data quality', 'reporting', 'seasonality', 'benchmarks'] as $tag) {
            Tag::updateOrCreate(['slug' => Str::slug($tag)], ['name' => Str::title($tag)]);
        }

        $author = $staff['editor'][0] ?? $staff['super-admin'][0];
        $cto = $staff['super-admin'][0];

        $posts = [
            [
                'Method', 'Why our forecasts show a band and not a line',
                'A single projected number is easier to put in a slide and worse at every other job. Here is what the band actually represents.',
                <<<'HTML'
<p>Every forecasting tool faces the same temptation: draw one confident line into the future, because that is what people ask for. We do not do that, and the reason is worth explaining properly.</p>

<h2>What the band is</h2>
<p>Our projection has three parts. A trend line fitted by ordinary least squares over your last twelve weeks. A weekday factor, because a Tuesday and a Saturday are not the same day for most businesses. And a residual spread — the average distance between what the trend predicted and what actually happened.</p>
<p>That third part is where the band comes from. If your history is tidy and the trend explains most of the variation, the residual is small and the band is narrow. If your business is lumpy, the band is wide. It is not decoration; it is a measurement of how much the model has been wrong before.</p>

<h2>Why it widens</h2>
<p>The band gets wider the further out you look, scaled by the square root of the horizon. This is not a stylistic choice either. Errors compound: being 3% off in week one puts you in a slightly different place from which to be 3% off again in week two.</p>
<p>A projection that stays equally confident at day ninety as at day one is telling you something false about itself.</p>

<h2>What to do with it</h2>
<p>Plan against the lower bound and treat the upper as upside. If the two bounds are far enough apart that both would change your decision, the honest answer is that you cannot yet forecast this metric usefully — and knowing that is more valuable than a confident number that happens to be wrong.</p>
<p>We rebuild every forecast nightly. When you connect more history, the band narrows on its own.</p>
HTML,
                ['forecasting', 'method'],
            ],
            [
                'Research', 'Retention is the metric most teams measure wrong',
                'We looked at how 400 workspaces define retention. Almost half of them were measuring something else entirely.',
                <<<'HTML'
<p>Retention sounds like it should be simple. It is not, and the disagreements are not academic — two teams in the same company routinely produce numbers eight points apart and only discover it in a board meeting.</p>

<h2>The three definitions we see</h2>
<p>The first is <strong>logo retention</strong>: what share of customers who were here last period are still here now. Clean, easy to explain, and blind to whether they are spending less.</p>
<p>The second is <strong>revenue retention</strong>: what share of last period's revenue came from the same customers this period. This catches contraction, which logo retention misses entirely.</p>
<p>The third, and the one that causes the most trouble, is <strong>net revenue retention</strong>, which folds expansion back in. It can exceed 100%, which is precisely why people like quoting it and precisely why it hides shrinking customer counts.</p>

<h2>What we found</h2>
<p>Across the workspaces we looked at, teams reporting "retention" to their board were using logo retention about 46% of the time, revenue retention 31%, and net revenue retention 23%. The definition was almost never stated alongside the number.</p>
<p>The gap matters. In our sample, the median business had logo retention 6.4 points higher than revenue retention. If you switch definitions between quarters without saying so, you can manufacture an improvement that never happened.</p>

<h2>The practical fix</h2>
<p>Pick one, write it down, and put the definition next to the number every time you show it. This is unglamorous advice, and it resolves more arguments than any dashboard we have ever built.</p>
HTML,
                ['retention', 'benchmarks'],
            ],
            [
                'Practice', 'The Monday morning problem',
                'Most reporting exists to answer one question at one moment, and almost none of it is built for that.',
                <<<'HTML'
<p>Ask a finance or growth team when they most need their numbers and you get the same answer: Monday morning, before the week gets away from them.</p>
<p>Then ask how they get those numbers. Almost always the answer involves a person, a set of exports, and about ninety minutes.</p>

<h2>Why dashboards did not solve this</h2>
<p>A dashboard is a good tool for exploration and a poor one for a briefing. It hands you a shape and leaves the interpretation open. That interpretation is the actual work, and if a person has to do it every Monday, the tool has moved the labour rather than removed it.</p>
<p>The gap is not between raw data and charts. It is between charts and a sentence.</p>

<h2>What a good brief contains</h2>
<p>Three things, in this order. What changed, stated as a number with its comparison period attached. Why it changed, traced to the segment or channel actually responsible. And what it implies, stated plainly enough that someone can disagree with it.</p>
<p>That last part matters. A brief you cannot argue with is not a brief; it is a summary. The point of writing the interpretation down is that it becomes contestable.</p>

<h2>What we changed</h2>
<p>Nexora writes that brief each morning before anyone is at their desk. Every figure links back to the rows that produced it, so the argument can be settled by clicking rather than by exporting.</p>
HTML,
                ['reporting', 'practice'],
            ],
            [
                'Method', 'Seasonality is not noise, and treating it as noise costs you',
                'The difference between a business that is shrinking and one that is in February.',
                <<<'HTML'
<p>A retailer looking at January revenue against December will always conclude that something has gone badly wrong. Nothing has gone wrong. It is January.</p>
<p>This sounds obvious stated plainly. It is remarkably easy to get wrong in practice, particularly when an alert fires and nobody stops to ask what month it is.</p>

<h2>Separating the two effects</h2>
<p>Any daily metric carries at least three signals: a long-run trend, a repeating seasonal pattern, and genuine noise. Useful analysis means pulling them apart before drawing conclusions.</p>
<p>We estimate the weekly pattern from your own last twelve weeks rather than assuming a generic shape. A B2B logistics business and a direct-to-consumer store have almost opposite weekend behaviour, and applying the wrong assumption produces confident nonsense.</p>

<h2>Why period-over-period comparison is the safer default</h2>
<p>Comparing the last 30 days against the 30 before it is not perfect — it still straddles month boundaries — but it is far less prone to seasonal illusion than month-on-month, and far more responsive than year-on-year.</p>
<p>That is why every comparison in Nexora defaults to the equivalent preceding period rather than the previous calendar month.</p>

<h2>When to override it</h2>
<p>If your business is genuinely calendar-driven — quarterly contracts, annual renewals, an academic year — then year-on-year is the honest comparison and you should say so explicitly rather than letting the default stand.</p>
HTML,
                ['seasonality', 'method'],
            ],
            [
                'Product', 'Permission overrides, and why deny beats grant',
                'A small design decision in our access control that has prevented a surprising number of incidents.',
                <<<'HTML'
<p>Role-based access control has a well-known awkward edge: the person who needs almost everything their role gives them, minus one thing.</p>
<p>The usual answer is to create a new role. Do that a few times and you have fourteen roles, three of which differ by a single permission, and nobody can remember which is which.</p>

<h2>Our approach</h2>
<p>Permissions in Nexora resolve in a fixed order. A direct denial on a person wins outright. Then a direct grant. Only then do we look at what their roles allow.</p>
<p>The order matters and it is deliberate: denial first. If an administrator has explicitly revoked something from someone, no role added later can quietly restore it. The safe outcome is the sticky one.</p>

<h2>The authority ranking</h2>
<p>Roles also carry a numeric level. An administrator cannot edit, suspend or delete someone ranked above them, regardless of what permissions they hold. This closes the obvious privilege escalation: granting yourself a bigger role by editing the person who could stop you.</p>

<h2>What this looks like in practice</h2>
<p>Give someone the Finance role, then deny <code>billing.refund</code> on their account specifically. They keep everything else. No new role, no drift, and the override is visible on their profile where an auditor will find it.</p>
HTML,
                ['product'],
            ],
            [
                'Research', 'What 2.4 billion daily data points say about attribution',
                'Last-click attribution is still the default almost everywhere. Here is roughly how wrong it is.',
                <<<'HTML'
<p>Attribution is the question every marketing team asks and the one every analytics tool answers badly. We can at least say something about the size of the error.</p>

<h2>The comparison</h2>
<p>For workspaces that connect both ad platforms and a payments source, we can compare what the ad platform claims it drove against what actually landed as revenue. The platforms are not lying, exactly. They are answering a different question and presenting it as if it were this one.</p>
<p>In aggregate across our sample, self-reported platform conversions exceeded verifiable revenue-linked conversions by a median of 34%. The overlap — the same order counted by two platforms — accounted for most of it.</p>

<h2>The channel that gets robbed</h2>
<p>Consistently, the underrated channel is partner and referral traffic. It rarely holds the last click, so it rarely gets the credit, and it is therefore chronically underfunded relative to what it produces.</p>
<p>In our data, partner-attributed revenue under a first-touch model was on average 2.1 times what last-click assigned it.</p>

<h2>What we would actually recommend</h2>
<p>Do not pick a model and trust it. Look at the same period under first-touch and last-click, and treat the gap as the honest range. If a spending decision would go the same way under both, make it. If it would not, you do not yet have the evidence to make it.</p>
HTML,
                ['attribution', 'research'],
            ],
            [
                'Practice', 'Alert fatigue is a design failure, not a user failure',
                'If your team ignores alerts, the alerts are wrong. Here is how we ration ours.',
                <<<'HTML'
<p>Every monitoring system eventually gets ignored. It is not because the people using it stopped caring. It is because the system stopped being worth caring about.</p>

<h2>The mechanics of it</h2>
<p>An alert that fires when nothing is wrong teaches its reader to dismiss the next one without looking. Do that a dozen times and you have trained a team to ignore precisely the thing you built to get their attention.</p>

<h2>Three rules we follow</h2>
<p>One alert per rule per day, however often the condition holds. A metric sitting below a threshold for six hours is one situation, not twenty-four.</p>
<p>Severity scales with overshoot. Crossing a threshold by 3% and crossing it by 60% are different events and should not arrive looking identical.</p>
<p>Every alert states the observed value, the threshold and the window. If the reader cannot tell in one sentence whether it matters, the alert has failed even if the underlying detection was correct.</p>

<h2>The test</h2>
<p>If your team can describe an alert as "the one that always goes off", delete or retune it today. It is costing you more than the condition it watches.</p>
HTML,
                ['reporting', 'practice'],
            ],
            [
                'Method', 'Currency conversion, and the multinational reporting trap',
                'Converting at today\'s rate makes last year look like something that never happened.',
                <<<'HTML'
<p>If you run in more than one currency, you have already met this problem, possibly without noticing.</p>

<h2>The trap</h2>
<p>Convert historical revenue at today's exchange rate and you rewrite the past. A euro-denominated quarter from eighteen months ago becomes a different number every time the rate moves, and your growth chart shows movement that has nothing to do with your business.</p>
<p>Convert at the rate on each transaction date and history stays fixed — but now year-on-year comparisons mix currency movement with commercial performance, and you cannot tell which is which.</p>

<h2>What we do</h2>
<p>Both, and we label them. Reported figures use the rate at the time of the transaction, so history does not move. Constant-currency figures hold the rate fixed at the start of the comparison period, so the growth number reflects trading rather than FX.</p>
<p>The difference between the two is itself a useful number: it tells you how much of your growth the treasury department produced.</p>

<h2>The practical advice</h2>
<p>Show reported figures to auditors and constant-currency to operators. Never show one and call it the other.</p>
HTML,
                ['unit economics', 'method'],
            ],
            [
                'Product', 'Five ways to sign in, and why we built all of them',
                'Passwords, codes, links, authenticator apps and social. Each solves a different real problem.',
                <<<'HTML'
<p>Adding sign-in methods is usually treated as scope creep. In our case each one arrived because a specific customer could not use what we had.</p>

<h2>Password</h2>
<p>The default, because it is what everyone expects and it works when a phone is dead or a network is down. Ten characters minimum, checked against known breach lists, with lockout after repeated failures.</p>

<h2>One-time code by email</h2>
<p>Built for shared operational accounts where nobody wanted to circulate a password. A six-digit code, valid for ten minutes, useful once.</p>

<h2>One-time code by SMS</h2>
<p>Requested by a logistics customer whose warehouse staff had phones but not company email. Same mechanism, different delivery.</p>

<h2>Sign-in link</h2>
<p>For people who genuinely never remember and would otherwise reset their password every visit. A signed, single-use URL that expires in fifteen minutes.</p>

<h2>Social sign-in</h2>
<p>Google, GitHub and LinkedIn. Fastest path for a new trial, and it removes one credential from the world.</p>

<h2>The layer on top</h2>
<p>All five can carry a second factor: an authenticator app, or a code by email or SMS. Trusted devices remember for thirty days so the second step does not become a daily tax.</p>
HTML,
                ['product'],
            ],
        ];

        foreach ($posts as $i => [$categoryName, $title, $excerpt, $body, $tags]) {
            $published = now()->subDays(($i * 17) + rand(2, 9));

            $slug = Str::slug($title);

            $post = Post::updateOrCreate(['slug' => $slug], [
                'title'        => $title,
                'cover_path'   => $this->assetIfPresent("assets/img/editorial/{$this->coverSlug($i)}.jpg"),
                'category_id'  => Category::where('name', $categoryName)->value('id'),
                'author_id'    => in_array($categoryName, ['Method', 'Product'], true) ? $cto->id : $author->id,
                'excerpt'      => $excerpt,
                'body'         => $body,
                'status'       => 'published',
                'published_at' => $published,
                'is_featured'  => $i === 0,
                'view_count'   => rand(340, 14800),
                'meta_description' => $excerpt,
                'created_at'   => $published->copy()->subDays(rand(1, 6)),
            ]);

            $post->tags()->sync(Tag::whereIn('slug', array_map(fn ($t) => Str::slug($t), $tags))->pluck('id'));
        }

        // One scheduled and one draft, so the admin list is not uniformly green.
        Post::updateOrCreate(['slug' => 'benchmarks-q4-preview'], [
            'title'        => 'Q4 benchmarks: what good looks like this quarter',
            'category_id'  => Category::where('name', 'Research')->value('id'),
            'author_id'    => $author->id,
            'excerpt'      => 'Aggregate, anonymised figures from across the platform, by industry and company size.',
            'body'         => '<p>Draft in progress — figures are being finalised.</p>',
            'status'       => 'scheduled',
            'published_at' => now()->addDays(6),
        ]);

        Post::updateOrCreate(['slug' => 'cohort-analysis-without-a-data-team'], [
            'title'       => 'Cohort analysis without a data team',
            'category_id' => Category::where('name', 'Practice')->value('id'),
            'author_id'   => $author->id,
            'excerpt'     => 'The three cohort views that answer most questions, and how to read them.',
            'body'        => '<p>Outline only so far.</p>',
            'status'      => 'draft',
        ]);
    }

    protected function caseStudies(): void
    {
        $studies = [
            [
                'Meridian Retail', 'Retail', 'North America',
                'Cut month-end reporting from nine days to one, and found $1.2M in mispriced inventory doing it',
                'Meridian ran 340 stores across four regions on a reporting cycle that took nine working days to close. By the time regional directors saw performance, the month they were looking at was already a third gone. Three separate systems each held a partial version of the truth, and reconciling them was one analyst\'s entire job.',
                'They connected Shopify, Stripe, QuickBooks and their Klaviyo campaigns in an afternoon. The finance team defined revenue once, in Nexora, and every downstream report inherited that definition. Regional directors got a scheduled Monday brief instead of waiting for the close.',
                'Month-end close dropped from nine days to one. Within the first quarter, segment breakdowns surfaced a pricing error affecting a category across two regions — roughly $1.2M in margin that had been quietly leaking for eleven months.',
                [['9 → 1', 'Days to close'], ['$1.2M', 'Margin recovered'], ['340', 'Stores reporting daily']],
            ],
            [
                'Northgate Logistics', 'Logistics', 'Europe',
                'Spotted a 14% contract margin decline four months before it would have surfaced in the accounts',
                'Northgate moves freight across eight countries on a mix of long-term contracts and spot work. Contract profitability was only visible at quarter-end, by which point a bad rate had usually been running for months. Their existing BI tool produced dashboards nobody outside the analytics team could interpret.',
                'They connected NetSuite, their operational Postgres, Salesforce and Zendesk. Alert rules were set on contract margin by corridor, with a 7-day window and a 10% change threshold.',
                'An alert fired in week three on a Benelux corridor where fuel surcharges had stopped tracking actual cost. The margin decline was 14% and had been running for six weeks. Caught at quarter-end, it would have cost an estimated £340,000.',
                [['£340k', 'Loss avoided'], ['14%', 'Margin decline caught'], ['4 months', 'Earlier than before']],
            ],
            [
                'Kestrel Health', 'Healthcare', 'North America',
                'Gave a 60-person clinical operations team its own numbers, without adding an analyst',
                'Kestrel\'s operations team relied on a single analyst for every question. The queue was two weeks long, and by the time an answer arrived the decision had usually been made without it.',
                'Rather than hiring, they connected Stripe, HubSpot and the operational sheets the team already maintained, then gave every department head access to the assistant. Questions that used to enter a queue now get answered in the moment, from live data.',
                'The analyst queue went from around forty open requests to under five. The analyst now works on modelling rather than fetching. Referral-source analysis, previously a quarterly exercise, runs continuously and shifted marketing spend by 22%.',
                [['40 → 5', 'Open requests'], ['22%', 'Spend reallocated'], ['0', 'Analysts hired']],
            ],
            [
                'Voltari Energy', 'Energy', 'Europe',
                'Made seasonal demand legible enough to plan procurement against',
                'Voltari\'s demand swings 60% between summer and winter. Their procurement team was effectively planning against last year\'s numbers, adjusted by intuition, because nothing they had separated seasonal pattern from underlying trend.',
                'Nexora\'s forecasting decomposes the trend, the annual seasonal shape and the weekday pattern separately, each rebuilt nightly from their own history. Procurement plans against the lower bound of the 90-day projection.',
                'Forward purchasing accuracy improved materially in the first winter. The team reports that the widening confidence band changed how they talk about risk internally — a wide band is now an accepted reason to hedge rather than a sign the tool is broken.',
                [['60%', 'Seasonal swing handled'], ['90 days', 'Planning horizon'], ['1st winter', 'Payback period']],
            ],
            [
                'Sable & Finch', 'Retail', 'Asia Pacific',
                'A two-person team running the reporting of a company five times its size',
                'Sable & Finch grew from a market stall to a national retailer in four years with no finance hire. The founder was still building the monthly numbers by hand in a spreadsheet at midnight.',
                'Shopify, Stripe, Meta Ads and Klaviyo connected in under an hour. The founder set a weekly digest and stopped building the spreadsheet.',
                'The founder estimates about six hours a week returned. More usefully, channel breakdowns showed that social was producing 36% of revenue on 12% of spend, which redirected the following quarter\'s budget entirely.',
                [['6 hrs', 'Returned weekly'], ['36%', 'Revenue from social'], ['1 hr', 'To set up']],
            ],
            [
                'Arcadia Bank', 'Financial services', 'Asia Pacific',
                'Passed an internal audit on reporting lineage for the first time',
                'Arcadia\'s BI reporting had grown organically across four business lines. Internal audit could not trace a figure on a board pack back to a source system without a two-week exercise, and had flagged it twice.',
                'Every Nexora figure carries lineage to the source rows that produced it, and every change to a definition is written to an immutable audit log with before and after values. Access is governed by roles with an authority ranking, so nobody can quietly widen their own permissions.',
                'The next audit cycle cleared reporting lineage without a finding. The audit log export became a standing quarterly artefact rather than a two-week reconstruction exercise.',
                [['0', 'Audit findings'], ['4', 'Business lines unified'], ['2 wks → 0', 'Reconstruction time']],
            ],
        ];

        foreach ($studies as $i => [$company, $industry, $region, $headline, $challenge, $solution, $outcome, $metrics]) {
            CaseStudy::updateOrCreate(['slug' => Str::slug($company)], [
                'company'    => $company,
                'industry'   => $industry,
                'region'     => $region,
                'headline'   => $headline,
                'challenge'  => $challenge,
                'solution'   => $solution,
                'outcome'    => $outcome,
                'metrics'    => array_map(fn ($m) => ['value' => $m[0], 'label' => $m[1]], $metrics),
                'cover_path' => $this->assetIfPresent('assets/img/case-studies/'.Str::slug($company).'.jpg'),
                'is_published' => true,
                'sort_order' => $i,
            ]);
        }
    }

    protected function testimonials(): void
    {
        $testimonials = [
            ['Dana Whitfield', 'VP Commercial Finance', 'Meridian Retail', 'US', 5, true,
             'We closed nine days faster in the first month. What actually changed my mind was smaller: the regional directors stopped emailing me to ask what a chart meant, because the brief already told them.'],
            ['Eleanor Fairhurst', 'Group Finance Director', 'Northgate Logistics', 'GB', 5, true,
             'It caught a margin problem on one corridor six weeks in. That single alert paid for the contract several times over, and I am not usually the person who says things like that.'],
            ['Marcus Adeyemi', 'Head of Operations', 'Kestrel Health', 'CA', 5, true,
             'Our analyst had a two-week queue. Now department heads ask the assistant and get an answer with the figures attached. He has gone back to doing actual analysis.'],
            ['Johanna Reinhardt', 'Director of Commercial Analytics', 'Voltari Energy', 'DE', 4, false,
             'The confidence band was the thing. Procurement finally has a defensible way to talk about uncertainty instead of arguing about whose spreadsheet is right.'],
            ['Tobias Ng', 'Founder', 'Sable & Finch', 'AU', 5, false,
             'I was building the monthly numbers by hand at midnight. Now I read them over coffee. That is the entire review.'],
            ['Wei Lin Tan', 'Head of Business Intelligence', 'Arcadia Bank', 'SG', 5, false,
             'Internal audit cleared our reporting lineage without a finding. Anyone who has been through that process will understand what a sentence like that is worth.'],
            ['Curtis Halloway', 'Plant Controller', 'Ridgeway Manufacturing', 'US', 4, false,
             'Setup was genuinely an afternoon, which I did not believe going in. The bit I did not expect was how much it exposed about which of our own systems disagreed with each other.'],
            ['Beatriz Solano', 'Managing Partner', 'Halcyon Studios', 'ES', 5, false,
             'We are eleven people. I expected a tool built for enterprises to feel absurd at our size. It does not — it just answers the questions I would have asked anyway.'],
        ];

        foreach ($testimonials as $i => [$name, $title, $company, $country, $rating, $featured, $quote]) {
            Testimonial::updateOrCreate(['author_name' => $name, 'company' => $company], [
                'author_title' => $title,
                'avatar_path'  => $this->assetIfPresent('assets/img/avatars/'.Str::slug($name).'.jpg'),
                'quote'        => $quote,
                'rating'       => $rating,
                'country_code' => $country,
                'is_featured'  => $featured,
                'is_published' => true,
                'sort_order'   => $i,
            ]);
        }
    }

    protected function faqs(): void
    {
        $faqs = [
            ['general', 'How long does setup actually take?', 'Most workspaces connect their first source in under fifteen minutes and see numbers within the hour. A full setup across four or five systems is usually an afternoon. There is no warehouse to build and nothing to install.'],
            ['general', 'Do you need write access to our systems?', 'No. Every connector uses read-only credentials, and you can revoke them from your settings page at any time without contacting us. Where a system offers a scoped read role, we ask for that rather than a full one.'],
            ['general', 'What happens to our data if we leave?', 'You can export everything at any point while your account is open. After cancellation we keep data for 90 days in case you come back, then delete it. If you want it deleted sooner, ask and we will do it.'],
            ['general', 'Can we use this in more than one currency?', 'Yes. Each workspace has a reporting currency, and we hold both reported and constant-currency figures so growth numbers are not distorted by exchange rate movement.'],
            ['general', 'Is there a limit on how much we can ask the assistant?', 'No. Pricing is per workspace, not per query. Ask it a hundred questions a day if that is useful.'],
            ['general', 'What languages is the product available in?', 'The interface is available in English, French, Spanish, Arabic and Urdu, with right-to-left support where it applies. Briefs and reports are generated in your chosen language.'],

            ['product', 'Where do the numbers in a brief come from?', 'Every figure traces back to rows in a source system you connected. Click any number in a brief and you get the underlying data, the date range and the definition being used.'],
            ['product', 'How accurate are the forecasts?', 'That depends on your history, which is why every forecast carries a confidence band rather than a single line. Under three weeks of data, we say so rather than guessing. The band widens the further out the projection runs.'],
            ['product', 'Can we define our own metrics?', 'Yes. You can define a metric once, in your own terms, and every chart, alert and report uses that definition. This is usually the first thing teams do and it settles a lot of arguments.'],
            ['product', 'Does it work if our data is messy?', 'Usually. We flag gaps rather than quietly filling them, and a metric with thin history produces a cautious answer rather than a confident wrong one. What we cannot do is invent data that was never collected.'],
            ['product', 'Is there an API?', 'Yes. Personal access tokens with scoped abilities, rate limited per token, documented and versioned. You can read metrics and write your own values into the same fact table the product uses.'],

            ['billing', 'Can we change plan mid-cycle?', 'Yes, at any time. We credit the unused portion of your current plan against the new one automatically. There is no phone call and nobody will try to retain you.'],
            ['billing', 'Is there a contract or minimum term?', 'Monthly plans are month to month. Yearly plans run for the year at a lower rate. You can cancel either from your billing page in two clicks.'],
            ['billing', 'What happens when the trial ends?', 'Nothing dramatic. Your workspace becomes read-only and scheduled reports pause. Your data stays put. Pick a plan whenever you are ready and everything resumes.'],
            ['billing', 'Do you charge per query or per row?', 'No. You pay per workspace, with generous limits on sources and seats. We have watched teams ration questions under per-query pricing and it defeats the point of the product.'],
            ['billing', 'Can we pay by invoice rather than card?', 'On Scale, yes. Talk to sales and we will set up terms.'],

            ['security', 'How do you handle access control?', 'Roles with a numeric authority ranking, plus per-person permission overrides where a denial always beats a grant. An admin cannot edit or suspend anyone ranked above them.'],
            ['security', 'Do you support two-step verification?', 'Yes — authenticator app, email code or SMS, with single-use recovery codes and trusted devices that remember for thirty days. Administrators can be required to use it.'],
            ['security', 'Is there an audit trail?', 'Every change to a tracked record is written with before and after values, the person responsible and the time. It is exportable, and on Scale it is retained for two years.'],
        ];

        foreach ($faqs as $i => [$group, $question, $answer]) {
            Faq::updateOrCreate(['question' => $question], [
                'answer' => $answer, 'group' => $group, 'sort_order' => $i, 'is_published' => true,
            ]);
        }
    }

    protected function pages(): void
    {
        $pages = [
            ['Privacy policy', 'privacy', true, <<<'HTML'
<p>This policy explains what Nexora collects, why, and what you can do about it. It is written to be read rather than to be defensible, so if anything here is unclear, write to us and we will fix the wording.</p>
<h2>What we collect</h2>
<p>Account information you give us: name, work email, company, and optionally a phone number for sign-in codes. Usage information about how you interact with the product, used to find bugs and understand which features earn their place. And the business data you connect, which we process to produce your metrics and briefs.</p>
<h2>What we do not do</h2>
<p>We do not sell your data. We do not use the business data you connect to train models that serve other customers. We do not share it with advertisers, and we have no advertising business.</p>
<h2>Where it lives</h2>
<p>Data is stored in the region you choose when your workspace is created. Backups stay in that region. Sub-processors are listed on request and we notify you before adding one that touches customer data.</p>
<h2>Your rights</h2>
<p>You can export everything at any time from your account. You can ask us to delete it and we will, within thirty days, except where we are legally required to retain billing records. You can object to processing, and you can complain to your local data protection authority.</p>
<h2>Retention</h2>
<p>Active accounts keep data as long as they are active. After cancellation we hold it for ninety days, then delete it. Activity logs are kept for ninety days, audit logs for two years.</p>
<h2>Contact</h2>
<p>Write to privacy@nexora.io. A person answers, usually within two working days.</p>
HTML],
            ['Terms of service', 'terms', true, <<<'HTML'
<h2>The agreement</h2>
<p>By creating an account you agree to these terms. If you are agreeing on behalf of a company, you are confirming you have the authority to do so.</p>
<h2>What we provide</h2>
<p>Access to the Nexora platform as described on our website, on the plan you have chosen. We aim for 99.9% monthly availability and publish incidents when we miss it.</p>
<h2>What you agree to</h2>
<p>To only connect data you have the right to connect. To keep your credentials secure and tell us promptly if they are compromised. Not to attempt to access other customers' data, probe our infrastructure without written permission, or resell access without an agreement.</p>
<h2>Your data</h2>
<p>You own it. We process it to provide the service and for no other purpose. We do not use it to train models that serve other customers.</p>
<h2>Payment</h2>
<p>Plans are billed in advance, monthly or yearly. Changes take effect immediately with the unused portion credited. Invoices are due within fourteen days. Repeated non-payment may result in suspension, with notice.</p>
<h2>Cancellation</h2>
<p>Cancel at any time from your billing page. Access continues to the end of the period you have paid for. We do not refund unused time on monthly plans, and prorate yearly plans on request.</p>
<h2>Liability</h2>
<p>Nexora produces analysis to inform your decisions. It does not make them. Our liability is limited to the amount you paid in the twelve months before a claim.</p>
<h2>Changes</h2>
<p>We may update these terms. Material changes come with thirty days' notice by email, and you may cancel without penalty if you disagree.</p>
HTML],
            ['Security', 'security', true, <<<'HTML'
<h2>Access to your systems</h2>
<p>Every connector uses read-only credentials. Where a source offers a scoped read role, we request that rather than a general one. You can revoke access from your settings page immediately, without contacting us.</p>
<h2>Encryption</h2>
<p>Data is encrypted in transit with TLS 1.3 and at rest with AES-256. Credentials for connected sources are encrypted separately with keys held in a managed key service.</p>
<h2>Access control</h2>
<p>Role-based permissions with a numeric authority ranking, plus per-person overrides where a denial always wins. Two-step verification by authenticator app, email or SMS, with recovery codes. Administrators can be required to use it.</p>
<h2>Audit</h2>
<p>Every change to a tracked record is logged with before and after values, the person responsible, their IP address and the time. Audit logs are exportable and retained for two years on Scale.</p>
<h2>Our own practices</h2>
<p>Least-privilege access internally, reviewed quarterly. Two-step verification mandatory for all staff. Production access requires an approved reason and is logged. Annual third-party penetration testing, with the summary available under NDA.</p>
<h2>Reporting a vulnerability</h2>
<p>Write to security@nexora.io. We acknowledge within one working day and will keep you updated. We do not pursue legal action against good-faith research.</p>
HTML],
            ['Cookie policy', 'cookies', true, <<<'HTML'
<h2>What we use</h2>
<p>Strictly necessary cookies to keep you signed in and to protect forms against cross-site request forgery. These cannot be turned off without breaking the product.</p>
<p>Preference cookies remembering your chosen language and currency, and whether you have dismissed a banner.</p>
<p>A device cookie, if you choose to trust a device for two-step verification. It lasts thirty days and you can clear it from your security settings.</p>
<h2>What we do not use</h2>
<p>No advertising cookies. No third-party trackers. No cross-site profiling. We measure product usage with first-party, aggregated analytics.</p>
<h2>Managing them</h2>
<p>Your browser can block or clear cookies. Blocking the strictly necessary ones will prevent sign-in from working.</p>
HTML],
            ['Service level agreement', 'sla', false, <<<'HTML'
<h2>Availability</h2>
<p>We target 99.9% monthly availability for the Scale plan, measured against successful responses from the application and API, excluding scheduled maintenance announced at least five days in advance.</p>
<h2>Credits</h2>
<p>Below 99.9%: a 10% credit on that month. Below 99.0%: 25%. Below 95.0%: 50%. Credits are applied to the following invoice on request within thirty days.</p>
<h2>Support response</h2>
<p>Urgent, service unavailable: one hour. High, major feature impaired: four working hours. Normal: one working day. Low: three working days.</p>
<h2>Maintenance</h2>
<p>Planned maintenance runs in the lowest-traffic window for your data region and is announced in advance through the in-product banner and by email to workspace owners.</p>
HTML],
        ];

        foreach ($pages as [$title, $slug, $footer, $body]) {
            Page::updateOrCreate(['slug' => $slug], [
                'title'            => $title,
                'body'             => $body,
                'is_published'     => true,
                'show_in_footer'   => $footer,
                'meta_description' => Str::limit(strip_tags($body), 155),
            ]);
        }
    }

    protected function team(): void
    {
        $team = [
            ['Adaeze Okonkwo', 'Co-founder and CTO', 'San Francisco', 'Built and ran the analytics platform at a retail group with 900 stores. Started Nexora after producing the same weekly reconciliation for the fourth year running.'],
            ['Tomas Lindqvist', 'Co-founder and Head of Platform', 'Stockholm', 'Spent a decade on data infrastructure at scale. Believes most analytics problems are actually definition problems wearing a technical costume.'],
            ['Priya Raghunathan', 'Financial Controller', 'London', 'Chartered accountant who has closed more month-ends than she would like to count. Designs how our invoicing and revenue reporting behave.'],
            ['Marcus Bellweather', 'Editorial Lead', 'Manchester', 'Former financial journalist. Writes the research notes and argues with the engineers about whether a sentence is actually true.'],
            ['Yusuf Demirci', 'Support Manager', 'Istanbul', 'Answers the hard tickets and turns the recurring ones into product changes. Reads every piece of feedback that comes in.'],
            ['Renata Vasconcelos', 'Account Executive', 'São Paulo', 'Runs demos across Latin America and EMEA. Will tell you if Nexora is the wrong fit, which happens more often than our sales targets would prefer.'],
            ['Hannah Okafor', 'Support Specialist', 'Lagos', 'Handles onboarding for new workspaces and wrote most of our connector documentation.'],
            ['Kenji Watanabe', 'Staff Engineer, Forecasting', 'Tokyo', 'Owns the projection models. Responsible for the confidence bands, and for refusing to remove them when asked.'],
        ];

        foreach ($team as $i => [$name, $role, $location, $bio]) {
            TeamMember::updateOrCreate(['name' => $name], [
                'role' => $role, 'location' => $location, 'bio' => $bio,
                'photo_path' => $this->assetIfPresent('assets/img/team/'.Str::slug($name).'.jpg'),
                'is_published' => true, 'sort_order' => $i,
            ]);
        }
    }

    protected function jobs(): void
    {
        $jobs = [
            ['Senior Backend Engineer', 'Engineering', 'Remote (Europe)', 'Full-time', '€95,000 – €130,000',
             'Own the data pipeline that ingests, normalises and stores everything our customers connect.',
             "You will work on the part of Nexora that decides whether a number is right. That means connector reliability, metric computation, and the query layer that everything else reads from.\n\nWe are looking for someone with substantial PHP or Go experience, comfortable with relational databases under real load, and interested in correctness as a first-order concern rather than a testing afterthought.\n\nYou will be the third engineer on the data team. There is no on-call rota yet; you will help design it.\n\nWe interview with a paid take-home task rather than a whiteboard, and we tell you the answer either way within a week."],
            ['Product Designer', 'Design', 'Remote (Europe or Americas)', 'Full-time', '€80,000 – €105,000',
             'Shape how complex analysis becomes something a person can act on in thirty seconds.',
             "Most analytics products are designed for the person building the chart. We design for the person reading it at 8am with four other things on their mind.\n\nYou will own the customer-facing interface end to end: the brief, the dashboard, the assistant. You will work directly with engineering — we do not have a handoff process and are not planning to build one.\n\nWe want to see work where you made something dense feel simple without hiding the complexity. Portfolio matters more than years."],
            ['Customer Success Manager', 'Customer', 'London or Remote (UK)', 'Full-time', '£55,000 – £72,000',
             'Get new workspaces from signup to their first genuinely useful brief.',
             "The first two weeks decide whether a customer stays. You will run that period: connecting sources, agreeing metric definitions, and making sure the right people are getting the right brief.\n\nThis is not a ticket-closing role. You will spend most of your time on calls understanding how a business actually measures itself, then configuring Nexora to match.\n\nExperience in analytics, finance or operations matters more than experience in customer success."],
            ['Data Scientist, Forecasting', 'Engineering', 'Remote (Global)', 'Full-time', 'Competitive',
             'Improve the models behind our projections without making them less honest.',
             "Our forecasting is deliberately simple: a fitted trend, weekday seasonality, and an empirical residual band. It is simple because we can explain every part of it to a customer.\n\nWe want to make it better without losing that. If your instinct is to reach for something more sophisticated and less explicable, this will be a frustrating role.\n\nStrong statistics background required. Time series experience essential. You will need to be comfortable defending a model choice to a finance director."],
            ['Solutions Engineer', 'Customer', 'Singapore', 'Full-time', 'S$110,000 – S$145,000',
             'Support demos and technical evaluations across APAC.',
             "You will sit between sales and engineering: running technical demos, scoping connector work, and answering the security questionnaire that arrives with every enterprise deal.\n\nWe need someone who can read a customer's schema and tell them honestly whether Nexora will help. Sometimes the answer is no, and saying so early is part of the job.\n\nSQL fluency required. Experience with at least one major CRM or ERP strongly preferred."],
            ['Technical Writer', 'Product', 'Remote (Europe)', 'Part-time', '€45,000 pro rata',
             'Own the documentation, the connector guides and the API reference.',
             "Our documentation is currently written by whoever built the thing. It is accurate and hard to read.\n\nYou would own it: connector setup guides, the API reference, and the in-product help. This is a part-time role, around three days a week, with flexibility on how those days fall.\n\nYou should be able to read code well enough to check that an example works before publishing it."],
        ];

        foreach ($jobs as [$title, $department, $location, $type, $salary, $summary, $description]) {
            JobOpening::updateOrCreate(['slug' => Str::slug($title)], [
                'title'           => $title,
                'department'      => $department,
                'location'        => $location,
                'employment_type' => $type,
                'salary_range'    => $salary,
                'summary'         => $summary,
                'description'     => $description,
                'is_open'         => true,
            ]);
        }
    }

    /* ============================================================== Inbound */

    protected function inbound(array $staff, array $workspaces): void
    {
        $agents = array_merge($staff['support'] ?? [], $staff['sales'] ?? []);

        $messages = [
            ['Priyanka Deshmukh', 'p.deshmukh@vellorefoods.in', 'Vellore Foods', 'IN', 'pricing',
             'Pricing for a 40-person team across three countries',
             "We run food distribution across India, UAE and Singapore with three separate ERP instances. Around 40 people would need access, though only about eight would use it daily.\n\nTwo questions before we start a trial. First, does the seat count on Growth include read-only viewers, or only people who can change things? Second, can each country report in its own currency while the group consolidates in USD?\n\nHappy to take a call if that is easier.", 'new'],
            ['Gordon Achterberg', 'g.achterberg@brandstoftrans.nl', 'Brandstof Transport', 'NL', 'demo',
             'Demo request — fuel logistics, 200 vehicles',
             "Saw the Northgate case study and the corridor margin example is almost exactly our problem. We run 200 vehicles across Benelux and Germany and our margin visibility is quarterly at best.\n\nWe use a custom dispatch system on Postgres plus Exact Online for accounts. Would want to understand what connecting the custom system involves before committing to a trial.\n\nAvailable most mornings CET.", 'in_progress'],
            ['Amelia Fontaine', 'amelia@fontainecosmetiques.fr', 'Fontaine Cosmétiques', 'FR', 'support',
             'Shopify connector showing yesterday\'s numbers only',
             "Our Shopify source connected fine and backfilled correctly, but since Tuesday it has only been showing data up to the previous day rather than through to the current hour.\n\nThe source status shows Connected with no error. Sync frequency is set to hourly. Nothing changed on our side that I am aware of.\n\nNot urgent but it makes the morning brief less useful than it was.", 'replied'],
            ['Thomas Kowalczyk', 't.kowalczyk@severingroup.pl', 'Severin Group', 'PL', 'other',
             'Reseller arrangement for Central Europe',
             "We implement analytics and BI for mid-market manufacturers across Poland, Czechia and Slovakia. Roughly 60 active clients.\n\nInterested in whether you have a partner or reseller programme. We would want to handle implementation and first-line support ourselves.\n\nWho would be the right person to speak to about this?", 'new'],
            ['Naledi Mokoena', 'naledi.mokoena@thabofinancial.co.za', 'Thabo Financial', 'ZA', 'partnership',
             'Integration partnership — we build lending software',
             "We provide loan management software to about 300 microfinance institutions across sub-Saharan Africa. Several have asked us for better reporting than we can justify building.\n\nWould you be open to a technical integration where our customers can connect their instance to Nexora? We have a stable REST API and would do the connector work if you can advise on the metric mapping.", 'in_progress'],
            ['Hiroshi Yamamoto', 'h.yamamoto@miraiseika.jp', 'Mirai Seika', 'JP', 'pricing',
             'Data residency in Japan',
             "Considering Scale for our confectionery business. Our compliance team requires that data does not leave Japan.\n\nYour security page mentions choosing a region. Is Japan one of the available regions, and would backups also stay in-region? This is a hard requirement for us.", 'new'],
            ['Erica Lindgren', 'erica.lindgren@nordvinter.se', 'Nordvinter', 'SE', 'demo',
             'Seasonal retail — does the forecasting handle a 70% swing?',
             "We sell winter sports equipment. December through February is roughly 70% of annual revenue, and every forecasting tool we have tried either smooths that away or panics about it in July.\n\nThe seasonality article suggested you handle this properly. Can we see it against our own two years of Shopify data before committing?", 'in_progress'],
            ['Daniel Osei-Bonsu', 'daniel@accraworks.gh', 'Accra Works', 'GH', 'support',
             'Two-step verification lockout',
             "I changed phones and did not export the authenticator entries first. I have my recovery codes but the two I tried were both rejected — I suspect I used them during setup testing and forgot.\n\nAccount email is daniel@accraworks.gh. I am the workspace owner so there is nobody else who can reset it. What do you need from me to verify identity?", 'replied'],
            ['Camille Roux', 'c.roux@atelierverdunois.fr', 'Atelier Verdunois', 'FR', 'press',
             'Interview request — Les Échos, data tooling for mid-market',
             "I am writing a piece for Les Échos on analytics tooling adoption among French mid-market companies, running in about three weeks.\n\nWould one of your founders be available for a 30-minute interview? Particularly interested in the argument in your attribution research note, which contradicts what two of the ad platforms told me.", 'new'],
            ['Stefan Brunner', 'stefan.brunner@alpenlogistik.at', 'Alpen Logistik', 'AT', 'support',
             'Scheduled report going to the wrong timezone',
             "Our weekly report is set to send at 07:00 but arrives at 08:00 for half the recipients. Workspace timezone is Europe/Vienna. Recipients are split between Austria and Germany, which are the same timezone, so I am confused about where the hour is coming from.\n\nSuspect it is a DST handling issue but wanted to check before I start moving the schedule around.", 'in_progress'],
            ['Fatima Al-Rashid', 'f.alrashid@khaleejretail.ae', 'Khaleej Retail', 'AE', 'demo',
             'Arabic interface and right-to-left support',
             "Most of our operations team reads Arabic first. Your site says the interface is available in Arabic with RTL support.\n\nCan we see that in a demo before starting? Specifically I want to see whether charts and the numeric formatting behave correctly, since that is where every other tool we have tried has fallen down.", 'new'],
            ['Robert Nkemelu', 'robert@lagosfreshfoods.ng', 'Lagos Fresh Foods', 'NG', 'pricing',
             'Starter plan limits for a growing team',
             "We are on Starter and have hit the three-source limit. We need to add our Paystack account and a Google Sheet the warehouse maintains.\n\nIs there a way to add sources without going to the full Growth plan, or is upgrading the only path? We are eight people so most of the Growth seats would go unused.", 'replied'],
        ];

        foreach ($messages as $i => [$name, $email, $company, $country, $interest, $subject, $body, $status]) {
            ContactMessage::updateOrCreate(['email' => $email, 'subject' => $subject], [
                'name'         => $name,
                'company'      => $company,
                'country_code' => $country,
                'interest'     => $interest,
                'message'      => $body,
                'status'       => $status,
                'assigned_to'  => in_array($status, ['in_progress', 'replied'], true) && $agents
                    ? $agents[$i % count($agents)]->id : null,
                'replied_at'   => $status === 'replied' ? now()->subDays(rand(1, 5)) : null,
                'ip_address'   => sprintf('%d.%d.%d.%d', rand(2, 223), rand(0, 255), rand(0, 255), rand(1, 254)),
                'source'       => 'contact_form',
                'created_at'   => now()->subDays(rand(0, 26))->subHours(rand(0, 22)),
            ]);
        }

        $this->tickets($workspaces, $agents);
        $this->demoRequests($staff);
        $this->subscribers();
    }

    protected function tickets(array $workspaces, array $agents): void
    {
        $tickets = [
            [0, 'Revenue figure disagrees with our Shopify admin by about 2%', 'high', 'open',
             "Our Nexora revenue for last week reads $61,480. Shopify admin says $62,690 for the same dates.\n\nI suspect it is a refunds timing question — whether a refund is netted on the original order date or the date it was processed. Can you confirm which one Nexora uses so I can reconcile?"],
            [1, 'Add a corridor-level breakdown to the weekly report', 'normal', 'pending',
             "The weekly PDF gives us group-level margin but the useful cut is by corridor. We can see it in the dashboard breakdown but it does not carry through to the scheduled report.\n\nIs that configurable, or would it be a feature request?"],
            [2, 'Assistant returning no data for retention questions', 'normal', 'resolved',
             "Asking about retention returns the no-data message even though the retention chart on the dashboard clearly has values.\n\nRevenue and customer questions work fine."],
            [3, 'API rate limit lower than documented', 'high', 'open',
             "Documentation says 1,000 requests per hour on Scale. We are getting 429 responses at around 600.\n\nToken prefix is nx_7Kq4. This is blocking a nightly sync into our own warehouse."],
            [5, 'Audit log export truncating at 10,000 rows', 'urgent', 'open',
             "Internal audit has asked for the full audit log for the last quarter. The CSV export stops at exactly 10,000 rows.\n\nWe need approximately 34,000. This has a deadline of Friday, hence the priority."],
            [4, 'Can we brand the scheduled report PDF?', 'low', 'closed',
             "Would like our logo on the weekly PDF that goes to the board rather than the Nexora one. Is that possible on Growth?"],
        ];

        foreach ($tickets as $i => [$wsIndex, $subject, $priority, $status, $body]) {
            if (! isset($workspaces[$wsIndex])) {
                continue;
            }

            $created = now()->subDays(rand(1, 18));

            $ticket = Ticket::updateOrCreate(['subject' => $subject], [
                'reference'   => 'TCK-'.str_pad((string) (1040 + $i), 5, '0', STR_PAD_LEFT),
                'user_id'     => $workspaces[$wsIndex]['owner']->id,
                'organization_id' => $workspaces[$wsIndex]['organization']->id,
                'body'        => $body,
                'priority'    => $priority,
                'status'      => $status,
                'category'    => 'Product',
                'assigned_to' => $agents ? $agents[$i % count($agents)]->id : null,
                'first_response_at' => in_array($status, ['pending', 'resolved', 'closed'], true) ? $created->copy()->addHours(rand(1, 9)) : null,
                'resolved_at' => in_array($status, ['resolved', 'closed'], true) ? $created->copy()->addDays(rand(1, 4)) : null,
                'created_at'  => $created,
            ]);

            if ($ticket->first_response_at && $agents) {
                $ticket->replies()->firstOrCreate(
                    ['user_id' => $agents[$i % count($agents)]->id, 'is_internal' => false],
                    [
                        'body'       => $this->ticketReply($subject),
                        'created_at' => $ticket->first_response_at,
                    ]
                );
            }
        }
    }

    protected function ticketReply(string $subject): string
    {
        return match (true) {
            str_contains($subject, 'disagrees') => "Good instinct — it is the refund timing. Nexora nets a refund against the date it was processed, not the original order date, because that is what matches the cash movement in your payment processor.\n\nShopify's admin dashboard nets it against the original order. Over a full month the two converge; within a week you will see exactly the kind of gap you are describing.\n\nIf you would prefer order-date netting for reporting, we can switch that for your workspace. Let me know which you want and I will change it today.",
            str_contains($subject, 'corridor') => "It is configurable, but not from the scheduled report screen yet — which is a fair criticism of the interface.\n\nI have enabled segment breakdowns on your weekly schedule from our side, so Friday's report will carry corridor-level margin. Have a look and tell me if the grouping is the cut you wanted.\n\nMaking this self-serve is on the roadmap for next quarter.",
            str_contains($subject, 'Assistant') => "Found it. Your retention metric was recorded against a segment rather than unsegmented, so the assistant's lookup was missing it while the chart — which reads segments too — found it fine.\n\nI have backfilled the unsegmented series from your existing data. Retention questions should answer correctly now. Sorry for the confusion; the assistant should have told you it was looking in a different place rather than reporting no data at all. We are fixing that message.",
            str_contains($subject, 'rate limit') => "You are right and the documentation is wrong. The Scale default was set to 600 during a change last month and the docs were never updated.\n\nI have raised your token to 2,000 per hour, which should give you headroom on the nightly sync. The documentation fix goes out this week.\n\nApologies — that one is entirely on us.",
            str_contains($subject, 'Audit log') => "The 10,000 row cap is an export default rather than a limit on what we hold. I have raised the cap on your workspace and queued a fresh export of the full quarter — around 34,200 rows.\n\nIt should land in your exports list within about ten minutes and you will get an email when it is ready. Given the Friday deadline, reply here if it has not appeared within the hour and I will chase it personally.",
            default => "Yes, on Growth and above. Upload your logo under Workspace settings and it replaces ours on every scheduled PDF from the next send onwards.\n\nOne thing worth knowing: the logo appears in the header only, not on every page. If you need it on each page for a board pack, tell me and I will pass it on as a request.",
        };
    }

    protected function demoRequests(array $staff): void
    {
        $sales = $staff['sales'][0] ?? null;

        $demos = [
            ['Gordon Achterberg', 'g.achterberg@brandstoftrans.nl', 'Brandstof Transport', '201-1000', 'Operations Director', 'NL', 'scheduled', 'Tuesday mornings CET'],
            ['Erica Lindgren', 'erica.lindgren@nordvinter.se', 'Nordvinter', '51-200', 'Commercial Director', 'SE', 'scheduled', 'Any afternoon'],
            ['Fatima Al-Rashid', 'f.alrashid@khaleejretail.ae', 'Khaleej Retail', '1000+', 'Head of Operations', 'AE', 'requested', 'Sunday to Thursday, mornings'],
            ['Miguel Santarém', 'm.santarem@lisboafresh.pt', 'Lisboa Fresh', '11-50', 'Founder', 'PT', 'completed', null],
            ['Anjali Krishnan', 'anjali.k@sarasvatitextiles.in', 'Sarasvati Textiles', '201-1000', 'CFO', 'IN', 'completed', null],
            ['Lars Bergström', 'lars@bergstrominstallation.se', 'Bergström Installation', '51-200', 'Managing Director', 'SE', 'no_show', null],
            ['Grace Wanjiru', 'grace@nairobigrocers.ke', 'Nairobi Grocers', '11-50', 'Operations Lead', 'KE', 'requested', 'Weekday afternoons EAT'],
            ['Tomás Iglesias', 't.iglesias@andesmineria.cl', 'Andes Minería', '1000+', 'Head of Planning', 'CL', 'cancelled', null],
        ];

        foreach ($demos as $i => [$name, $email, $company, $size, $role, $country, $status, $slot]) {
            DemoRequest::updateOrCreate(['work_email' => $email], [
                'name'           => $name,
                'company'        => $company,
                'company_size'   => $size,
                'role'           => $role,
                'country_code'   => $country,
                'preferred_slot' => $slot,
                'status'         => $status,
                'owner_id'       => $sales?->id,
                'scheduled_for'  => in_array($status, ['scheduled', 'completed', 'no_show'], true)
                    ? ($status === 'scheduled' ? now()->addDays(rand(1, 9)) : now()->subDays(rand(2, 30)))->setTime(rand(9, 16), [0, 30][rand(0, 1)])
                    : null,
                'created_at'     => now()->subDays(rand(1, 40)),
            ]);
        }
    }

    protected function subscribers(): void
    {
        $domains = ['gmail.com', 'outlook.com', 'proton.me', 'company.example', 'consulting.example'];
        $firsts = ['alex', 'maria', 'james', 'yuki', 'omar', 'sofia', 'liam', 'nadia', 'chen', 'ines',
                   'peter', 'aisha', 'lucas', 'hana', 'diego', 'freya', 'kwame', 'elena', 'raj', 'clara',
                   'noah', 'zara', 'felix', 'amara', 'oscar', 'mei', 'ivan', 'leila', 'hugo', 'nina'];
        $lasts = ['reyes', 'olsen', 'kaur', 'moreau', 'silva', 'novak', 'haddad', 'lindberg', 'ferreira', 'osei'];

        foreach ($firsts as $i => $first) {
            $last = $lasts[$i % count($lasts)];
            $email = "{$first}.{$last}@".$domains[$i % count($domains)];
            $created = now()->subDays(rand(2, 420));
            $gone = $i % 9 === 0;

            NewsletterSubscriber::updateOrCreate(['email' => $email], [
                'name'            => Str::title("$first $last"),
                'locale'          => ['en', 'en', 'en', 'fr', 'es', 'ar', 'ur'][$i % 7],
                'confirm_token'   => Str::random(48),
                'confirmed_at'    => $created,
                'unsubscribed_at' => $gone ? $created->copy()->addDays(rand(10, 200)) : null,
                'source'          => ['footer', 'blog', 'pricing', 'contact'][$i % 4],
                'created_at'      => $created,
            ]);
        }
    }

    /** Only set a media path if the file actually shipped with the project. */
    protected function assetIfPresent(string $path): ?string
    {
        return file_exists(public_path($path)) ? $path : null;
    }

    /** Article covers are generated in the same order the posts are defined. */
    protected function coverSlug(int $index): string
    {
        return [
            'forecast-bands', 'retention-definitions', 'monday-morning', 'seasonality',
            'permission-overrides', 'attribution-research', 'alert-fatigue',
            'currency-conversion', 'sign-in-methods',
        ][$index] ?? 'forecast-bands';
    }

    protected function defaultPreferences(): array
    {
        return [
            'weekly_digest'    => true,
            'metric_alerts'    => true,
            'billing_receipts' => true,
            'security_alerts'  => true,
            'product_updates'  => true,
            'marketing'        => false,
        ];
    }
}
