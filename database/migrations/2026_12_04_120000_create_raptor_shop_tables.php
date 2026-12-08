<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('raptor_shop_settings', function (Blueprint $t) {
            $t->string('key', 100)->primary();
            $t->longText('value')->nullable(); // Provider secrets encrypted via Laravel Crypt.
            $t->timestamps();
        });
        Schema::create('raptor_shop_categories', function (Blueprint $t) {
            $t->bigIncrements('id');
            $t->string('name', 120);
            $t->string('slug', 120)->unique();
            $t->text('description')->nullable();
            $t->string('image_path')->nullable();
            $t->boolean('visible')->default(false);
            $t->integer('sort_order')->default(0);
            $t->timestamps();
        });
        Schema::create('raptor_shop_products', function (Blueprint $t) {
            $t->bigIncrements('id');
            $t->unsignedBigInteger('category_id')->index();
            $t->foreign('category_id')->references('id')->on('raptor_shop_categories')->restrictOnDelete();
            $t->string('name', 120);
            $t->string('slug', 120)->unique();
            $t->text('description')->nullable();
            $t->string('image_path')->nullable();
            $t->boolean('visible')->default(false);
            $t->unsignedInteger('egg_id');
            $t->string('docker_image');
            $t->text('startup');
            $t->longText('environment'); // Encrypted: egg environment may contain credentials.
            $t->unsignedInteger('memory');
            $t->integer('swap')->default(0);
            $t->unsignedInteger('disk');
            $t->unsignedInteger('cpu')->default(100);
            $t->unsignedInteger('io')->default(500);
            $t->unsignedInteger('database_limit')->default(0);
            $t->unsignedInteger('backup_limit')->default(0);
            $t->unsignedInteger('allocation_limit')->default(1);
            $t->unsignedInteger('stock_limit')->nullable();
            $t->unsignedInteger('per_user_limit')->nullable();
            $t->timestamps();
        });
        Schema::create('raptor_shop_product_nodes', function (Blueprint $t) {
            $t->unsignedBigInteger('product_id');
            $t->unsignedInteger('node_id');
            $t->primary(['product_id', 'node_id']);
            $t->foreign('product_id')->references('id')->on('raptor_shop_products')->cascadeOnDelete();
        });
        Schema::create('raptor_shop_prices', function (Blueprint $t) {
            $t->bigIncrements('id');
            $t->unsignedBigInteger('product_id');
            $t->foreign('product_id')->references('id')->on('raptor_shop_products')->restrictOnDelete();
            $t->unsignedTinyInteger('months'); // Controller restricts to 1, 3 or 12.
            $t->char('currency', 3);
            $t->unsignedBigInteger('amount');
            $t->boolean('enabled')->default(true);
            $t->timestamps();
            $t->unique(['product_id', 'months', 'currency']);
        });
        Schema::create('raptor_shop_coupons', function (Blueprint $t) {
            $t->bigIncrements('id');
            $t->string('code', 64)->unique();
            $t->string('kind', 20);
            $t->unsignedBigInteger('value');
            $t->char('currency', 3)->nullable();
            $t->unsignedBigInteger('minimum_total')->default(0);
            $t->unsignedInteger('maximum_uses')->nullable();
            $t->unsignedInteger('per_user_limit')->default(1);
            $t->timestamp('starts_at')->nullable();
            $t->timestamp('ends_at')->nullable();
            $t->boolean('enabled')->default(false);
            $t->timestamps();
        });
        Schema::create('raptor_shop_wallets', function (Blueprint $t) {
            $t->bigIncrements('id');
            $t->unsignedInteger('user_id');
            $t->char('currency', 3);
            $t->bigInteger('balance')->default(0);
            $t->timestamps();
            $t->unique(['user_id', 'currency']);
        });
        Schema::create('raptor_shop_wallet_entries', function (Blueprint $t) {
            $t->bigIncrements('id');
            $t->unsignedBigInteger('wallet_id')->index();
            $t->foreign('wallet_id')->references('id')->on('raptor_shop_wallets')->restrictOnDelete();
            $t->bigInteger('amount');
            $t->bigInteger('balance_after');
            $t->string('idempotency_key', 190)->unique();
            $t->unsignedInteger('actor_id')->nullable();
            $t->string('reason', 500);
            $t->string('reference', 190)->nullable();
            $t->timestamp('created_at');
        });
        Schema::create('raptor_shop_orders', function (Blueprint $t) {
            $t->bigIncrements('id');
            $t->uuid('public_id')->unique();
            $t->unsignedInteger('user_id')->index();
            $t->string('status', 40)->index();
            $t->char('currency', 3);
            $t->unsignedBigInteger('subtotal');
            $t->unsignedBigInteger('discount')->default(0);
            $t->unsignedBigInteger('tax')->default(0);
            $t->unsignedBigInteger('total');
            $t->unsignedBigInteger('credit_reserved')->default(0);
            $t->unsignedBigInteger('coupon_id')->nullable()->index();
            $t->json('billing_snapshot');
            $t->string('terms_version', 64);
            $t->timestamp('terms_accepted_at');
            $t->timestamp('expires_at');
            $t->timestamp('paid_at')->nullable();
            $t->unsignedTinyInteger('months');
            $t->string('provider', 16);
            $t->string('mode', 8);
            $t->string('subscription_id', 190)->nullable();
            $t->text('approval_url')->nullable();
            $t->string('checkout_id',190)->nullable();
            $t->timestamp('paid_until')->nullable()->index();
            $t->timestamp('cancelled_at')->nullable();
            $t->timestamp('review_hold_at')->nullable();
            $t->timestamp('suspended_at')->nullable();
            $t->timestamp('deleted_at')->nullable();
            $t->unique(['provider', 'mode', 'subscription_id']);
            $t->timestamps();
        });
        Schema::create('raptor_shop_order_items', function (Blueprint $t) {
            $t->bigIncrements('id');
            $t->unsignedBigInteger('order_id')->index();
            $t->foreign('order_id')->references('id')->on('raptor_shop_orders')->restrictOnDelete();
            $t->unsignedBigInteger('product_id');
            $t->unsignedTinyInteger('months');
            $t->unsignedBigInteger('amount');
            $t->json('product_snapshot');
            $t->longText('environment_snapshot'); // Encrypted, never exposed to customers.
            $t->unsignedInteger('server_id')->nullable()->unique();
            $t->string('provision_key', 100)->unique();
            $t->string('status', 40)->index();
            $t->timestamp('paid_until')->nullable()->index();
            $t->timestamp('suspended_at')->nullable();
            $t->timestamp('cancelled_at')->nullable();
            $t->timestamps();
        });
        Schema::create('raptor_shop_payments', function (Blueprint $t) {
            $t->bigIncrements('id');
            $t->unsignedBigInteger('order_id')->index();
            $t->string('provider', 16);
            $t->string('mode', 8);
            $t->string('provider_id', 190)->nullable();
            $t->string('idempotency_key', 190)->unique();
            $t->char('currency', 3);
            $t->unsignedBigInteger('amount');
            $t->string('status', 40)->index();
            $t->timestamps();
            $t->unique(['provider', 'mode', 'provider_id']);
        });
        Schema::create('raptor_shop_webhooks', function (Blueprint $t) {
            $t->bigIncrements('id');
            $t->string('provider', 16);
            $t->string('mode', 8);
            $t->string('event_id', 190);
            $t->string('event_type', 100);
            $t->char('payload_hash', 64);
            $t->longText('payload'); // Encrypted, retained only as needed for reconciliation.
            $t->string('status', 30)->default('pending')->index();
            $t->timestamp('processed_at')->nullable();
            $t->timestamps();
            $t->unique(['provider', 'mode', 'event_id']);
        });
        Schema::create('raptor_shop_coupon_uses', function (Blueprint $t) {
            $t->bigIncrements('id');
            $t->unsignedBigInteger('coupon_id')->index();
            $t->unsignedInteger('user_id')->index();
            $t->unsignedBigInteger('order_id')->unique();
            $t->string('status', 20); // reserved/redeemed/released; updated under coupon lock.
            $t->timestamps();
        });
        Schema::create('raptor_shop_cycles', function (Blueprint $t) {
            $t->bigIncrements('id');
            $t->unsignedBigInteger('order_id')->index();
            $t->string('provider', 16);
            $t->string('mode', 8);
            $t->string('reference', 190);
            $t->char('currency', 3);
            $t->unsignedBigInteger('amount');
            $t->timestamp('period_end');
            $t->json('invoice_snapshot');
            $t->timestamp('created_at');
            $t->unique(['provider', 'mode', 'reference']);
        });
        Schema::create('raptor_shop_bans', function (Blueprint $t) {
            $t->bigIncrements('id');
            $t->unsignedInteger('user_id')->nullable()->index();
            $t->string('ip_address', 45)->nullable()->index();
            $t->string('scope', 20)->default('account');
            $t->string('reason', 500);
            $t->unsignedInteger('actor_id');
            $t->timestamp('expires_at')->nullable();
            $t->timestamp('revoked_at')->nullable();
            $t->timestamps();
        });
        Schema::create('raptor_shop_audit', function (Blueprint $t) {
            $t->bigIncrements('id');
            $t->unsignedInteger('actor_id')->nullable();
            $t->string('event', 100)->index();
            $t->string('subject', 190);
            $t->json('details'); // No secrets or card information.
            $t->timestamp('created_at');
        });
    }

    public function down(): void
    {
        throw new RuntimeException('Shop financial records must not be dropped by rollback. Restore the verified pre-install backup instead.');
    }
};
