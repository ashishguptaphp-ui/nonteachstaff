<?php

declare(strict_types=1);

namespace App\Model\Entity;

use Cake\ORM\Entity;

class StaffOnboardingAppointment extends Entity
{
    protected array $_accessible = [
        'staff_id' => true,
        'candidate_name' => true,
        'appointment_date' => true,
        'pan_number' => true,
        'aadhar_number' => true,
        'original_category' => true,
        'appointment_category' => true,
        'horizontal_category' => true,
        'status' => true,
        'roster' => true,
        'court_order' => true,
        'court_order_petition_number' => true,
        'court_order_date' => true,
        'created_at' => true,
        'updated_at' => true,
        'staff_onboarding_documents' => true,
        'headmastername' => true,
        'heademail' => true,
        'headmobilenumber' => true,
        'gender' => true,
        'dob_date' => true,
        'matrimonial_status' => true,
        'candidateemail' => true,
        'candidatemobile' => true,
        'pay_scale' => true,
        'graduate_degree' => true,
        'post_graduate_degree' => true,
        'period' => true,
        'period2324' => true,
        'period2324_file' => true,
        'period_file'=> true,
        'candidate_firstname' => true,
        'candidate_middlename' => true,
        'candidate_lastname' => true,
        'nominee_name_1' => true,
        'nominee_relation_1' => true,
        'nominee_address_1' => true,
        'relationship_1' => true,
        'percentage_1' => true,
        'nominee_dob_1' => true,
        'sanstha_date' => true,
        'appointment_order_date' => true,
        'sanstha_no'   => true,
        'aadesh_date'  => true,
        'aadesh_no'    => true,
        'shalarth_status' => true,
        'individual_order_date' => true,   
        'individual_order_no' => true,
        'compassionate_appointment_requested' => true,
        'vacancy_reason '=> true,
        'institution_additional_type' => true,
        'compassionate_appointment' => true,
        'minority_certificate_date' => true,
        'minority_certificate_no' => true,
        
    ];
}