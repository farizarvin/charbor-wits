<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Add tsvector column
        DB::statement("ALTER TABLE knowledge_bases ADD COLUMN search_vector tsvector");

        // 2. Create GIN index for fast FTS queries
        DB::statement("CREATE INDEX knowledge_bases_search_vector_idx ON knowledge_bases USING GIN(search_vector)");

        // 3. Create trigger function to auto-update search_vector on insert/update
        DB::statement("
            CREATE OR REPLACE FUNCTION knowledge_bases_tsvector_update()
            RETURNS TRIGGER AS \$\$
            BEGIN
                NEW.search_vector :=
                    setweight(to_tsvector('indonesian', coalesce(NEW.title, '')), 'A') ||
                    setweight(to_tsvector('indonesian', coalesce(NEW.content, '')), 'B');
                RETURN NEW;
            END;
            \$\$ LANGUAGE plpgsql;
        ");

        // 4. Attach trigger to the table
        DB::statement("
            CREATE TRIGGER knowledge_bases_tsvector_trigger
            BEFORE INSERT OR UPDATE ON knowledge_bases
            FOR EACH ROW EXECUTE FUNCTION knowledge_bases_tsvector_update();
        ");

        // 5. Backfill existing rows
        DB::statement("
            UPDATE knowledge_bases SET
                search_vector =
                    setweight(to_tsvector('indonesian', coalesce(title, '')), 'A') ||
                    setweight(to_tsvector('indonesian', coalesce(content, '')), 'B')
        ");
    }

    public function down(): void
    {
        DB::statement("DROP TRIGGER IF EXISTS knowledge_bases_tsvector_trigger ON knowledge_bases");
        DB::statement("DROP FUNCTION IF EXISTS knowledge_bases_tsvector_update()");
        DB::statement("DROP INDEX IF EXISTS knowledge_bases_search_vector_idx");
        DB::statement("ALTER TABLE knowledge_bases DROP COLUMN IF EXISTS search_vector");
    }
};
