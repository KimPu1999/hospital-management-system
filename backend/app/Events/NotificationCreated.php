<?php

namespace App\Events;

use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

final class NotificationCreated implements ShouldBroadcastAfterCommit
{
    use Dispatchable, SerializesModels;

    public string $broadcastQueue = 'broadcasts';

    public function __construct(
        public readonly string $tenantId,
        public readonly string $userId,
        public readonly string $notificationId,
        public readonly int $resourceVersion = 1,
        public readonly string $eventId = '',
    ) {}

    public function broadcastOn(): array
    {
        return [
            new PrivateChannel("users.{$this->userId}"),
            new PrivateChannel("tenants.{$this->tenantId}.notifications"),
        ];
    }

    public function broadcastAs(): string { return 'notification.created'; }

    public function broadcastWith(): array
    {
        return ['event_id' => $this->eventId ?: hash('sha256', "notification.created:{$this->tenantId}:{$this->notificationId}:{$this->resourceVersion}"), 'event_type' => 'notification.created', 'schema_version' => 1, 'resource_id' => $this->notificationId, 'resource_version' => $this->resourceVersion, 'tenant_id' => $this->tenantId];
    }
}
