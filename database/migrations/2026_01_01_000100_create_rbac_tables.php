<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Hand-rolled role & permission layer. No third-party ACL package: roles own
 * permissions, users own roles, and users may also carry direct permission
 * grants or denials that override their roles.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('roles', function (Blueprint $table) {
            $table->id();
            $table->string('name');                       // "Workspace admin"
            $table->string('slug')->unique();             // "workspace-admin"
            $table->string('description')->nullable();
            $table->unsignedTinyInteger('level')->default(10); // higher = more authority
            $table->string('color', 9)->default('#17324F');
            $table->boolean('is_system')->default(false); // cannot be deleted from UI
            $table->boolean('is_default')->default(false); // assigned on registration
            $table->timestamps();
        });

        Schema::create('permissions', function (Blueprint $table) {
            $table->id();
            $table->string('name');                       // "Delete invoices"
            $table->string('slug')->unique();             // "invoices.delete"
            $table->string('group')->index();             // "Billing"
            $table->string('description')->nullable();
            $table->boolean('is_dangerous')->default(false);
            $table->timestamps();
        });

        Schema::create('permission_role', function (Blueprint $table) {
            $table->foreignId('permission_id')->constrained()->cascadeOnDelete();
            $table->foreignId('role_id')->constrained()->cascadeOnDelete();
            $table->primary(['permission_id', 'role_id']);
        });

        Schema::create('role_user', function (Blueprint $table) {
            $table->foreignId('role_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('assigned_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();
            $table->primary(['role_id', 'user_id']);
        });

        // Direct grants beat roles; direct denials beat everything.
        Schema::create('permission_user', function (Blueprint $table) {
            $table->foreignId('permission_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->boolean('granted')->default(true);
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();
            $table->primary(['permission_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('permission_user');
        Schema::dropIfExists('role_user');
        Schema::dropIfExists('permission_role');
        Schema::dropIfExists('permissions');
        Schema::dropIfExists('roles');
    }
};
