<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Connectors the customer has wired up (Stripe, Shopify, HubSpot...).
        Schema::create('integrations', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('category', 48)->index();
            $table->string('logo_path')->nullable();
            $table->text('description')->nullable();
            $table->string('docs_url')->nullable();
            $table->boolean('is_active')->default(true);
            $table->boolean('is_featured')->default(false);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('data_sources', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('integration_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('name');
            $table->string('type', 48);                       // stripe | shopify | csv | postgres ...
            $table->enum('status', ['connected', 'syncing', 'error', 'paused'])->default('connected');
            $table->string('sync_frequency', 24)->default('hourly');
            $table->timestamp('last_synced_at')->nullable();
            $table->unsignedBigInteger('rows_synced')->default(0);
            $table->string('last_error')->nullable();
            $table->json('credentials')->nullable();          // encrypted cast on the model
            $table->json('config')->nullable();
            $table->timestamps();
        });

        // Metric definitions — what the platform can measure.
        Schema::create('metrics', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();                  // revenue, customers, churn_rate
            $table->string('name');
            $table->string('category', 48)->index();          // revenue | customers | sales | marketing | ops
            $table->string('unit', 16)->default('number');    // number | currency | percent | duration
            $table->string('aggregation', 16)->default('sum');// sum | avg | last | max
            $table->unsignedTinyInteger('precision')->default(2);
            $table->string('format', 24)->nullable();
            $table->boolean('higher_is_better')->default(true);
            $table->text('description')->nullable();
            $table->timestamps();
        });

        // Daily fact table — one row per org, metric, day. Everything charts from here.
        Schema::create('metric_values', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('metric_id')->constrained()->cascadeOnDelete();
            $table->date('recorded_on');
            $table->decimal('value', 18, 4)->default(0);
            $table->decimal('previous_value', 18, 4)->nullable();
            $table->string('segment')->nullable();            // channel, region, product line
            $table->timestamps();
            $table->unique(['organization_id', 'metric_id', 'recorded_on', 'segment'], 'metric_value_unique');
            $table->index(['metric_id', 'recorded_on']);
        });

        Schema::create('dashboards', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('slug');
            $table->text('description')->nullable();
            $table->boolean('is_default')->default(false);
            $table->boolean('is_shared')->default(false);
            $table->json('layout')->nullable();
            $table->timestamps();
            $table->unique(['organization_id', 'slug']);
        });

        Schema::create('dashboard_widgets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('dashboard_id')->constrained()->cascadeOnDelete();
            $table->foreignId('metric_id')->nullable()->constrained()->nullOnDelete();
            $table->string('title');
            $table->string('type', 24)->default('line');      // kpi | line | bar | area | donut | table
            $table->string('range', 12)->default('30d');
            $table->json('options')->nullable();
            $table->unsignedTinyInteger('column_span')->default(4);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('reports', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('type', 32)->default('summary');   // summary | revenue | cohort | funnel | custom
            $table->enum('status', ['queued', 'generating', 'ready', 'failed'])->default('queued');
            $table->string('range', 12)->default('30d');
            $table->string('format', 8)->default('pdf');
            $table->json('filters')->nullable();
            $table->string('file_path')->nullable();
            $table->unsignedBigInteger('file_size')->nullable();
            $table->string('error_message')->nullable();
            $table->timestamp('generated_at')->nullable();
            $table->timestamps();
        });

        // Recurring report delivery (drives a cron job).
        Schema::create('report_schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('report_type', 32)->default('summary');
            $table->enum('frequency', ['daily', 'weekly', 'monthly', 'quarterly'])->default('weekly');
            $table->unsignedTinyInteger('day_of_week')->nullable();
            $table->unsignedTinyInteger('day_of_month')->nullable();
            $table->string('send_at', 5)->default('08:00');
            $table->string('timezone', 64)->default('UTC');
            $table->json('recipients');
            $table->string('format', 8)->default('pdf');
            $table->boolean('is_active')->default(true);
            $table->timestamp('last_sent_at')->nullable();
            $table->timestamp('next_run_at')->nullable()->index();
            $table->timestamps();
        });

        // Threshold rules users configure, plus the events they raise.
        Schema::create('alert_rules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('metric_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('operator', 12)->default('gt');    // gt | lt | change_pct
            $table->decimal('threshold', 18, 4);
            $table->string('window', 12)->default('1d');
            $table->json('channels');                          // ["email","in_app","sms"]
            $table->boolean('is_active')->default(true);
            $table->timestamp('last_triggered_at')->nullable();
            $table->timestamps();
        });

        Schema::create('alerts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('alert_rule_id')->nullable()->constrained()->nullOnDelete();
            $table->string('title');
            $table->text('body');
            $table->string('category', 24)->default('metric'); // metric | billing | security | system
            $table->enum('severity', ['info', 'warning', 'critical'])->default('info');
            $table->decimal('observed_value', 18, 4)->nullable();
            $table->timestamp('acknowledged_at')->nullable();
            $table->foreignId('acknowledged_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();
            $table->index(['organization_id', 'severity']);
        });

        // AI-written narrative insights attached to a metric movement.
        Schema::create('insights', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('metric_id')->nullable()->constrained()->nullOnDelete();
            $table->string('headline');
            $table->text('body');
            $table->string('impact', 16)->default('neutral'); // positive | negative | neutral
            $table->unsignedTinyInteger('confidence')->default(80);
            $table->json('evidence')->nullable();
            $table->date('period_start')->nullable();
            $table->date('period_end')->nullable();
            $table->boolean('is_pinned')->default(false);
            $table->timestamp('dismissed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('forecasts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('metric_id')->constrained()->cascadeOnDelete();
            $table->date('forecast_for');
            $table->decimal('predicted_value', 18, 4);
            $table->decimal('lower_bound', 18, 4)->nullable();
            $table->decimal('upper_bound', 18, 4)->nullable();
            $table->unsignedTinyInteger('confidence')->default(80);
            $table->string('model_version', 24)->default('nx-forecast-2.1');
            $table->timestamps();
            $table->unique(['organization_id', 'metric_id', 'forecast_for'], 'forecast_unique');
        });
    }

    public function down(): void
    {
        foreach (['forecasts', 'insights', 'alerts', 'alert_rules', 'report_schedules', 'reports',
                  'dashboard_widgets', 'dashboards', 'metric_values', 'metrics', 'data_sources', 'integrations'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
