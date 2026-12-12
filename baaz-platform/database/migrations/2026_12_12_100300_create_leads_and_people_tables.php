<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Leads (RFQ / instant quote / contact), vendor onboarding, careers, DPDP consent + rights requests, notification log. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('consents', function (Blueprint $t) {
            $t->id();
            $t->uuid('uuid')->unique();
            $t->string('purpose', 40);                   // lead_contact, whatsapp_updates, marketing, careers, vendor_onboarding, pickup
            $t->string('notice_version', 20);            // version of the privacy notice shown
            $t->string('subject_email')->nullable();
            $t->string('subject_phone', 20)->nullable();
            $t->boolean('granted')->default(true);
            $t->string('channel', 20)->default('web');
            $t->string('locale', 5)->default('en');
            $t->string('ip_hash', 64)->nullable();       // sha256(ip + app key); raw IP is never stored
            $t->string('user_agent', 255)->nullable();
            $t->timestamp('granted_at');
            $t->timestamp('withdrawn_at')->nullable();
            $t->timestamps();
            $t->index(['subject_email', 'purpose']);
        });

        Schema::create('leads', function (Blueprint $t) {
            $t->id();
            $t->string('reference', 14)->unique();        // RFQ/QTE/CON + seq
            $t->string('type', 20);                       // rfq, quote, contact, callback
            $t->string('name');
            $t->string('company')->nullable();
            $t->string('designation')->nullable();
            $t->string('email')->nullable();
            $t->string('phone', 20);
            $t->string('industry')->nullable();
            $t->string('service_code', 20)->nullable();
            $t->string('origin')->nullable();
            $t->string('destination')->nullable();
            $t->json('lanes')->nullable();
            $t->string('load_type', 20)->nullable();      // ftl, ptl, parcel
            $t->decimal('weight_per_shipment', 10, 2)->nullable();
            $t->string('monthly_volume', 30)->nullable();
            $t->string('frequency', 30)->nullable();
            $t->string('timeline', 30)->nullable();
            $t->boolean('needs_temperature_control')->default(false);
            $t->boolean('needs_insurance')->default(false);
            $t->json('details')->nullable();              // calculator breakdown etc.
            $t->text('message')->nullable();
            $t->unsignedTinyInteger('score')->default(0); // 0-100
            $t->string('grade', 10)->default('cold');     // hot, warm, cold
            $t->string('status', 20)->default('new');     // new, contacted, qualified, proposal, won, lost
            $t->string('assigned_to')->nullable();
            $t->string('source_page')->nullable();
            $t->string('utm_source')->nullable();
            $t->string('utm_medium')->nullable();
            $t->string('utm_campaign')->nullable();
            $t->string('utm_term')->nullable();
            $t->string('utm_content')->nullable();
            $t->string('landing_page')->nullable();
            $t->string('referrer')->nullable();
            $t->string('locale', 5)->default('en');
            $t->foreignId('consent_id')->nullable()->constrained()->nullOnDelete();
            $t->timestamp('crm_synced_at')->nullable();
            $t->timestamps();
            $t->index(['type', 'grade', 'status']);
            $t->index('utm_source');
        });

        Schema::create('vendor_applications', function (Blueprint $t) {
            $t->id();
            $t->string('reference', 14)->unique();
            $t->string('applicant_type', 30);            // fleet_owner, transporter, owner_driver, broker
            $t->string('name');
            $t->string('company')->nullable();
            $t->string('phone', 20);
            $t->string('email')->nullable();
            $t->string('city');
            $t->string('state');
            $t->string('pan', 10)->nullable();
            $t->string('gstin', 15)->nullable();
            $t->unsignedInteger('vehicle_count')->default(1);
            $t->json('vehicle_types')->nullable();
            $t->json('preferred_routes')->nullable();
            $t->boolean('has_gps')->default(false);
            $t->json('documents')->nullable();           // private storage paths
            $t->string('status', 20)->default('submitted'); // submitted, verifying, approved, rejected
            $t->text('admin_notes')->nullable();
            $t->string('locale', 5)->default('en');
            $t->foreignId('consent_id')->nullable()->constrained()->nullOnDelete();
            $t->timestamps();
        });

        Schema::create('job_openings', function (Blueprint $t) {
            $t->id();
            $t->string('slug')->unique();
            $t->json('title');
            $t->string('category', 20);                  // driver, warehouse, operations, corporate
            $t->string('department');
            $t->string('location');
            $t->string('employment_type', 20)->default('full_time');
            $t->string('salary_range')->nullable();
            $t->json('summary')->nullable();
            $t->json('responsibilities')->nullable();    // per-locale arrays
            $t->json('requirements')->nullable();
            $t->json('benefits')->nullable();
            $t->unsignedSmallInteger('openings')->default(1);
            $t->boolean('is_active')->default(true);
            $t->date('posted_on');
            $t->timestamps();
        });

        Schema::create('job_applications', function (Blueprint $t) {
            $t->id();
            $t->string('reference', 14)->unique();
            $t->foreignId('job_opening_id')->nullable()->constrained()->nullOnDelete();
            $t->string('name');
            $t->string('phone', 20);
            $t->string('email')->nullable();
            $t->string('city');
            $t->string('language', 5)->default('hi');
            $t->string('license_type', 20)->nullable();  // LMV, HMV, HGMV, HPMV, HTV
            $t->unsignedTinyInteger('experience_years')->default(0);
            $t->string('preferred_routes')->nullable();
            $t->string('resume')->nullable();            // private storage path
            $t->text('message')->nullable();
            $t->boolean('whatsapp_opt_in')->default(true);
            $t->string('status', 20)->default('new');    // new, screening, interview, offered, hired, rejected
            $t->foreignId('consent_id')->nullable()->constrained()->nullOnDelete();
            $t->timestamps();
        });

        Schema::create('data_requests', function (Blueprint $t) {
            $t->id();
            $t->string('reference', 14)->unique();
            $t->string('request_type', 20);              // access, correction, erasure, withdraw, grievance, nominate
            $t->string('name');
            $t->string('email');
            $t->string('phone', 20)->nullable();
            $t->text('details');
            $t->string('status', 20)->default('received'); // received, verifying, in_progress, resolved, rejected
            $t->timestamp('due_at');
            $t->timestamp('resolved_at')->nullable();
            $t->text('response')->nullable();
            $t->timestamps();
        });

        Schema::create('notification_logs', function (Blueprint $t) {
            $t->id();
            $t->string('channel', 20);                   // whatsapp, sms, email
            $t->string('recipient');
            $t->string('template', 60);
            $t->json('payload')->nullable();
            $t->string('driver', 20);                    // log, live
            $t->string('status', 20)->default('logged'); // logged, sent, failed
            $t->nullableMorphs('notifiable');
            $t->text('error')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['notification_logs', 'data_requests', 'job_applications', 'job_openings', 'vendor_applications', 'leads', 'consents'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
