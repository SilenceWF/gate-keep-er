<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Names already stored get the same form as new ones: capitals, no accent marks. */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['people', 'users'] as $table) {
            foreach (DB::table($table)->get(['id', 'name']) as $row) {
                $name = upper(trim((string) preg_replace('/\s+/u', ' ', $row->name)));
                if ($name !== $row->name) {
                    DB::table($table)->where('id', $row->id)->update(['name' => $name]);
                }
            }
        }
    }

    public function down(): void {}
};
