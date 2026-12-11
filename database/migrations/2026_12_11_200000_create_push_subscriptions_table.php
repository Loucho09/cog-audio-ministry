<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use NotificationChannels\WebPush\PushSubscription;

/** Phones that get messages (App\Services\PhonePush). Same columns as the webpush package, which brings the model. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('push_subscriptions', function (Blueprint $table) {
            $table->id();
            $table->morphs('subscribable', 'push_subscriptions_subscribable_morph_idx');
            $endpoint = $table->string('endpoint', PushSubscription::ENDPOINT_MAX_LENGTH)->unique();
            if (in_array(Schema::getConnection()->getDriverName(), ['mysql', 'mariadb'], true)) {
                // One byte per character, so the unique index (1024 bytes) fits MySQL's 3072-byte limit. Binary: addresses are case sensitive.
                $endpoint->charset('ascii')->collation('ascii_bin');
            }
            $table->string('public_key')->nullable();
            $table->string('auth_token')->nullable();
            $table->string('content_encoding')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('push_subscriptions');
    }
};
