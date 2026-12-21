<?php

namespace App\Events;

use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

final class PatientQueueUpdated implements ShouldBroadcastAfterCommit
{
    use Dispatchable, SerializesModels;

    public string $broadcastQueue = 'broadcasts';

    public function __construct(
        public readonly string $tenantId,
        public readonly string $patientId,
        public readonly string $queueEntryId,
        public readonly int $resourceVersion = 1,
        public readonly string $eventType = 'queue.updated',
    ) {}

    public function broadcastOn(): array
    {
        return [new PrivateChannel("patients.{$this->patientId}.queue")];
    }

    public function broadcastAs(): string { return $this->eventType; }

    public function broadcastWith(): array
    {
        return [
            'event_id' => hash('sha256', "{$this->eventType}:{$this->tenantId}:{$this->queueEntryId}:{$this->resourceVersion}"),
            'event_type' => $this->eventType,
            'schema_version' => 1,
            'resource_id' => $this->queueEntryId,
            'resource_version' => $this->resourceVersion,
        ];
    }
}
