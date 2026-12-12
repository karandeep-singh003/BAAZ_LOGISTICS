<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Customers, shipments + tracking events, pickups, invoices and payments (customer portal + API). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customers', function (Blueprint $t) {
            $t->id();
            $t->string('code', 12)->unique();            // BZC00001
            $t->string('company_name');
            $t->string('gstin', 15)->nullable();
            $t->foreignId('industry_id')->nullable()->constrained()->nullOnDelete();
            $t->string('contact_name');
            $t->string('email');
            $t->string('phone', 20);
            $t->string('billing_address');
            $t->string('city');
            $t->string('state');
            $t->string('pincode', 6);
            $t->unsignedSmallInteger('credit_days')->default(30);
            $t->unsignedBigInteger('credit_limit')->default(0);
            $t->string('account_manager')->nullable();
            $t->string('status', 20)->default('active');
            $t->timestamps();
        });

        Schema::table('users', function (Blueprint $t) {
            $t->string('role', 20)->default('customer')->after('email'); // admin, staff, customer
            $t->foreignId('customer_id')->nullable()->after('role')->constrained()->nullOnDelete();
            $t->string('phone', 20)->nullable()->after('customer_id');
            $t->string('locale', 5)->default('en')->after('phone');
            $t->boolean('is_active')->default(true)->after('locale');
            $t->timestamp('last_login_at')->nullable();
        });

        Schema::create('shipments', function (Blueprint $t) {
            $t->id();
            $t->string('awb', 14)->unique();             // BZ + 10 digits
            $t->string('lr_number', 20)->nullable()->unique();
            $t->foreignId('customer_id')->nullable()->constrained()->nullOnDelete();
            $t->string('service_code', 20);
            $t->string('status', 30)->default('booked');
            $t->string('origin_pincode', 6);
            $t->string('origin_city');
            $t->string('destination_pincode', 6);
            $t->string('destination_city');
            $t->string('consignor_name');
            $t->string('consignee_name');
            $t->string('consignee_phone', 20)->nullable();
            $t->string('consignee_address')->nullable();
            $t->unsignedInteger('pieces')->default(1);
            $t->decimal('actual_weight', 10, 2);
            $t->decimal('chargeable_weight', 10, 2);
            $t->unsignedBigInteger('declared_value')->default(0);
            $t->string('invoice_number', 40)->nullable();
            $t->string('eway_bill_no', 12)->nullable();
            $t->timestamp('eway_bill_valid_until')->nullable();
            $t->string('vehicle_number', 15)->nullable();
            $t->foreignId('vehicle_type_id')->nullable()->constrained()->nullOnDelete();
            $t->boolean('is_temperature_controlled')->default(false);
            $t->string('temperature_range', 20)->nullable();
            $t->timestamp('booked_at');
            $t->timestamp('picked_up_at')->nullable();
            $t->timestamp('expected_delivery_at')->nullable();
            $t->timestamp('delivered_at')->nullable();
            $t->string('pod_received_by')->nullable();
            $t->unsignedBigInteger('freight_amount')->default(0); // paise-free rupees
            $t->string('booking_source', 20)->default('portal');  // portal, api, sales, web
            $t->text('remarks')->nullable();
            $t->timestamps();
            $t->index(['customer_id', 'status']);
            $t->index('booked_at');
        });

        Schema::create('shipment_events', function (Blueprint $t) {
            $t->id();
            $t->foreignId('shipment_id')->constrained()->cascadeOnDelete();
            $t->string('status', 30);
            $t->string('location');
            $t->string('description');
            $t->timestamp('occurred_at');
            $t->timestamps();
            $t->index(['shipment_id', 'occurred_at']);
        });

        Schema::create('pickup_requests', function (Blueprint $t) {
            $t->id();
            $t->string('reference', 14)->unique();       // PU + date + seq
            $t->foreignId('customer_id')->nullable()->constrained()->nullOnDelete();
            $t->string('name');
            $t->string('company')->nullable();
            $t->string('phone', 20);
            $t->string('email')->nullable();
            $t->string('pickup_address');
            $t->string('pickup_pincode', 6);
            $t->string('destination_pincode', 6)->nullable();
            $t->date('pickup_date');
            $t->string('slot', 20);                      // 09-12, 12-15, 15-18
            $t->string('service_code', 20)->default('ptl');
            $t->unsignedInteger('pieces')->default(1);
            $t->decimal('weight', 10, 2)->nullable();
            $t->text('notes')->nullable();
            $t->string('status', 20)->default('requested');
            $t->boolean('whatsapp_opt_in')->default(false);
            $t->foreignId('consent_id')->nullable();
            $t->json('utm')->nullable();
            $t->timestamps();
        });

        Schema::create('invoices', function (Blueprint $t) {
            $t->id();
            $t->string('number', 20)->unique();           // BZ/24-25/000123
            $t->foreignId('customer_id')->constrained()->cascadeOnDelete();
            $t->date('period_from');
            $t->date('period_to');
            $t->date('issue_date');
            $t->date('due_date');
            $t->json('lines');                            // [{description, sac, qty, rate, amount}]
            $t->unsignedBigInteger('subtotal');
            $t->unsignedBigInteger('gst_amount');
            $t->unsignedBigInteger('total');
            $t->string('status', 20)->default('unpaid');  // unpaid, paid, overdue
            $t->timestamp('paid_at')->nullable();
            $t->timestamps();
        });

        Schema::create('payments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('invoice_id')->constrained()->cascadeOnDelete();
            $t->foreignId('customer_id')->constrained()->cascadeOnDelete();
            $t->string('gateway', 20);                    // demo, razorpay
            $t->string('order_id')->nullable();
            $t->string('payment_id')->nullable();
            $t->unsignedBigInteger('amount');
            $t->string('currency', 3)->default('INR');
            $t->string('method', 20)->nullable();         // upi, card, netbanking
            $t->string('status', 20)->default('created'); // created, paid, failed
            $t->json('meta')->nullable();
            $t->timestamp('paid_at')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
        Schema::dropIfExists('invoices');
        Schema::dropIfExists('pickup_requests');
        Schema::dropIfExists('shipment_events');
        Schema::dropIfExists('shipments');
        Schema::table('users', function (Blueprint $t) {
            $t->dropConstrainedForeignId('customer_id');
            $t->dropColumn(['role', 'phone', 'locale', 'is_active', 'last_login_at']);
        });
        Schema::dropIfExists('customers');
    }
};
