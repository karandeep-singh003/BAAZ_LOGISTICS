<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Marketing content managed from the admin CMS.
 * JSON columns hold translations: {"en": "...", "hi": "...", "pa": "...", "mr": "...", "gu": "..."}.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('services', function (Blueprint $t) {
            $t->id();
            $t->string('slug')->unique();
            $t->string('code', 20)->unique();          // ftl, ptl, express, warehousing, cold-chain, forwarding, customs
            $t->json('title');
            $t->json('tagline')->nullable();
            $t->json('summary')->nullable();
            $t->json('body')->nullable();               // rich text
            $t->json('features')->nullable();           // [{title, text}]
            $t->json('stats')->nullable();              // [{value, label}]
            $t->json('faqs')->nullable();               // [{q, a}]
            $t->string('icon', 60)->nullable();         // bootstrap-icons name
            $t->string('image')->nullable();
            $t->json('meta_title')->nullable();
            $t->json('meta_description')->nullable();
            $t->unsignedSmallInteger('sort')->default(0);
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::create('industries', function (Blueprint $t) {
            $t->id();
            $t->string('slug')->unique();
            $t->json('title');
            $t->json('tagline')->nullable();
            $t->json('summary')->nullable();
            $t->json('body')->nullable();
            $t->json('challenges')->nullable();         // [{title, text}]
            $t->json('solutions')->nullable();          // [{title, text}]
            $t->json('stats')->nullable();
            $t->json('compliance')->nullable();         // ["GDP", "Schedule M", ...]
            $t->string('icon', 60)->nullable();
            $t->string('image')->nullable();
            $t->json('meta_title')->nullable();
            $t->json('meta_description')->nullable();
            $t->unsignedSmallInteger('sort')->default(0);
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::create('case_studies', function (Blueprint $t) {
            $t->id();
            $t->string('slug')->unique();
            $t->json('title');
            $t->string('client_alias');                  // e.g. "Top-10 Indian generics manufacturer"
            $t->foreignId('industry_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('service_id')->nullable()->constrained()->nullOnDelete();
            $t->json('summary')->nullable();
            $t->json('challenge')->nullable();
            $t->json('solution')->nullable();
            $t->json('results')->nullable();            // [{label, before, after, unit, better: "lower|higher"}]
            $t->json('quote')->nullable();
            $t->string('quote_by')->nullable();
            $t->string('image')->nullable();
            $t->date('published_on')->nullable();
            $t->boolean('is_featured')->default(false);
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::create('certifications', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('issuer')->nullable();
            $t->string('certificate_no')->nullable();
            $t->date('valid_until')->nullable();
            $t->json('description')->nullable();
            $t->string('icon', 60)->nullable();
            $t->string('category', 30)->default('quality'); // quality, security, compliance, insurance, technology
            $t->unsignedSmallInteger('sort')->default(0);
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::create('leaders', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->json('designation');
            $t->json('bio')->nullable();
            $t->string('photo')->nullable();
            $t->string('initials', 4)->nullable();
            $t->string('linkedin')->nullable();
            $t->boolean('is_board')->default(false);
            $t->unsignedSmallInteger('sort')->default(0);
            $t->timestamps();
        });

        Schema::create('milestones', function (Blueprint $t) {
            $t->id();
            $t->unsignedSmallInteger('year');
            $t->json('title');
            $t->json('text')->nullable();
            $t->unsignedSmallInteger('sort')->default(0);
            $t->timestamps();
        });

        Schema::create('esg_metrics', function (Blueprint $t) {
            $t->id();
            $t->string('key')->unique();
            $t->string('value');
            $t->string('unit', 30)->nullable();
            $t->json('label');
            $t->json('note')->nullable();
            $t->string('icon', 60)->nullable();
            $t->unsignedSmallInteger('sort')->default(0);
            $t->timestamps();
        });

        Schema::create('vehicle_types', function (Blueprint $t) {
            $t->id();
            $t->string('code', 30)->unique();
            $t->json('name');
            $t->string('category', 20);                 // lcv, mcv, hcv, trailer, reefer, ev
            $t->decimal('capacity_tonnes', 6, 2);
            $t->unsignedSmallInteger('body_length_ft')->nullable();
            $t->unsignedInteger('volume_cft')->nullable();
            $t->decimal('rate_per_km', 8, 2);            // FTL rate card
            $t->unsignedInteger('min_charge')->default(0);
            $t->unsignedInteger('fleet_count')->default(0); // own fleet
            $t->unsignedInteger('attached_count')->default(0);
            $t->boolean('is_reefer')->default(false);
            $t->boolean('is_ev')->default(false);
            $t->string('image')->nullable();
            $t->json('description')->nullable();
            $t->unsignedSmallInteger('sort')->default(0);
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::create('facilities', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('city');
            $t->string('state');
            $t->string('type', 30);                     // warehouse, cross-dock, cold-storage, bonded, hub
            $t->unsignedInteger('area_sqft');
            $t->unsignedSmallInteger('docks')->default(0);
            $t->json('features')->nullable();           // ["WMS", "CCTV 24x7", ...]
            $t->string('temperature_range')->nullable();
            $t->string('image')->nullable();
            $t->unsignedSmallInteger('sort')->default(0);
            $t->timestamps();
        });

        Schema::create('pages', function (Blueprint $t) {
            $t->id();
            $t->string('slug')->unique();
            $t->json('title');
            $t->json('body')->nullable();
            $t->json('meta_description')->nullable();
            $t->string('version', 20)->nullable();      // legal pages carry a version (DPDP notice)
            $t->date('effective_from')->nullable();
            $t->timestamps();
        });

        Schema::create('settings', function (Blueprint $t) {
            $t->id();
            $t->string('key')->unique();
            $t->json('value')->nullable();
            $t->string('group', 40)->default('general');
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['settings', 'pages', 'facilities', 'vehicle_types', 'esg_metrics', 'milestones', 'leaders',
            'certifications', 'case_studies', 'industries', 'services'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
