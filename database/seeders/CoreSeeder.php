<?php

namespace Database\Seeders;

use App\Models\Country;
use App\Models\Currency;
use App\Models\FeatureFlag;
use App\Models\Integration;
use App\Models\Language;
use App\Models\Metric;
use App\Models\Permission;
use App\Models\Plan;
use App\Models\Role;
use App\Models\Setting;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Cache;

/**
 * Everything the platform needs to boot: roles, permissions, metric
 * definitions, plans, settings and reference data. Safe to re-run.
 */
class CoreSeeder extends Seeder
{
    public function run(): void
    {
        $this->permissions();
        $this->roles();
        $this->settings();
        $this->plans();
        $this->metrics();
        $this->integrations();
        $this->referenceData();
        $this->featureFlags();

        Cache::forget('nexora.settings');
    }

    /* ---------------- Permissions ---------------- */

    protected function permissions(): void
    {
        $catalogue = [
            'Administration' => [
                ['admin.access', 'Open the admin console', false],
            ],
            'People' => [
                ['users.view', 'See accounts', false],
                ['users.create', 'Create accounts', false],
                ['users.update', 'Edit accounts', false],
                ['users.suspend', 'Suspend accounts', true],
                ['users.delete', 'Delete accounts', true],
                ['users.export', 'Export account data', false],
                ['users.impersonate', 'Sign in as another person', true],
                ['roles.manage', 'Manage roles and permissions', true],
            ],
            'Revenue' => [
                ['billing.view', 'See billing data', false],
                ['billing.manage', 'Change plans, coupons and subscriptions', false],
                ['billing.refund', 'Issue refunds', true],
                ['billing.export', 'Export billing data', false],
            ],
            'Content' => [
                ['content.view', 'See site content', false],
                ['content.manage', 'Edit site content', false],
                ['posts.create', 'Write articles', false],
                ['posts.update', 'Edit articles', false],
                ['posts.publish', 'Publish articles', false],
                ['posts.delete', 'Delete articles', true],
            ],
            'Support' => [
                ['support.view', 'See enquiries and tickets', false],
                ['support.reply', 'Reply to customers', false],
            ],
            'Workspace' => [
                ['workspaces.view', 'See every workspace', false],
                ['workspace.update', 'Change workspace settings', false],
                ['workspace.members', 'Manage workspace members', false],
            ],
            'System' => [
                ['settings.view', 'See platform settings', false],
                ['settings.update', 'Change platform settings', true],
                ['logs.view', 'Read activity and audit logs', false],
                ['exports.create', 'Create exports', false],
                ['exports.view_all', 'Download anyone\'s export', false],
                ['system.maintenance', 'Run maintenance tasks', true],
            ],
        ];

        foreach ($catalogue as $group => $items) {
            foreach ($items as [$slug, $name, $dangerous]) {
                Permission::updateOrCreate(['slug' => $slug], [
                    'name'         => $name,
                    'group'        => $group,
                    'is_dangerous' => $dangerous,
                ]);
            }
        }
    }

    /* ---------------- Roles ---------------- */

