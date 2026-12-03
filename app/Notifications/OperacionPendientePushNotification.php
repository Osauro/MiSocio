<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;
use NotificationChannels\WebPush\WebPushChannel;
use NotificationChannels\WebPush\WebPushMessage;

class OperacionPendientePushNotification extends Notification
{
    /**
     * @param array<int, array<string, mixed>> $operaciones
     */
    public function __construct(public array $operaciones)
    {
    }

    public function via(object $notifiable): array
    {
        return [WebPushChannel::class];
    }

    public function toWebPush(object $notifiable, Notification $notification): WebPushMessage
    {
        $primera   = $this->operaciones[0];
        $cantidad  = count($this->operaciones);
        $targetUrl = $primera['url'] ?? url('/ventas');
        $icono     = url('/assets/images/icon-192.png');
        $claves    = array_values(array_map(fn ($op) => (string) ($op['clave'] ?? ''), $this->operaciones));

        if ($cantidad === 1) {
            $titulo  = '⏳ ' . $primera['label'] . ' pendiente (' . $primera['minutos'] . ' min)';
            $resumen = $this->formatearResumen($primera);
            $cuerpo  = (($primera['items_count'] ?? 0) > 0 || (float) ($primera['total'] ?? 0) > 0)
                ? "Tienes {$resumen} sin finalizar. Toca aquí para abrir la operación."
                : "Operación abierta hace {$primera['minutos']} min sin finalizar. Toca aquí para completarla o cancelarla.";
        } else {
            $titulo = "⏳ Tienes {$cantidad} operaciones pendientes en MiSocio";
            $lineas = [];
            foreach (array_slice($this->operaciones, 0, 4) as $op) {
                $lineas[] = '• ' . $op['label'] . ' (' . $this->formatearResumen($op) . ')';
            }
            if ($cantidad > 4) {
                $lineas[] = '... y ' . ($cantidad - 4) . ' más.';
            }
            $lineas[] = 'Toca aquí para abrir y finalizar.';
            $cuerpo   = implode("\n", $lineas);
        }

        return (new WebPushMessage)
            ->title($titulo)
            ->body($cuerpo)
            ->icon($icono)
            ->badge($icono)
            ->tag('misocio-operaciones-pendientes')
            ->renotify(true)
            ->requireInteraction(true)
            ->vibrate([200, 100, 200])
            ->action('Finalizar ahora', 'abrir')
            ->data([
                'url'      => $targetUrl,
                'navigate' => true,
                'tipo'     => 'operacion_pendiente',
                'claves'   => $claves,
            ])
            ->options([
                'TTL'     => 300,
                'urgency' => 'high',
            ]);
    }

    private function formatearResumen(array $op): string
    {
        $partes = [];
        $items  = (int) ($op['items_count'] ?? 0);
        $total  = (float) ($op['total'] ?? 0);

        if ($items > 0) {
            $partes[] = $items . ($items === 1 ? ' prod.' : ' prods.');
        }
        if ($total > 0) {
            $partes[] = 'Bs. ' . number_format($total, 2, '.', '');
        }
        $partes[] = 'hace ' . (int) ($op['minutos'] ?? 5) . ' min';

        return implode(' · ', $partes);
    }
}
