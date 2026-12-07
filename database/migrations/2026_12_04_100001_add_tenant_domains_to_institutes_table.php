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
        Schema::table('institutes', function (Blueprint $table) {
            $table->string('subdomain', 63)->nullable()->unique()->after('code');
            $table->string('custom_domain', 253)->nullable()->unique()->after('subdomain');
            $table->timestamp('domain_verified_at')->nullable()->after('custom_domain');
        });

        // Backfill a stable workspace address for every existing tenant so no
        // institute is left without a subdomain after this migration.
        $reserved = [
            'www', 'app', 'api', 'admin', 'platform', 'mail', 'support', 'help',
            'portal', 'dashboard', 'staging', 'dev', 'test', 'billing', 'status',
            'docs', 'blog', 'cdn', 'assets', 'static',
        ];

        $used = [];

        foreach (DB::table('institutes')->orderBy('id')->get(['id', 'name', 'code']) as $institute) {
            $base = Str::slug((string) $institute->name);

            if ($base === '') {
                $base = Str::slug((string) $institute->code);
            }

            if ($base === '') {
                $base = 'tenant';
            }

            $base = substr($base, 0, 48);

            if (in_array($base, $reserved, true)) {
                $base .= '-'.$institute->id;
            }

            $slug = $base;
            $suffix = 2;

            while (in_array($slug, $used, true)
                || DB::table('institutes')->where('subdomain', $slug)->exists()) {
                $slug = substr($base, 0, 53).'-'.$suffix;
                $suffix++;
            }

            $used[] = $slug;

            DB::table('institutes')
                ->where('id', $institute->id)
                ->update(['subdomain' => $slug]);
        }
    }

    public function down(): void
    {
        Schema::table('institutes', function (Blueprint $table) {
            $table->dropUnique(['subdomain']);
            $table->dropUnique(['custom_domain']);
            $table->dropColumn(['subdomain', 'custom_domain', 'domain_verified_at']);
        });
    }
};
