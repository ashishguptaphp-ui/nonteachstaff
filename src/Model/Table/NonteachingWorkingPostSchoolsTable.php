<?php
declare(strict_types=1);

namespace App\Model\Table;

use Cake\ORM\Table;

class NonteachingWorkingPostSchoolsTable extends Table
{
    public function initialize(array $config): void
    {
        parent::initialize($config);

        $this->setTable('nonteaching_working_post_schools');

        $this->setPrimaryKey('id');

        // School -> UDISE
        $this->belongsTo('NonteachingWorkingPostUdises', [
            'foreignKey' => 'udise_id'
        ]);

        // School -> Post Details
        $this->hasMany('NonteachingWorkingPostDetails', [
            'foreignKey' => 'school_id',
            'dependent' => true,
            'cascadeCallbacks' => true
        ]);
    }
}