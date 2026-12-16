<?php
declare(strict_types=1);

namespace App\Model\Table;

use Cake\ORM\Table;

class NonteachingWorkingPostSummariesTable extends Table
{
    public function initialize(array $config): void
    {
        parent::initialize($config);

        $this->setTable('nonteaching_working_post_summaries');

        $this->setPrimaryKey('id');

        $this->setDisplayField('sanstha_code');

        $this->addBehavior('Timestamp', [
            'created' => 'created_at',
            'modified' => 'updated_at'
        ]);

        // Sanstha Summary -> UDISE
        $this->hasMany('NonteachingWorkingPostUdises', [
            'foreignKey' => 'summary_id',
            'dependent' => true,
            'cascadeCallbacks' => true
        ]);
    }
}