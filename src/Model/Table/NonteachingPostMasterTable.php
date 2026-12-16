<?php
declare(strict_types=1);

namespace App\Model\Table;

use Cake\ORM\Table;
use Cake\Validation\Validator;

class NonteachingPostMasterTable extends Table
{
    public function initialize(array $config): void
    {
        parent::initialize($config);

        $this->setTable('nonteaching_post_master');
        $this->setDisplayField('post_desc');
        $this->setPrimaryKey('id');

        $this->addBehavior('Timestamp');
    }

    public function validationDefault(Validator $validator): Validator
    {
        $validator
            ->integer('post_type')
            ->requirePresence('post_type', 'create')
            ->notEmptyString('post_type');

        $validator
            ->integer('post_id')
            ->requirePresence('post_id', 'create')
            ->notEmptyString('post_id');

        $validator
            ->scalar('post_desc')
            ->maxLength('post_desc', 150)
            ->requirePresence('post_desc', 'create')
            ->notEmptyString('post_desc');

        $validator
            ->integer('status')
            ->allowEmptyString('status');

        return $validator;
    }
}
