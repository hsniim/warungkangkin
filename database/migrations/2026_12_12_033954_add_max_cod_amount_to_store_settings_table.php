public function up(): void
{
Schema::table('store_settings', function (Blueprint $table) {
$table->decimal('max_cod_amount', 12, 2)->default(300000)->after('prep_minutes');
});
}

public function down(): void
{
Schema::table('store_settings', function (Blueprint $table) {
$table->dropColumn('max_cod_amount');
});
}