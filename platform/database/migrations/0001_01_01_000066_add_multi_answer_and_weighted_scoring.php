<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Opcije banke (zadano iskljucene): pitanja s vise tacnih odgovora i tezinsko bodovanje. `points` je tezina pitanja (1-5, vrijedi samo
// kad banka ima `weighted_scoring`); `selected_option_ids` cuva sve izabrane opcije kad pitanje ima vise tacnih odgovora.
return new class extends Migration
{
    public function up(): void
    {
        DB::statement('ALTER TABLE question_banks ADD COLUMN allow_multiple_correct boolean NOT NULL DEFAULT false');
        DB::statement('ALTER TABLE question_banks ADD COLUMN weighted_scoring boolean NOT NULL DEFAULT false');
        DB::statement('ALTER TABLE questions ADD COLUMN points smallint NOT NULL DEFAULT 1 CHECK (points BETWEEN 1 AND 5)');
        DB::statement('ALTER TABLE test_answers ADD COLUMN selected_option_ids jsonb');
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE test_answers DROP COLUMN IF EXISTS selected_option_ids');
        DB::statement('ALTER TABLE questions DROP COLUMN IF EXISTS points');
        DB::statement('ALTER TABLE question_banks DROP COLUMN IF EXISTS weighted_scoring');
        DB::statement('ALTER TABLE question_banks DROP COLUMN IF EXISTS allow_multiple_correct');
    }
};
