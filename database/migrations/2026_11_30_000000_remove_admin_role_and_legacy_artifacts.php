<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    /**
     * Hapus seluruh artefak role Admin dan ganti nama status/kolom lama yang
     * masih memakai istilah Admin.
     */
    public function up(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $this->migrateAdminUsersToSuperAdmin();

        if (Schema::hasColumn('change_requests', 'admin_note')) {
            Schema::table('change_requests', function (Blueprint $table): void {
                $table->renameColumn('admin_note', 'verification_note');
            });
        }

        DB::table('change_requests')
            ->where('status', 'returned_to_admin')
            ->update(['status' => 'returned_to_verifier']);

        $this->migrateDecisionStatusEnum();

        $this->normalizeActivityLog();

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }

    public function down(): void
    {
        DB::table('change_requests')
            ->where('status', 'returned_to_verifier')
            ->update(['status' => 'returned_to_admin']);

        $this->migrateDecisionStatusEnumBackwards();

        if (Schema::hasColumn('change_requests', 'verification_note')) {
            Schema::table('change_requests', function (Blueprint $table): void {
                $table->renameColumn('verification_note', 'admin_note');
            });
        }

        Role::findOrCreate('Admin', 'web');
    }

    private function migrateAdminUsersToSuperAdmin(): void
    {
        $adminRole = Role::query()->where('name', 'Admin')->where('guard_name', 'web')->first();

        if ($adminRole === null) {
            return;
        }

        $superAdminRole = Role::findOrCreate('Super Admin', 'web');

        $adminUserIds = DB::table('model_has_roles')
            ->where('role_id', $adminRole->id)
            ->where('model_type', 'App\\Models\\User')
            ->pluck('model_id');

        foreach ($adminUserIds as $userId) {
            DB::table('model_has_roles')->updateOrInsert([
                'role_id' => $superAdminRole->id,
                'model_type' => 'App\\Models\\User',
                'model_id' => $userId,
            ]);
        }

        $adminRole->delete();
    }

    private function migrateDecisionStatusEnum(): void
    {
        $combined = ['approved', 'rejected', 'returned_to_admin', 'returned_to_verifier', 'revision_required'];
        $final = ['approved', 'rejected', 'returned_to_verifier', 'revision_required'];

        if (DB::getDriverName() !== 'mysql') {
            // SQLite menyimpan enum sebagai CHECK constraint. Longgarkan dulu agar
            // nilai lama dan nilai baru sempat hidup berdampingan, ubah datanya,
            // lalu kunci kembali ke daftar nilai final.
            $this->changeSqliteDecisionStatusEnum($combined);

            DB::table('decisions')
                ->where('decision_status', 'returned_to_admin')
                ->update(['decision_status' => 'returned_to_verifier']);

            $this->changeSqliteDecisionStatusEnum($final);

            return;
        }

        DB::statement("ALTER TABLE decisions MODIFY decision_status ENUM('approved','rejected','returned_to_admin','returned_to_verifier','revision_required') NOT NULL");

        DB::table('decisions')
            ->where('decision_status', 'returned_to_admin')
            ->update(['decision_status' => 'returned_to_verifier']);

        DB::statement("ALTER TABLE decisions MODIFY decision_status ENUM('approved','rejected','returned_to_verifier','revision_required') NOT NULL");
    }

    private function migrateDecisionStatusEnumBackwards(): void
    {
        $combined = ['approved', 'rejected', 'returned_to_admin', 'returned_to_verifier', 'revision_required'];
        $original = ['approved', 'rejected', 'returned_to_admin', 'revision_required'];

        if (DB::getDriverName() !== 'mysql') {
            $this->changeSqliteDecisionStatusEnum($combined);

            DB::table('decisions')
                ->where('decision_status', 'returned_to_verifier')
                ->update(['decision_status' => 'returned_to_admin']);

            $this->changeSqliteDecisionStatusEnum($original);

            return;
        }

        DB::statement("ALTER TABLE decisions MODIFY decision_status ENUM('approved','rejected','returned_to_admin','returned_to_verifier','revision_required') NOT NULL");

        DB::table('decisions')
            ->where('decision_status', 'returned_to_verifier')
            ->update(['decision_status' => 'returned_to_admin']);

        DB::statement("ALTER TABLE decisions MODIFY decision_status ENUM('approved','rejected','returned_to_admin','revision_required') NOT NULL");
    }

    /**
     * @param  array<int, string>  $values
     */
    private function changeSqliteDecisionStatusEnum(array $values): void
    {
        Schema::table('decisions', function (Blueprint $table) use ($values): void {
            $table->enum('decision_status', $values)->change();
        });
    }

    private function normalizeActivityLog(): void
    {
        DB::table('activity_log')
            ->orderBy('id')
            ->chunkById(100, function ($activities): void {
                foreach ($activities as $activity) {
                    $properties = $activity->properties ? json_decode($activity->properties, true) : null;

                    if (is_array($properties)) {
                        if (array_key_exists('admin_note', $properties)) {
                            $properties['verification_note'] = $properties['admin_note'];
                            unset($properties['admin_note']);
                        }

                        foreach (['old_status', 'new_status'] as $key) {
                            if (($properties[$key] ?? null) === 'returned_to_admin') {
                                $properties[$key] = 'returned_to_verifier';
                            }
                        }

                        if (($properties['actor_role'] ?? null) === 'Admin') {
                            $properties['actor_role'] = 'Verifikator';
                        }
                    }

                    $description = (string) $activity->description;

                    if (str_starts_with($description, 'Admin ')) {
                        $description = 'Super Admin '.substr($description, 6);
                    }

                    DB::table('activity_log')
                        ->where('id', $activity->id)
                        ->update([
                            'description' => $description,
                            'properties' => is_array($properties) ? json_encode($properties) : $activity->properties,
                        ]);
                }
            });
    }
};
