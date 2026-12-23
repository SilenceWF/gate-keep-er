<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Everyone who holds access, with or without a sign-in of their own.
        Schema::create('people', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->unique()->constrained()->nullOnDelete();
            $table->foreignId('department_id')->nullable()->constrained()->nullOnDelete();
            $table->string('kind', 12)->default('employee')->index();
            $table->string('name');
            $table->string('email')->nullable()->index();
            $table->string('username')->nullable()->index();
            $table->string('job_title')->nullable();
            $table->string('card_number', 40)->nullable()->index();
            $table->date('started_on')->nullable();
            $table->date('left_on')->nullable();
            $table->text('notes')->nullable();
            $table->timestamp('anonymised_at')->nullable();
            $table->timestamps();
        });

        // The entries of the editable lists (domain groups, licences, folders, applications…).
        Schema::create('catalog_items', function (Blueprint $table) {
            $table->id();
            $table->string('category', 40)->index();
            $table->string('name');
            $table->string('description', 500)->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->unique(['category', 'name']);
        });

        Schema::create('sites', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('doors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('site_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['site_id', 'name']);
        });

        Schema::create('door_groups', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('door_door_group', function (Blueprint $table) {
            $table->foreignId('door_group_id')->constrained()->cascadeOnDelete();
            $table->foreignId('door_id')->constrained()->cascadeOnDelete();
            $table->primary(['door_group_id', 'door_id']);
        });

        Schema::create('access_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('person_id')->constrained()->cascadeOnDelete();
            $table->foreignId('requester_id')->nullable()->constrained('users')->nullOnDelete();
            // access, leaver, review, record (a correction written straight into the register)
            $table->string('kind', 10)->default('access');
            $table->string('status', 10)->default('pending')->index();
            $table->text('reason')->nullable();
            $table->timestamp('it_asked_at')->nullable();
            $table->text('it_opinion')->nullable();
            $table->foreignId('decided_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('decided_at')->nullable();
            $table->text('decision_note')->nullable();
            $table->foreignId('done_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('done_at')->nullable();
            $table->text('done_note')->nullable();
            $table->timestamps();
        });

        Schema::create('request_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('access_request_id')->constrained()->cascadeOnDelete();
            $table->string('action', 6);              // grant, revoke
            $table->string('type', 5);                // item, door, group, site, card
            $table->unsignedBigInteger('target_id')->nullable();
            $table->string('value', 40)->nullable();  // card number
            $table->string('category', 40)->nullable();
            $table->string('label');                  // as it was called when asked
        });

        // What a person holds, and held. Rows are closed, never removed.
        Schema::create('grants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('person_id')->constrained()->cascadeOnDelete();
            $table->string('type', 5);                // item, door, group, site
            $table->unsignedBigInteger('target_id');
            $table->date('granted_on');
            $table->date('revoked_on')->nullable()->index();
            $table->foreignId('granted_request_id')->nullable()->constrained('access_requests')->nullOnDelete();
            $table->foreignId('revoked_request_id')->nullable()->constrained('access_requests')->nullOnDelete();
            $table->timestamps();
            $table->index(['person_id', 'type', 'target_id']);
        });

        Schema::create('reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('started_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->date('due_on');
            $table->timestamp('closed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('review_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('review_id')->constrained()->cascadeOnDelete();
            $table->foreignId('person_id')->constrained()->cascadeOnDelete();
            $table->foreignId('grant_id')->constrained()->cascadeOnDelete();
            $table->string('decision', 6)->nullable(); // keep, revoke, gone
            $table->foreignId('decided_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('decided_at')->nullable();
        });
    }

    public function down(): void
    {
        foreach (['review_items', 'reviews', 'grants', 'request_lines', 'access_requests', 'door_door_group', 'door_groups', 'doors', 'sites', 'catalog_items', 'people'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