    protected function roles(): void
    {
        $roles = [
            [
                'slug' => 'super-admin', 'name' => 'Super admin', 'level' => 99, 'color' => '#17324F',
                'description' => 'Unrestricted. Bypasses every permission check.',
                'is_system' => true, 'permissions' => '*',
            ],
            [
                'slug' => 'admin', 'name' => 'Administrator', 'level' => 80, 'color' => '#234A73',
                'description' => 'Runs the platform day to day.',
                'is_system' => true,
                'permissions' => [
                    'admin.access', 'users.view', 'users.create', 'users.update', 'users.suspend', 'users.export',
                    'billing.view', 'billing.manage', 'billing.export',
                    'content.view', 'content.manage', 'posts.create', 'posts.update', 'posts.publish',
                    'support.view', 'support.reply', 'workspaces.view',
                    'settings.view', 'logs.view', 'exports.create',
                ],
            ],
            [
                'slug' => 'finance', 'name' => 'Finance', 'level' => 60, 'color' => '#14705B',
                'description' => 'Revenue, invoices and refunds.',
                'is_system' => false,
                'permissions' => ['admin.access', 'users.view', 'billing.view', 'billing.manage', 'billing.refund', 'billing.export', 'exports.create'],
            ],
            [
                'slug' => 'editor', 'name' => 'Editor', 'level' => 50, 'color' => '#9A6412',
                'description' => 'Writes and publishes everything on the marketing site.',
                'is_system' => false,
                'permissions' => ['admin.access', 'content.view', 'content.manage', 'posts.create', 'posts.update', 'posts.publish', 'posts.delete'],
            ],
            [
                'slug' => 'support', 'name' => 'Support', 'level' => 45, 'color' => '#3D7CA6',
                'description' => 'Answers enquiries and tickets.',
                'is_system' => false,
                'permissions' => ['admin.access', 'users.view', 'support.view', 'support.reply', 'logs.view'],
            ],
            [
                'slug' => 'sales', 'name' => 'Sales', 'level' => 40, 'color' => '#5B4B8A',
                'description' => 'Demo requests, trials and pipeline.',
                'is_system' => false,
                'permissions' => ['admin.access', 'users.view', 'billing.view', 'support.view', 'support.reply'],
            ],
            [
                'slug' => 'workspace-owner', 'name' => 'Workspace owner', 'level' => 30, 'color' => '#17324F',
                'description' => 'Full control of their own workspace and its billing.',
                'is_system' => true,
                'permissions' => ['workspace.update', 'workspace.members', 'exports.create'],
            ],
            [
                'slug' => 'analyst', 'name' => 'Analyst', 'level' => 20, 'color' => '#3D7CA6',
                'description' => 'Reads dashboards, builds reports, sets alerts.',
                'is_system' => false, 'is_default' => true,
                'permissions' => ['exports.create'],
            ],
            [
                'slug' => 'viewer', 'name' => 'Viewer', 'level' => 10, 'color' => '#55616F',
                'description' => 'Read-only access to dashboards and reports.',
                'is_system' => false,
                'permissions' => [],
            ],
        ];

        foreach ($roles as $data) {
            $permissions = $data['permissions'];
            unset($data['permissions']);

            $role = Role::updateOrCreate(['slug' => $data['slug']], $data + ['is_default' => $data['is_default'] ?? false]);

            $ids = $permissions === '*'
                ? Permission::pluck('id')
                : Permission::whereIn('slug', $permissions)->pluck('id');

            $role->permissions()->sync($ids);
        }
    }

    /* ---------------- Settings ---------------- */

    protected function settings(): void
    {
        $settings = [
            // General
            ['site_name', 'NEXORA', 'string', 'general', 'Site name', 'Shown in the header, emails and page titles.'],
            ['site_description', 'Nexora turns the data you already collect into a written brief: what moved, what caused it, and what it means.', 'text', 'general', 'Site description', 'Used as the default meta description.'],
            ['support_email', 'support@nexora.io', 'string', 'general', 'Support address', null],
            ['sales_email', 'sales@nexora.io', 'string', 'general', 'Sales address', null],
            ['company_address', "55 Harrison Street, Suite 400\nSan Francisco, CA 94105", 'text', 'general', 'Registered address', 'Printed on invoices.'],
            ['asset_version', '1', 'string', 'general', 'Asset version', 'Bump this to bust CSS and JS caches.'],

            // Billing
            ['tax_label', 'VAT', 'string', 'billing', 'Tax label', 'Appears on invoice line items.'],
            ['tax_rate', '0', 'number', 'billing', 'Tax rate (%)', 'Applied to every new invoice.'],
            ['invoice_prefix', 'NX', 'string', 'billing', 'Invoice prefix', null],
            ['invoice_due_days', '14', 'number', 'billing', 'Payment terms (days)', null],

            // Security
            ['max_login_attempts', '5', 'number', 'security', 'Failed sign-ins before lockout', null],
            ['lockout_minutes', '15', 'number', 'security', 'Lockout length (minutes)', null],
            ['require_two_factor_admins', '1', 'boolean', 'security', 'Require two-step for administrators', 'Strongly recommended.'],
            ['session_idle_minutes', '120', 'number', 'security', 'Sign out after inactivity (minutes)', null],

            // Features
            ['registration_open', '1', 'boolean', 'features', 'Allow public signups', 'Turn off to make the platform invite-only.'],
            ['assistant_enabled', '1', 'boolean', 'features', 'Enable the assistant', null],
            ['maintenance_message', '', 'text', 'features', 'Maintenance banner', 'Leave blank for none.'],
        ];

        foreach ($settings as [$key, $value, $type, $group, $label, $description]) {
            Setting::updateOrCreate(['key' => $key], compact('value', 'type', 'group', 'label', 'description'));
        }
    }

