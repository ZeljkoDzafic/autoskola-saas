<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement(<<<'SQL'
            INSERT INTO organization_memberships (organization_id, user_id, role, active_from)
            SELECT organization_id, user_id, 'student', min(created_at)::date
            FROM students
            WHERE user_id IS NOT NULL
            GROUP BY organization_id, user_id
            ON CONFLICT (organization_id, user_id, role) DO NOTHING
            SQL);
    }

    public function down(): void
    {
        // Existing learner memberships and their history are retained.
    }
};
