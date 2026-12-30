<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pilots', function (Blueprint $table) {
            $table->boolean('is_admin')->default(false)->after('is_active')->index();
        });

        if (! Schema::hasTable('users')) {
            return;
        }

        // These columns used to point at the separate administrator table.
        // Drop the constraints before the rows are remapped to pilot accounts.
        Schema::table('pireps', function (Blueprint $table) {
            $table->dropForeign(['reviewed_by']);
        });

        $hasFinance = Schema::hasTable('finance_entries');

        if ($hasFinance) {
            Schema::table('finance_entries', function (Blueprint $table) {
                $table->dropForeign(['created_by']);
            });
        }

        $now = now();
        $remap = [];

        foreach (DB::table('users')->orderBy('id')->get() as $user) {
            $email = mb_strtolower(trim((string) $user->email));
            $existing = DB::table('pilots')->where('email', $email)->first();

            if ($existing !== null) {
                DB::table('pilots')->where('id', $existing->id)->update([
                    'is_admin' => true,
                    'is_active' => true,
                    'password' => $user->password,
                    'remember_token' => $user->remember_token,
                    'updated_at' => $now,
                ]);

                $remap[(int) $user->id] = (int) $existing->id;

                continue;
            }

            $remap[(int) $user->id] = (int) DB::table('pilots')->insertGetId([
                'name' => $user->name,
                'email' => $email,
                'password' => $user->password,
                'api_key' => $this->newApiKey(),
                'is_active' => true,
                'is_admin' => true,
                'remember_token' => $user->remember_token,
                'created_at' => $user->created_at ?? $now,
                'updated_at' => $now,
            ]);
        }

        foreach ($remap as $oldId => $pilotId) {
            DB::table('pireps')->where('reviewed_by', $oldId)->update(['reviewed_by' => $pilotId]);

            if ($hasFinance) {
                DB::table('finance_entries')->where('created_by', $oldId)->update(['created_by' => $pilotId]);
            }
        }

        Schema::table('pireps', function (Blueprint $table) {
            $table->foreign('reviewed_by')->references('id')->on('pilots')->nullOnDelete();
        });

        if ($hasFinance) {
            Schema::table('finance_entries', function (Blueprint $table) {
                $table->foreign('created_by')->references('id')->on('pilots')->nullOnDelete();
            });
        }

        Schema::dropIfExists('users');
    }

    public function down(): void
    {
        if (! Schema::hasTable('users')) {
            Schema::create('users', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->string('email')->unique();
                $table->string('password');
                $table->rememberToken();
                $table->timestamps();
            });
        }

        Schema::table('pireps', function (Blueprint $table) {
            $table->dropForeign(['reviewed_by']);
        });

        $hasFinance = Schema::hasTable('finance_entries');

        if ($hasFinance) {
            Schema::table('finance_entries', function (Blueprint $table) {
                $table->dropForeign(['created_by']);
            });
        }

        $remap = [];

        foreach (DB::table('pilots')->where('is_admin', true)->orderBy('id')->get() as $admin) {
            $existing = DB::table('users')->where('email', $admin->email)->first();

            if ($existing !== null) {
                $remap[(int) $admin->id] = (int) $existing->id;

                continue;
            }

            $remap[(int) $admin->id] = (int) DB::table('users')->insertGetId([
                'name' => $admin->name,
                'email' => $admin->email,
                'password' => $admin->password,
                'remember_token' => $admin->remember_token,
                'created_at' => $admin->created_at,
                'updated_at' => $admin->updated_at,
            ]);
        }

        foreach ($remap as $pilotId => $userId) {
            DB::table('pireps')->where('reviewed_by', $pilotId)->update(['reviewed_by' => $userId]);

            if ($hasFinance) {
                DB::table('finance_entries')->where('created_by', $pilotId)->update(['created_by' => $userId]);
            }
        }

        Schema::table('pireps', function (Blueprint $table) {
            $table->foreign('reviewed_by')->references('id')->on('users')->nullOnDelete();
        });

        if ($hasFinance) {
            Schema::table('finance_entries', function (Blueprint $table) {
                $table->foreign('created_by')->references('id')->on('users')->nullOnDelete();
            });
        }

        Schema::table('pilots', function (Blueprint $table) {
            $table->dropIndex(['is_admin']);
            $table->dropColumn('is_admin');
        });
    }

    private function newApiKey(): string
    {
        do {
            $key = Str::random(64);
        } while (DB::table('pilots')->where('api_key', $key)->exists());

        return $key;
    }
};