    /* ---------------- Plans ---------------- */

    protected function plans(): void
    {
        $plans = [
            [
                'slug' => 'starter', 'name' => 'Starter', 'sort_order' => 1,
                'headline' => 'For a founder or a small team getting their numbers straight.',
                'monthly_price' => 49, 'yearly_price' => 470, 'trial_days' => 14,
                'seat_limit' => 3, 'data_source_limit' => 3, 'row_limit' => 250000,
                'report_limit' => 10, 'api_calls_limit' => 10000, 'is_popular' => false,
                'features' => [
                    ['Team members', '3', true], ['Data sources', '3', true],
                    ['Daily briefs', null, true], ['The assistant', null, true],
                    ['Scheduled reports', '10/mo', true], ['Custom alert rules', '5', true],
                    ['API access', null, true], ['Single sign-on', null, false],
                    ['Dedicated support', null, false],
                ],
            ],
            [
                'slug' => 'growth', 'name' => 'Growth', 'sort_order' => 2,
                'headline' => 'For teams where more than one person needs the same answer.',
                'monthly_price' => 149, 'yearly_price' => 1430, 'trial_days' => 14,
                'seat_limit' => 15, 'data_source_limit' => 12, 'row_limit' => 2000000,
                'report_limit' => 100, 'api_calls_limit' => 100000, 'is_popular' => true,
                'features' => [
                    ['Team members', '15', true], ['Data sources', '12', true],
                    ['Daily briefs', null, true], ['The assistant', null, true],
                    ['Scheduled reports', '100/mo', true], ['Custom alert rules', 'Unlimited', true],
                    ['Forecasting', null, true], ['API access', null, true],
                    ['Single sign-on', null, false], ['Dedicated support', null, false],
                ],
            ],
            [
                'slug' => 'scale', 'name' => 'Scale', 'sort_order' => 3,
                'headline' => 'For finance and ops teams running the whole business on this.',
                'monthly_price' => 449, 'yearly_price' => 4310, 'trial_days' => 21,
                'seat_limit' => null, 'data_source_limit' => null, 'row_limit' => null,
                'report_limit' => null, 'api_calls_limit' => 1000000, 'is_popular' => false,
                'features' => [
                    ['Team members', 'Unlimited', true], ['Data sources', 'Unlimited', true],
                    ['Daily briefs', null, true], ['The assistant', null, true],
                    ['Scheduled reports', 'Unlimited', true], ['Custom alert rules', 'Unlimited', true],
                    ['Forecasting', null, true], ['API access', null, true],
                    ['Single sign-on', null, true], ['Dedicated support', null, true],
                    ['Audit log export', null, true],
                ],
            ],
        ];

        foreach ($plans as $data) {
            $features = $data['features'];
            unset($data['features']);

            $plan = Plan::updateOrCreate(['slug' => $data['slug']], $data + [
                'currency' => 'USD', 'is_public' => true, 'is_active' => true,
            ]);

            $plan->features()->delete();

            foreach ($features as $i => [$label, $value, $included]) {
                $plan->features()->create([
                    'label' => $label, 'value' => $value, 'included' => $included, 'sort_order' => $i,
                ]);
            }
        }
    }

    /* ---------------- Metrics ---------------- */

