<?php
namespace App\Listeners;
use App\Events\IncidentUpdated;
class RecalculateIncidentCondition {
    public function handle(IncidentUpdated $event): void
    {
        $event->incident->unsetRelations();
        $event->incident->updateCondition();
    }
}
