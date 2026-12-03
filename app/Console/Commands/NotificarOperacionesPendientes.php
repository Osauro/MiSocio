<?php

namespace App\Console\Commands;

use App\Http\Controllers\OperacionesPendientesController;
use App\Models\User;
use App\Notifications\OperacionPendientePushNotification;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class NotificarOperacionesPendientes extends Command
{
    protected $signature = 'operaciones:notificar-pendientes
                            {--minutos=5 : Minutos mínimos de antigüedad para alertar}
                            {--forzar : Ignorar el cooldown de 5 minutos y enviar de inmediato}';

    protected $description = 'Envía notificaciones Web Push (Android/Windows en segundo plano) a usuarios con ventas, compras o préstamos pendientes (>5 min)';

    public function handle(): int
    {
        $connection = config('webpush.database_connection');
        $tableName  = config('webpush.table_name', 'push_subscriptions');

        if (!Schema::connection($connection)->hasTable($tableName)) {
            $this->warn("La tabla {$tableName} aún no existe. Ejecuta php artisan migrate.");
            return self::SUCCESS;
        }

        if (empty(config('webpush.vapid.public_key')) || empty(config('webpush.vapid.private_key'))) {
            $this->warn('Claves VAPID no configuradas en .env (VAPID_PUBLIC_KEY / VAPID_PRIVATE_KEY).');
            return self::SUCCESS;
        }

        $umbralMinutos = max(1, (int) $this->option('minutos'));
        $forzar        = (bool) $this->option('forzar');

        $usuarios = User::whereHas('pushSubscriptions')->get();
        if ($usuarios->isEmpty()) {
            return self::SUCCESS;
        }

        $enviados = 0;

        foreach ($usuarios as $user) {
            try {
                $operaciones = OperacionesPendientesController::obtenerOperacionesParaUsuario($user, null, $umbralMinutos);
                if (empty($operaciones)) {
                    continue;
                }

                $porNotificar = [];
                foreach ($operaciones as $op) {
                    $cacheKey = 'misocio_webpush_pendiente_' . $user->id . '_' . $op['clave'];
                    if ($forzar || !Cache::has($cacheKey)) {
                        $porNotificar[] = $op;
                    }
                }

                if (empty($porNotificar)) {
                    continue;
                }

                $user->notifyNow(new OperacionPendientePushNotification($porNotificar));

                foreach ($porNotificar as $op) {
                    $cacheKey = 'misocio_webpush_pendiente_' . $user->id . '_' . $op['clave'];
                    Cache::put($cacheKey, now()->timestamp, now()->addMinutes(5));
                }

                $enviados++;
            } catch (\Throwable $e) {
                Log::warning('operaciones:notificar-pendientes error para usuario #' . $user->id . ': ' . $e->getMessage());
            }
        }

        if ($enviados > 0) {
            $this->info("Notificaciones Web Push enviadas a {$enviados} usuario(s).");
        }

        return self::SUCCESS;
    }
}
