<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Galerija skole i javne cijene u imeniku. `school_gallery_images` je tenant tabela (RLS + FORCE RLS); slike su javne po
// definiciji (skola ih sama objavljuje), pa imenik cita kroz zasebnu SELECT politiku, kao kod `school_reviews`. Fajl stoji
// na privatnom disku, a javna ruta ga servira samo za aktivne skole. Cijena je javna samo ako je stavka cjenovnika
// izricito oznacena `show_public` i aktivna; javna politika ne otkriva nijedan drugi red cjenovnika.
return new class extends Migration
{
    private const string RLS = "organization_id = NULLIF(current_setting('autoskola.organization_id', true), '')::uuid";

    public function up(): void
    {
        DB::statement("CREATE TABLE school_gallery_images (
            id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
            organization_id uuid NOT NULL REFERENCES organizations(id),
            path varchar(255) NOT NULL,
            mime varchar(40) NOT NULL CHECK (mime IN ('image/jpeg', 'image/png', 'image/webp')),
            width integer NOT NULL CHECK (width > 0),
            height integer NOT NULL CHECK (height > 0),
            bytes integer NOT NULL CHECK (bytes > 0),
            caption varchar(160),
            sort_order integer NOT NULL DEFAULT 0,
            created_at timestamptz NOT NULL DEFAULT now(),
            UNIQUE (organization_id, path)
        )");
        DB::statement('CREATE INDEX school_gallery_images_order ON school_gallery_images (organization_id, sort_order, created_at)');
        DB::statement('ALTER TABLE school_gallery_images ENABLE ROW LEVEL SECURITY');
        DB::statement('ALTER TABLE school_gallery_images FORCE ROW LEVEL SECURITY');
        DB::statement('CREATE POLICY school_gallery_images_tenant_isolation ON school_gallery_images USING ('.self::RLS.') WITH CHECK ('.self::RLS.')');
        DB::statement('CREATE POLICY school_gallery_images_public_read ON school_gallery_images FOR SELECT USING (true)');

        DB::statement('ALTER TABLE price_items ADD COLUMN show_public boolean NOT NULL DEFAULT false');
        DB::statement('CREATE POLICY price_items_public_read ON price_items FOR SELECT USING (show_public AND active)');
    }

    public function down(): void
    {
        DB::statement('DROP POLICY IF EXISTS price_items_public_read ON price_items');
        DB::statement('ALTER TABLE price_items DROP COLUMN IF EXISTS show_public');
        DB::statement('DROP TABLE IF EXISTS school_gallery_images');
    }
};
