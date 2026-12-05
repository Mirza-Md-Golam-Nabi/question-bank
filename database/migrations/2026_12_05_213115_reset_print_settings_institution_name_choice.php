<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Until 2026-12-05 the print page wrote "Do not print" (0) into a user's
 * `print_settings.institution_name_id` on its own — when they had no name yet,
 * or their chosen one had run out — so a name (and its logo) added or renewed
 * later never came onto their papers. A saved 0 can no longer be told apart
 * from a real choice, so it goes back to "never chosen" (null): the first
 * usable name prints; whoever does not want it chooses "Do not print" again.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('users')->whereNotNull('print_settings')->orderBy('id')->select(['id', 'print_settings'])
            ->each(function (object $user): void {
                $settings = json_decode($user->print_settings, true);

                if (is_array($settings) && ($settings['institution_name_id'] ?? null) === 0) {
                    $settings['institution_name_id'] = null;

                    DB::table('users')->where('id', $user->id)->update(['print_settings' => json_encode($settings)]);
                }
            });
    }

    public function down(): void
    {
        // The choices it reset were not real ones: nothing to put back.
    }
};
