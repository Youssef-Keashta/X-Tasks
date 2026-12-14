<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Add departments, skills, and profile fields from SRS and API > Roles and permissions and Database > Schema: people.
 */
return new class extends Migration
{
    /**
     * Create the P1 people tables and extend the existing users table.
     */
    public function up(): void
    {
        Schema::create('departments', /** Create departments with their optional leader from Database > Schema: people. */ function (Blueprint $table): void {
            $table->id();
            $table->string('name', 100)->unique();
            $table->foreignId('leader_id')->nullable()->constrained('users');
            $table->timestamps();
        });

        Schema::table('users', /** Add the people fields and documented indexes without rewriting the scaffold migration. */ function (Blueprint $table): void {
            $table->string('name', 150)->change();
            $table->string('email', 180)->change();
            $table->string('phone', 30)->nullable()->unique('users_phone_unique');
            $table->string('role', 20)->default('employee');
            $table->foreignId('department_id')->nullable()->constrained('departments');
            $table->foreignId('manager_id')->nullable()->constrained('users');
            $table->string('job_title', 100)->nullable();
            $table->string('job_description', 400)->nullable();
            $table->string('photo_path')->nullable();
            $table->time('work_from')->default('09:00:00');
            $table->time('work_to')->default('17:00:00');
            $table->boolean('out_of_office')->default(false);
            $table->date('joined_at')->nullable();
            $table->softDeletes();
            $table->index('department_id', 'idx_users_department');
            $table->index('manager_id', 'idx_users_manager');
        });

        Schema::create('skills', /** Store the reference skills from Database > Schema: people. */ function (Blueprint $table): void {
            $table->id();
            $table->string('name', 60)->unique();
        });

        Schema::create('skill_user', /** Link users to skills with cascading pivot cleanup from Database > Schema: people. */ function (Blueprint $table): void {
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('skill_id')->constrained()->cascadeOnDelete();
            $table->primary(['user_id', 'skill_id']);
        });
    }

    /**
     * Remove the P1 people schema while preserving the original Laravel users and auth columns.
     */
    public function down(): void
    {
        Schema::dropIfExists('skill_user');
        Schema::dropIfExists('skills');

        Schema::table('users', /** Remove only fields introduced by this migration and restore scaffold widths. */ function (Blueprint $table): void {
            $table->dropForeign(['department_id']);
            $table->dropForeign(['manager_id']);
            $table->dropUnique('users_phone_unique');
            $table->dropIndex('idx_users_department');
            $table->dropIndex('idx_users_manager');
            $table->dropColumn([
                'phone', 'role', 'department_id', 'manager_id', 'job_title', 'job_description',
                'photo_path', 'work_from', 'work_to', 'out_of_office', 'joined_at', 'deleted_at',
            ]);
            $table->string('name', 255)->change();
            $table->string('email', 255)->change();
        });

        Schema::dropIfExists('departments');
    }
};
