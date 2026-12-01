<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

/**
 * Patrón: Notification (Laravel) + afterCommit.
 *
 * HU-24 / HU-41: aviso in-app al adoptante cuando el refugio acepta o revierte
 * su solicitud. Se envía después del commit para no notificar algo que podría
 * revertirse si la transacción falla.
 */
class SolicitudStatusNotification extends Notification
{
    use Queueable;

    /**
     * @param  string  $estado  Estado visible para el adoptante (`aceptada`, `revertida`).
     * @param  string  $mensaje  Texto que se muestra en la bandeja.
     * @param  int|null  $solicitudId  Para enlazar la solicitud.
     * @param  int|null  $publicacionId  Para enlazar la publicación.
     */
    public function __construct(
        public string $estado,
        public string $mensaje,
        public ?int $solicitudId = null,
        public ?int $publicacionId = null,
    ) {
        $this->afterCommit();
    }

    /**
     * Se guarda en la base de datos (in-app).
     *
     * @param  mixed  $notifiable
     * @return array<int, string>
     */
    public function via($notifiable)
    {
        return ['database'];
    }

    /**
     * Datos que se guardan en la columna 'data' de la tabla notifications.
     *
     * @param  mixed  $notifiable
     * @return array<string, mixed>
     */
    public function toArray($notifiable)
    {
        return [
            'estado' => $this->estado,
            'mensaje' => $this->mensaje,
            'solicitud_id' => $this->solicitudId,
            'publicacion_id' => $this->publicacionId,
        ];
    }
}
