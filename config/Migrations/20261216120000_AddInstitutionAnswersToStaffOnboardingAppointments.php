<?php

declare(strict_types=1);

use Migrations\AbstractMigration;

final class AddInstitutionAnswersToStaffOnboardingAppointments extends AbstractMigration
{
    public function change(): void
    {
        $this->table('staff_onboarding_appointments')
            ->addColumn('is_junior_clerk_additional', 'boolean', ['null' => true])
            ->addColumn('compassionate_appointment_requested', 'boolean', ['null' => true])
            ->update();
    }
}
