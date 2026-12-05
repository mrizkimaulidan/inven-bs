<?php

namespace App;

interface AuditableModel
{
    /**
     * Get the model attributes included in audit entries.
     *
     * @return array<int, string>
     */
    public function getLoggableAttributes(): array;
}
