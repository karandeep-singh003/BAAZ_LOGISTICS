<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Branch network and pincode serviceability (drives the map, branch pages and the rate calculator). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('branches', function (Blueprint $t) {
            $t->id();
            $t->string('slug')->unique();
            $t->string('city');
            $t->string('state');
            $t->string('region', 20);                   // north, west, south, east, central, northeast
            $t->string('type', 20)->default('branch');  // hq, hub, branch
            $t->string('name');
            $t->string('address');
            $t->string('pincode', 6);
            $t->string('phone', 30);
            $t->string('email')->nullable();
            $t->string('whatsapp', 30)->nullable();
            $t->decimal('lat', 9, 6);
            $t->decimal('lng', 9, 6);
            $t->string('hours')->default('Mon–Sat, 9:00 AM – 7:00 PM');
            $t->string('manager_name')->nullable();
            $t->json('services')->nullable();           // service codes available here
            $t->unsignedInteger('area_sqft')->nullable();
            $t->unsignedInteger('pincodes_served')->default(0);
            $t->json('intro')->nullable();
            $t->boolean('is_active')->default(true);
            $t->timestamps();
            $t->index(['region', 'type']);
        });

        Schema::create('pincodes', function (Blueprint $t) {
            $t->id();
            $t->string('pincode', 6)->unique();
            $t->string('locality')->nullable();
            $t->string('city');
            $t->string('state');
            $t->string('region', 20);
            $t->string('tier', 10)->default('metro');   // metro, tier2, rest, special
            $t->decimal('lat', 9, 6)->nullable();
            $t->decimal('lng', 9, 6)->nullable();
            $t->boolean('serviceable')->default(true);
            $t->boolean('is_oda')->default(false);      // out-of-delivery-area surcharge
            $t->boolean('cod_available')->default(true);
            $t->foreignId('branch_id')->nullable()->constrained()->nullOnDelete();
            $t->timestamps();
            $t->index(['city', 'state']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pincodes');
        Schema::dropIfExists('branches');
    }
};
