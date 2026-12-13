<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Internal team portals (sales, marketing, driver) + customer account settings.
 * Roles live on users.role: admin (owner), staff (operations), sales, marketing, driver, customer.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->string('department', 30)->nullable()->after('role');
            $t->string('designation')->nullable()->after('department');
            $t->string('employee_code', 12)->nullable()->unique()->after('designation');
            $t->string('region', 30)->nullable()->after('employee_code');
            $t->timestamp('name_changed_at')->nullable()->after('name'); // customers may rename once
        });

        Schema::create('login_otps', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('code_hash');
            $t->unsignedTinyInteger('attempts')->default(0);
            $t->timestamp('expires_at');
            $t->timestamp('used_at')->nullable();
            $t->string('ip', 45)->nullable();
            $t->timestamps();
        });

        Schema::table('leads', function (Blueprint $t) {
            $t->foreignId('owner_id')->nullable()->after('assigned_to')->constrained('users')->nullOnDelete();
            $t->timestamp('next_follow_up_at')->nullable()->after('owner_id');
            $t->unsignedBigInteger('deal_value')->nullable()->after('next_follow_up_at'); // expected monthly billing, rupees
        });

        Schema::create('lead_activities', function (Blueprint $t) {
            $t->id();
            $t->foreignId('lead_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->string('type', 20); // call, email, meeting, whatsapp, note, status
            $t->text('note');
            $t->timestamp('happened_at');
            $t->timestamps();
        });

        Schema::create('campaigns', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('channel', 30);              // google, linkedin, meta, email, whatsapp, events, print
            $t->string('utm_campaign', 60)->unique();
            $t->string('objective', 30)->default('leads');
            $t->unsignedBigInteger('budget')->default(0);
            $t->unsignedBigInteger('spend')->default(0);
            $t->unsignedBigInteger('impressions')->default(0);
            $t->unsignedBigInteger('clicks')->default(0);
            $t->date('starts_on');
            $t->date('ends_on')->nullable();
            $t->string('status', 20)->default('live'); // draft, live, paused, ended
            $t->foreignId('owner_id')->nullable()->constrained('users')->nullOnDelete();
            $t->text('notes')->nullable();
            $t->timestamps();
        });

        Schema::create('driver_profiles', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $t->string('licence_no', 20);
            $t->string('licence_class', 20)->default('HGMV');
            $t->date('licence_valid_until');
            $t->string('vehicle_number', 15)->nullable();
            $t->foreignId('vehicle_type_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('home_branch_id')->nullable()->constrained('branches')->nullOnDelete();
            $t->unsignedInteger('base_salary')->default(0);    // per month, rupees
            $t->unsignedSmallInteger('per_km_rate')->default(0); // paise per km
            $t->string('bank_account_last4', 4)->nullable();
            $t->string('emergency_contact')->nullable();
            $t->date('joined_on');
            $t->decimal('rating', 2, 1)->default(4.5);
            $t->date('medical_valid_until')->nullable();
            $t->timestamps();
        });

        Schema::create('driver_trips', function (Blueprint $t) {
            $t->id();
            $t->string('trip_code', 14)->unique();
            $t->foreignId('driver_id')->constrained('users')->cascadeOnDelete();
            $t->foreignId('shipment_id')->nullable()->constrained()->nullOnDelete();
            $t->string('from_city');
            $t->string('to_city');
            $t->unsignedInteger('distance_km');
            $t->string('vehicle_number', 15);
            $t->string('status', 20)->default('planned'); // planned, in_progress, completed, cancelled
            $t->timestamp('scheduled_at');
            $t->timestamp('started_at')->nullable();
            $t->timestamp('completed_at')->nullable();
            $t->unsignedInteger('trip_allowance')->default(0); // batta, rupees
            $t->unsignedInteger('toll_advance')->default(0);
            $t->string('pod_received_by')->nullable();
            $t->text('driver_note')->nullable();
            $t->timestamps();
            $t->index(['driver_id', 'scheduled_at']);
        });

        Schema::create('driver_payslips', function (Blueprint $t) {
            $t->id();
            $t->foreignId('driver_id')->constrained('users')->cascadeOnDelete();
            $t->date('month'); // first day of the month
            $t->unsignedSmallInteger('trips');
            $t->unsignedInteger('km');
            $t->unsignedInteger('base');
            $t->unsignedInteger('km_pay');
            $t->unsignedInteger('allowances');
            $t->unsignedInteger('incentives');
            $t->unsignedInteger('deductions'); // PF, ESI, advances
            $t->unsignedInteger('net');
            $t->string('status', 20)->default('paid'); // processing, paid
            $t->date('paid_on')->nullable();
            $t->timestamps();
            $t->unique(['driver_id', 'month']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('driver_payslips');
        Schema::dropIfExists('driver_trips');
        Schema::dropIfExists('driver_profiles');
        Schema::dropIfExists('campaigns');
        Schema::dropIfExists('lead_activities');
        Schema::table('leads', function (Blueprint $t) {
            $t->dropConstrainedForeignId('owner_id');
            $t->dropColumn(['next_follow_up_at', 'deal_value']);
        });
        Schema::dropIfExists('login_otps');
        Schema::table('users', function (Blueprint $t) {
            $t->dropColumn(['department', 'designation', 'employee_code', 'region', 'name_changed_at']);
        });
    }
};
