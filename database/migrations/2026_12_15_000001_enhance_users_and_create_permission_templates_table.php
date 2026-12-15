<?php

use App\Support\PermissionRegistry;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('permission_templates', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('slug', 100)->unique();
            $table->string('description', 255)->nullable();
            $table->json('permissions');
            $table->json('access_scopes')->nullable();
            $table->boolean('is_system')->default(false);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('permission_template_id')
                ->nullable()
                ->after('role')
                ->constrained('permission_templates')
                ->nullOnDelete();
            $table->json('access_scopes')->nullable()->after('permissions');
            $table->json('allowed_ips')->nullable()->after('access_scopes');
            $table->timestamp('expires_at')->nullable()->after('is_active');
            $table->boolean('must_change_password')->default(false)->after('expires_at');
        });

        // Upgrade any existing user permissions from legacy coarse keys to granular keys.
        $users = DB::table('users')->where('role', 'user')->get(['id', 'permissions']);
        foreach ($users as $user) {
            $raw = json_decode((string) $user->permissions, true);
            if (is_array($raw)) {
                $normalized = PermissionRegistry::normalize($raw);
                DB::table('users')
                    ->where('id', $user->id)
                    ->update(['permissions' => json_encode($normalized)]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('permission_template_id');
            $table->dropColumn(['access_scopes', 'allowed_ips', 'expires_at', 'must_change_password']);
        });

        Schema::dropIfExists('permission_templates');
    }
};