    protected function metrics(): void
    {
        $metrics = [
            ['revenue', 'Revenue', 'finance', 'currency', 'sum', true, 2],
            ['mrr', 'Monthly recurring revenue', 'finance', 'currency', 'last', true, 2],
            ['average_order_value', 'Average order value', 'finance', 'currency', 'avg', true, 2],
            ['gross_margin', 'Gross margin', 'finance', 'percent', 'avg', true, 1],
            ['refund_rate', 'Refund rate', 'finance', 'percent', 'avg', false, 2],
            ['customers', 'Customers', 'growth', 'count', 'last', true, 0],
            ['new_customers', 'New customers', 'growth', 'count', 'sum', true, 0],
            ['churn_rate', 'Churn rate', 'growth', 'percent', 'avg', false, 2],
            ['retention_rate', 'Retention rate', 'growth', 'percent', 'avg', true, 1],
            ['lifetime_value', 'Lifetime value', 'growth', 'currency', 'avg', true, 2],
            ['orders', 'Orders', 'sales', 'count', 'sum', true, 0],
            ['conversion_rate', 'Conversion rate', 'sales', 'percent', 'avg', true, 2],
            ['pipeline_value', 'Pipeline value', 'sales', 'currency', 'last', true, 2],
            ['sessions', 'Sessions', 'marketing', 'count', 'sum', true, 0],
            ['signups', 'Signups', 'marketing', 'count', 'sum', true, 0],
            ['cost_per_acquisition', 'Cost per acquisition', 'marketing', 'currency', 'avg', false, 2],
            ['support_tickets', 'Support tickets', 'operations', 'count', 'sum', false, 0],
        ];

        foreach ($metrics as [$key, $name, $category, $unit, $aggregation, $higherIsBetter, $precision]) {
            Metric::updateOrCreate(['key' => $key], compact('name', 'category', 'unit', 'aggregation', 'precision') + [
                'higher_is_better' => $higherIsBetter,
            ]);
        }
    }

    /* ---------------- Integrations ---------------- */

    protected function integrations(): void
    {
        $integrations = [
            ['stripe', 'Stripe', 'Payments', 'Charges, refunds, subscriptions and payouts.', true],
            ['paypal', 'PayPal', 'Payments', 'Transactions and settlement reports.', false],
            ['adyen', 'Adyen', 'Payments', 'Payments and dispute data.', false],
            ['shopify', 'Shopify', 'Commerce', 'Orders, products, customers and inventory.', true],
            ['woocommerce', 'WooCommerce', 'Commerce', 'Orders and product performance from WordPress.', true],
            ['magento', 'Magento', 'Commerce', 'Orders and catalogue data.', false],
            ['bigcommerce', 'BigCommerce', 'Commerce', 'Storefront and order data.', false],
            ['hubspot', 'HubSpot', 'CRM', 'Deals, contacts and pipeline stages.', true],
            ['salesforce', 'Salesforce', 'CRM', 'Opportunities, accounts and forecasts.', true],
            ['pipedrive', 'Pipedrive', 'CRM', 'Deals and activity.', false],
            ['google-analytics', 'Google Analytics', 'Marketing', 'Sessions, sources and conversions.', true],
            ['google-ads', 'Google Ads', 'Marketing', 'Spend, clicks and conversions.', true],
            ['meta-ads', 'Meta Ads', 'Marketing', 'Campaign spend and results.', true],
            ['linkedin-ads', 'LinkedIn Ads', 'Marketing', 'B2B campaign performance.', false],
            ['mailchimp', 'Mailchimp', 'Marketing', 'Campaign opens, clicks and list growth.', false],
            ['klaviyo', 'Klaviyo', 'Marketing', 'Flows, campaigns and attributed revenue.', false],
            ['quickbooks', 'QuickBooks', 'Finance', 'Ledger, invoices and expenses.', true],
            ['xero', 'Xero', 'Finance', 'Accounts, invoices and bank feeds.', true],
            ['netsuite', 'NetSuite', 'Finance', 'ERP financials.', false],
            ['zendesk', 'Zendesk', 'Support', 'Tickets, satisfaction and response times.', true],
            ['intercom', 'Intercom', 'Support', 'Conversations and resolution times.', false],
            ['postgresql', 'PostgreSQL', 'Databases', 'Query any table directly, read-only.', true],
            ['mysql', 'MySQL', 'Databases', 'Query any table directly, read-only.', true],
            ['bigquery', 'BigQuery', 'Databases', 'Warehouse tables and views.', false],
            ['snowflake', 'Snowflake', 'Databases', 'Warehouse tables and views.', false],
            ['google-sheets', 'Google Sheets', 'Files', 'Anything you already track in a sheet.', true],
            ['csv-upload', 'CSV upload', 'Files', 'One-off or recurring file drops.', false],
        ];

        foreach ($integrations as $i => [$slug, $name, $category, $description, $featured]) {
            Integration::updateOrCreate(['slug' => $slug], [
                'name' => $name, 'category' => $category, 'description' => $description,
                'is_featured' => $featured, 'is_active' => true, 'sort_order' => $i,
            ]);
        }
    }

    /* ---------------- Reference data ---------------- */

