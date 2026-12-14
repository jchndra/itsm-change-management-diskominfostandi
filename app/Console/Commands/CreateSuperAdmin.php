<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Spatie\Permission\Models\Role;

class CreateSuperAdmin extends Command
{
    /**
     * Panjang minimal kata sandi Super Admin.
     */
    private const MIN_PASSWORD_LENGTH = 12;

    protected $signature = 'paraf:create-superadmin {--name=} {--email=}';

    protected $description = 'Buat akun Super Admin baru beserta role Super Admin.';

    public function handle(): int
    {
        if (! $this->superAdminRoleExists()) {
            $this->error(
                'Role "Super Admin" belum tersedia. Jalankan PermissionSeeder terlebih dahulu: '
                .'php artisan db:seed --class=PermissionSeeder --force'
            );

            return self::FAILURE;
        }

        $name = trim((string) ($this->option('name') ?: $this->ask('Nama lengkap Super Admin')));
        $email = Str::lower(trim((string) ($this->option('email') ?: $this->ask('Alamat email Super Admin'))));

        $validator = Validator::make(
            ['name' => $name, 'email' => $email],
            [
                'name' => ['required', 'string', 'max:255'],
                'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')],
            ],
            [
                'name.required' => 'Nama Super Admin wajib diisi.',
                'name.max' => 'Nama Super Admin maksimal 255 karakter.',
                'email.required' => 'Email Super Admin wajib diisi.',
                'email.email' => 'Format email Super Admin tidak valid.',
                'email.max' => 'Email Super Admin maksimal 255 karakter.',
                'email.unique' => 'Email tersebut sudah dipakai akun lain. Gunakan email berbeda atau pulihkan akun yang sudah ada.',
            ],
        );

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $message) {
                $this->error($message);
            }

            return self::FAILURE;
        }

        $maximum = (int) config('account.max_super_admins');

        if ($this->superAdminCount() >= $maximum) {
            $this->error(
                "Jumlah Super Admin sudah mencapai batas maksimal ({$maximum}). "
                .'Hapus salah satu Super Admin terlebih dahulu.'
            );

            return self::FAILURE;
        }

        $password = (string) $this->secret(
            'Kata sandi Super Admin (minimal '.self::MIN_PASSWORD_LENGTH.' karakter)'
        );

        if (mb_strlen($password) < self::MIN_PASSWORD_LENGTH) {
            $this->error('Kata sandi minimal '.self::MIN_PASSWORD_LENGTH.' karakter.');

            return self::FAILURE;
        }

        $confirmation = (string) $this->secret('Ulangi kata sandi Super Admin');

        if ($password !== $confirmation) {
            $this->error('Konfirmasi kata sandi tidak cocok.');

            return self::FAILURE;
        }

        $user = DB::transaction(function () use ($name, $email, $password): User {
            $user = User::query()->create([
                'name' => $name,
                'email' => $email,
                'password' => $password,
                'is_active' => true,
                'must_change_password' => true,
            ]);

            $user->assignRole('Super Admin');

            return $user;
        });

        activity('account')
            ->performedOn($user)
            ->withProperties([
                'event' => 'superadmin_created_via_cli',
                'ip' => request()->ip(),
            ])
            ->log("Super Admin {$user->name} dibuat melalui perintah artisan.");

        $this->info("Akun Super Admin {$user->name} ({$user->email}) berhasil dibuat.");
        $this->line('Pengguna wajib mengganti kata sandi saat login pertama kali.');

        return self::SUCCESS;
    }

    private function superAdminRoleExists(): bool
    {
        return Role::query()
            ->where('name', 'Super Admin')
            ->where('guard_name', 'web')
            ->exists();
    }

    private function superAdminCount(): int
    {
        return User::query()->role('Super Admin')->count();
    }
}
