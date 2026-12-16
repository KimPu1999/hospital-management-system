<?php

namespace App\Events;

use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

final class AppointmentUpdated implements ShouldBroadcastAfterCommit
{
    use Dispatchable, SerializesModels;

    public string $broadcastQueue = 'broadcasts';

    public function __construct(
        public readonly string $tenantId,
        public readonly string $hospitalId,
        public readonly string $appointmentId,
        public readonly int $resourceVersion = 1,
        public readonly string $eventType = 'appointment.updated',
        public readonly string $eventId = '',
    ) {}

    public function broadcastOn(): array
    {
        return [new PrivateChannel("tenants.{$this->tenantId}.hospitals.{$this->hospitalId}.appointments")];
    }

    public function broadcastAs(): string { return $this->eventType; }

    public function broadcastWith(): array
    {
        return ['event_id' => $this->eventId ?: hash('sha256', "{$this->eventType}:{$this->tenantId}:{$this->appointmentId}:{$this->resourceVersion}"), 'event_type' => $this->eventType, 'schema_version' => 1, 'resource_id' => $this->appointmentId, 'resource_version' => $this->resourceVersion, 'tenant_id' => $this->tenantId, 'hospital_id' => $this->hospitalId];
    }
}