    protected function referenceData(): void
    {
        $countries = [
            ['US', 'United States', 'USD', '+1'], ['GB', 'United Kingdom', 'GBP', '+44'],
            ['CA', 'Canada', 'CAD', '+1'], ['AU', 'Australia', 'AUD', '+61'],
            ['DE', 'Germany', 'EUR', '+49'], ['FR', 'France', 'EUR', '+33'],
            ['ES', 'Spain', 'EUR', '+34'], ['IT', 'Italy', 'EUR', '+39'],
            ['NL', 'Netherlands', 'EUR', '+31'], ['SE', 'Sweden', 'EUR', '+46'],
            ['IE', 'Ireland', 'EUR', '+353'], ['CH', 'Switzerland', 'EUR', '+41'],
            ['AE', 'United Arab Emirates', 'AED', '+971'], ['SA', 'Saudi Arabia', 'SAR', '+966'],
            ['EG', 'Egypt', 'USD', '+20'], ['ZA', 'South Africa', 'USD', '+27'],
            ['NG', 'Nigeria', 'USD', '+234'], ['KE', 'Kenya', 'USD', '+254'],
            ['IN', 'India', 'INR', '+91'], ['PK', 'Pakistan', 'PKR', '+92'],
            ['BD', 'Bangladesh', 'USD', '+880'], ['SG', 'Singapore', 'SGD', '+65'],
            ['MY', 'Malaysia', 'USD', '+60'], ['ID', 'Indonesia', 'USD', '+62'],
            ['PH', 'Philippines', 'USD', '+63'], ['JP', 'Japan', 'JPY', '+81'],
            ['KR', 'South Korea', 'USD', '+82'], ['CN', 'China', 'USD', '+86'],
            ['BR', 'Brazil', 'USD', '+55'], ['MX', 'Mexico', 'USD', '+52'],
            ['AR', 'Argentina', 'USD', '+54'], ['CL', 'Chile', 'USD', '+56'],
            ['CO', 'Colombia', 'USD', '+57'], ['TR', 'Turkey', 'USD', '+90'],
            ['PL', 'Poland', 'EUR', '+48'], ['PT', 'Portugal', 'EUR', '+351'],
            ['NZ', 'New Zealand', 'AUD', '+64'], ['NO', 'Norway', 'EUR', '+47'],
            ['DK', 'Denmark', 'EUR', '+45'], ['FI', 'Finland', 'EUR', '+358'],
        ];

        foreach ($countries as $i => [$code, $name, $currency, $dial]) {
            Country::updateOrCreate(['code' => $code], [
                'name' => $name, 'currency_code' => $currency, 'dial_code' => $dial, 'is_active' => true,
            ]);
        }

        foreach (config('nexora.currencies') as $code => $meta) {
            Currency::updateOrCreate(['code' => $code], [
                'name'           => $meta['name'],
                'symbol'         => $meta['symbol'],
                'exchange_rate'  => $meta['rate'] ?? 1,
                'decimal_places' => $meta['decimals'] ?? 2,
                'is_active'      => true,
            ]);
        }

        foreach (config('nexora.locales') as $code => $meta) {
            Language::updateOrCreate(['code' => $code], [
                'name'        => $meta['name'],
                'native_name' => $meta['native'],
                'direction'   => $meta['dir'],
                'is_active'   => true,
                'sort_order'  => $meta['order'] ?? 0,
            ]);
        }
    }

    /* ---------------- Feature flags ---------------- */

    protected function featureFlags(): void
    {
        $flags = [
            ['assistant_v2', 'Assistant, second generation', 'Longer context and multi-metric answers.', false, 25],
            ['forecast_bands', 'Forecast confidence bands', 'Show upper and lower bounds on every projection.', true, 100],
            ['workspace_switching', 'Multiple workspaces', 'Let one person belong to several workspaces.', true, 100],
            ['sms_alerts', 'SMS alert delivery', 'Send critical alerts by text message.', true, 60],
            ['public_api_v1', 'Public API', 'Personal access tokens and the REST endpoints.', true, 100],
        ];

        foreach ($flags as [$key, $name, $description, $enabled, $rollout]) {
            FeatureFlag::updateOrCreate(['key' => $key], [
                'name' => $name, 'description' => $description,
                'is_enabled' => $enabled, 'rollout_percentage' => $rollout, 'environment' => 'all',
            ]);
        }
    }
}
