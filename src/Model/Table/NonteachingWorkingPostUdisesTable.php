<?php
declare(strict_types=1);

namespace App\Model\Table;

use Cake\ORM\Table;

class NonteachingWorkingPostUdisesTable extends Table
{
    public function initialize(array $config): void
    {
        parent::initialize($config);

        $this->setTable('nonteaching_working_post_udises');

        $this->setPrimaryKey('id');

        // UDISE -> Sanstha Summary
        $this->belongsTo('NonteachingWorkingPostSummaries', [
            'foreignKey' => 'summary_id'
        ]);

        // UDISE -> Schools
        $this->hasMany('NonteachingWorkingPostSchools', [
            'foreignKey' => 'udise_id',
            'dependent' => true,
            'cascadeCallbacks' => true
        ]);
    }
}