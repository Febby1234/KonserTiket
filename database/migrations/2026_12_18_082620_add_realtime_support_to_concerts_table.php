<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('concerts', function (Blueprint $table): void {
            $table->string('label')->nullable();
            $table->timestampTz('editable_until')->nullable();
        });

        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        DB::statement('REVOKE INSERT, UPDATE, DELETE, TRUNCATE, REFERENCES, TRIGGER ON TABLE public.concerts FROM anon, authenticated');
        DB::statement('GRANT SELECT ON TABLE public.concerts TO anon, authenticated');
        DB::statement('ALTER TABLE public.concerts ENABLE ROW LEVEL SECURITY');
        DB::statement('CREATE POLICY public_read_concerts ON public.concerts FOR SELECT TO anon, authenticated USING (true)');
        DB::statement('ALTER PUBLICATION supabase_realtime ADD TABLE public.concerts');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER PUBLICATION supabase_realtime DROP TABLE public.concerts');
            DB::statement('DROP POLICY public_read_concerts ON public.concerts');
            DB::statement('ALTER TABLE public.concerts DISABLE ROW LEVEL SECURITY');
            // Deliberately keep anonymous and authenticated write grants revoked.
        }

        Schema::table('concerts', function (Blueprint $table): void {
            $table->dropColumn(['label', 'editable_until']);
        });
    }
};
