<?php

declare(strict_types=1);

use Migrations\AbstractMigration;

final class RenameCompassionateAppointmentRequestedColumn extends AbstractMigration
{
    public function change(): void
    {
        $this->table('staff_onboarding_appointments')
            ->renameColumn(
                'compassionate_appointment_requested',
                'compassionate_appt_requested'
            )
            ->update();
    }
}
