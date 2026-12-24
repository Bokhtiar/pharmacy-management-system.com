<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('user_login_logs', function (Blueprint $table) {
            $table->id();
            // Null when a login fails for an email that matches no user.
            $table->foreignId('user_id')->nullable()->index()->constrained();
            $table->string('attempted_email', 150)->nullable();
            $table->enum('event_type', ['LOGIN_SUCCESS', 'LOGIN_FAILED', 'LOGOUT']);
            $table->string('ip_address', 64)->nullable();
            $table->text('user_agent')->nullable();
            $table->timestamp('created_at')->useCurrent()->index();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('user_login_logs');
    }
};
