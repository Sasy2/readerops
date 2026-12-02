<?php

use App\Enums\ProfileRole;
use App\Enums\ProfileStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * X-02: one profile per Supabase user, holding the role the server checks (docs/auth.md).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('profiles', function (Blueprint $table): void {
            // The Supabase user id (`sub` in the access token), not generated here. No
            // foreign key to auth.users: Supabase owns that schema, and tests run on SQLite.
            $table->uuid('id')->primary();
            $table->enum('role', array_column(ProfileRole::cases(), 'value'));
            $table->string('full_name');
            $table->string('phone')->nullable();
            $table->enum('status', array_column(ProfileStatus::cases(), 'value'))
                ->default(ProfileStatus::Active->value);
            $table->timestamps();

            $table->index('role');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('profiles');
    }
};
