<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Empties every table in the database.
 *
 * Kept on purpose so the site still works and you can log in afterwards:
 *  - `migrations` (otherwise Laravel would try to re-create every table)
 *  - `roles` (admin/customer roles + permissions; login and registration need them)
 *  - the admin user who runs the reset (every other user is deleted)
 */
class DatabaseResetService
{
    /** Tables never emptied. */
    public const PRESERVED_TABLES = ['migrations', 'roles'];

    public function __construct(private CacheClearService $cacheClear) {}

    /** @return array<int, string> */
    public function tables(): array
    {
        $database = DB::connection()->getDatabaseName();

        return collect(DB::select('SHOW FULL TABLES WHERE Table_type = ?', ['BASE TABLE']))
            ->map(fn ($row) => (string) ($row->{'Tables_in_'.$database} ?? array_values((array) $row)[0]))
            ->values()
            ->all();
    }

    /** @return array<string, int> table => row count (only tables that will be emptied) */
    public function preview(): array
    {
        $counts = [];

        foreach ($this->tables() as $table) {
            if (in_array($table, self::PRESERVED_TABLES, true)) {
                continue;
            }

            $counts[$table] = (int) DB::table($table)->count();
        }

        arsort($counts);

        return $counts;
    }

    /**
     * @return array{success: bool, message: string, tables: int, rows: int}
     */
    public function reset(User $keepAdmin): array
    {
        $tables = $this->tables();
        $emptied = 0;
        $rows = 0;

        DB::statement('SET FOREIGN_KEY_CHECKS=0');

        try {
            foreach ($tables as $table) {
                if (in_array($table, self::PRESERVED_TABLES, true)) {
                    continue;
                }

                if ($table === 'users') {
                    $rows += DB::table('users')->where('id', '!=', $keepAdmin->id)->delete();
                    $emptied++;

                    continue;
                }

                $rows += (int) DB::table($table)->count();
                DB::table($table)->truncate();
                $emptied++;
            }
        } catch (\Throwable $e) {
            return [
                'success' => false,
                'message' => 'Database reset stopped: '.$e->getMessage(),
                'tables' => $emptied,
                'rows' => $rows,
            ];
        } finally {
            DB::statement('SET FOREIGN_KEY_CHECKS=1');
        }

        // Settings and homepage content are cached — clear so the old data does not keep showing.
        $this->cacheClear->run();

        if (Schema::hasTable('site_settings')) {
            \App\Models\SiteSetting::current();
        }

        return [
            'success' => true,
            'message' => "Database reset complete: {$emptied} tables emptied, {$rows} rows deleted. Your admin account and roles were kept.",
            'tables' => $emptied,
            'rows' => $rows,
        ];
    }
}
