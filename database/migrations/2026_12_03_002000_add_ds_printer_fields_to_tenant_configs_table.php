<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tenant_configs', function (Blueprint $table) {
            if (!Schema::hasColumn('tenant_configs', 'logo_ventas')) {
                $table->boolean('logo_ventas')->default(true)->after('papel_tamano_ventas');
            }
            if (!Schema::hasColumn('tenant_configs', 'qr_ventas')) {
                $table->boolean('qr_ventas')->default(true)->after('logo_ventas');
            }
            if (!Schema::hasColumn('tenant_configs', 'qr_url_ventas')) {
                $table->string('qr_url_ventas', 500)->nullable()->after('qr_ventas');
            }
            if (!Schema::hasColumn('tenant_configs', 'footer_ventas')) {
                $table->boolean('footer_ventas')->default(true)->after('qr_url_ventas');
            }

            if (!Schema::hasColumn('tenant_configs', 'logo_compras')) {
                $table->boolean('logo_compras')->default(true)->after('papel_tamano_compras');
            }
            if (!Schema::hasColumn('tenant_configs', 'qr_compras')) {
                $table->boolean('qr_compras')->default(false)->after('logo_compras');
            }
            if (!Schema::hasColumn('tenant_configs', 'qr_url_compras')) {
                $table->string('qr_url_compras', 500)->nullable()->after('qr_compras');
            }
            if (!Schema::hasColumn('tenant_configs', 'footer_compras')) {
                $table->boolean('footer_compras')->default(true)->after('qr_url_compras');
            }

            if (!Schema::hasColumn('tenant_configs', 'logo_prestamos')) {
                $table->boolean('logo_prestamos')->default(true)->after('papel_tamano_prestamos');
            }
            if (!Schema::hasColumn('tenant_configs', 'qr_prestamos')) {
                $table->boolean('qr_prestamos')->default(false)->after('logo_prestamos');
            }
            if (!Schema::hasColumn('tenant_configs', 'qr_url_prestamos')) {
                $table->string('qr_url_prestamos', 500)->nullable()->after('qr_prestamos');
            }
            if (!Schema::hasColumn('tenant_configs', 'footer_prestamos')) {
                $table->boolean('footer_prestamos')->default(true)->after('qr_url_prestamos');
            }

            if (!Schema::hasColumn('tenant_configs', 'logo_inventario')) {
                $table->boolean('logo_inventario')->default(false)->after('papel_tamano_inventario');
            }
            if (!Schema::hasColumn('tenant_configs', 'qr_inventario')) {
                $table->boolean('qr_inventario')->default(false)->after('logo_inventario');
            }
            if (!Schema::hasColumn('tenant_configs', 'qr_url_inventario')) {
                $table->string('qr_url_inventario', 500)->nullable()->after('qr_inventario');
            }
            if (!Schema::hasColumn('tenant_configs', 'footer_inventario')) {
                $table->boolean('footer_inventario')->default(true)->after('qr_url_inventario');
            }
        });
    }

    public function down(): void
    {
        Schema::table('tenant_configs', function (Blueprint $table) {
            $cols = [
                'logo_ventas', 'qr_ventas', 'qr_url_ventas', 'footer_ventas',
                'logo_compras', 'qr_compras', 'qr_url_compras', 'footer_compras',
                'logo_prestamos', 'qr_prestamos', 'qr_url_prestamos', 'footer_prestamos',
                'logo_inventario', 'qr_inventario', 'qr_url_inventario', 'footer_inventario',
            ];
            $existing = array_values(array_filter($cols, fn($c) => Schema::hasColumn('tenant_configs', $c)));
            if (!empty($existing)) {
                $table->dropColumn($existing);
            }
        });
    }
};
