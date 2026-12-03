<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * - application_settings.theme_forced_at: set when an Admin saves the
 *   default theme with "also switch devices that picked their own". Each
 *   browser remembers the last value it obeyed, so the reset happens once.
 * - login_attempts.blocked: refused before the password was checked
 *   (locked account, throttled email or IP), so the Failed logins tab can
 *   tell "still being tried while locked" from ordinary wrong passwords.
 * - notifications.type gains security_alert, for threat alerts to Admins.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('application_settings', function (Blueprint $table) {
            $table->timestamp('theme_forced_at')->nullable()->after('default_theme');
        });

        Schema::table('login_attempts', function (Blueprint $table) {
            $table->boolean('blocked')->default(false)->after('successful');
            // For "one IP, many emails" (successful+created_at already exists).
            $table->index(['ip_address', 'created_at']);
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE notifications MODIFY type ENUM('member_created', 'membership_renewed', 'membership_expired', 'security_alert') NOT NULL");
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::table('notifications')->where('type', 'security_alert')->delete();
            DB::statement("ALTER TABLE notifications MODIFY type ENUM('member_created', 'membership_renewed', 'membership_expired') NOT NULL");
        }

        Schema::table('login_attempts', function (Blueprint $table) {
            $table->dropIndex(['ip_address', 'created_at']);
            $table->dropColumn('blocked');
        });

        Schema::table('application_settings', function (Blueprint $table) {
            $table->dropColumn('theme_forced_at');
        });
    }
};
