<?php

namespace Modules\Admin\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Throwable;

/** Compares the tables the migrations leave behind with the tables in the database. Tables dropped later are not expected. */
class SchemaHealth
{
    private const TABLE_CALL = '/Schema::(create|drop|dropIfExists)\(\s*[\'"]([a-zA-Z0-9_]+)[\'"]/';

    /** @return array{present: list<string>, missing: list<string>, sql: array<string, string>} */
    public function scan(): array
    {
        $present = $missing = $sql = [];

        foreach ($this->expectedTables() as $table => $migration) {
            if (Schema::hasTable($table)) {
                $present[] = $table;

                continue;
            }

            $missing[] = $table;

            if ($statement = $this->createStatement($table, $migration)) {
                $sql[$table] = $statement;
            }
        }

        sort($present);
        sort($missing);

        return compact('present', 'missing', 'sql');
    }

    /**
     * Only tables that the scan reports as missing can be created; other names are ignored.
     *
     * @param  list<string>  $tables
     * @return array{created: list<string>, failed: list<string>}
     */
    public function create(array $tables): array
    {
        $created = $failed = [];

        foreach (array_intersect_key($this->scan()['sql'], array_flip($tables)) as $table => $statement) {
            try {
                DB::unprepared($statement);
                $created[] = $table;
            } catch (Throwable $e) {
                report($e);
                $failed[] = $table;
            }
        }

        return compact('created', 'failed');
    }

    /** @return array<string, string> table => migration file */
    private function expectedTables(): array
    {
        $tables = [];

        foreach (File::glob(database_path('migrations/*.php')) as $file) {
            preg_match_all(self::TABLE_CALL, $this->upMethod(File::get($file)), $calls, PREG_SET_ORDER);

            foreach ($calls as [, $call, $table]) {
                if ($call === 'create') {
                    $tables[$table] = $file;
                } else {
                    unset($tables[$table]);
                }
            }
        }

        return $tables;
    }

    /** down() also drops tables, but those lines never ran. */
    private function upMethod(string $code): string
    {
        $up = strstr($code, 'function up(') ?: '';

        return strstr($up, 'function down(', true) ?: $up;
    }

    private function createStatement(string $table, string $file): ?string
    {
        try {
            $migration = require $file;
            $queries = DB::pretend(fn () => $migration->up());
        } catch (Throwable) {
            return null;
        }

        foreach ($queries as $query) {
            if (preg_match('/^\s*create table\s+(?:if not exists\s+)?[`"]'.preg_quote($table, '/').'[`"]/i', $query['query'] ?? '')) {
                return rtrim(trim($query['query']), ';').';';
            }
        }

        return null;
    }
}
