<?php
declare(strict_types=1);

namespace App\Model\Table;

use Cake\ORM\Table;

class NtrBinduNamavaliTable extends Table
{
    public function initialize(array $config): void
    {
        parent::initialize($config);

        $this->setTable('ntr_bindu_namavali');
        $this->setPrimaryKey('id');

        $this->belongsTo('PostAdvertisement', [
            'foreignKey' => 'application_id',
        ]);
    }
}