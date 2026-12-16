<?php
declare(strict_types=1);

namespace App\Model\Table;

use Cake\ORM\Table;

class NonteachingWorkingPostDetailsTable extends Table
{
    public function initialize(array $config): void
    {
        parent::initialize($config);

        $this->setTable('nonteaching_working_post_details');

        $this->setPrimaryKey('id');

        // Post Details -> School
        $this->belongsTo('NonteachingWorkingPostSchools', [
            'foreignKey' => 'school_id'
        ]);
    }
}