<?php
declare(strict_types=1);

namespace App\Model\Table;

use Cake\ORM\Table;
use Cake\Validation\Validator;

class PostAdvertisementVacanciesTable extends Table
{
    public const GRAND_OPTIONS = [
        100 => '100% Fully Aided',
        80 => '80% Partially Aided',
        60 => '60% Partially Aided',
        40 => '40% Partially Aided',
        20 => '20% Partially Aided',
        0 => 'Unaided',
    ];

    public const VACANT_REASON_OPTIONS = [
        1 => 'Retirement',
        2 => 'Transfer',
        3 => 'Termination',
        4 => 'Creation',
        5 => 'Death',
        6 => 'Promotion',
    ];

    public function initialize(array $config): void
    {
        parent::initialize($config);

        $this->setTable('post_advertisement_vacancies');
        $this->setPrimaryKey('id');

         $this->belongsTo('PostAdvertisement', [
            'foreignKey' => 'post_advertisement_id',
        ]);
        
    }

    public function validationDefault(Validator $validator): Validator
    {
       /* $validator
            ->integer('grand')
            ->inList('grand', array_keys(self::GRAND_OPTIONS))
            ->allowEmptyString('grand');

        $validator
            ->scalar('grand_text')
            ->inList('grand_text', array_values(self::GRAND_OPTIONS))
            ->maxLength('grand_text', 100)
            ->allowEmptyString('grand_text');

        $validator
            ->scalar('vacant_reason')
            ->inList('vacant_reason', array_values(self::VACANT_REASON_OPTIONS))
            ->maxLength('vacant_reason', 100)
            ->allowEmptyString('vacant_reason');*/

        return $validator;
    }


    public function getVacanciesByAdvertisement(int $postAdvertisementId)
    {
        return $this->find()
            ->select([
                'PostAdvertisementVacancies.id',
                'PostAdvertisementVacancies.school_udise_code',
                'PostAdvertisementVacancies.school_name',
                'PostAdvertisementVacancies.prefix',
                'PostAdvertisementVacancies.post_code',
                'PostAdvertisementVacancies.post_name',
                'PostAdvertisementVacancies.category',
                'PostAdvertisementVacancies.vacancy_count',
                'PostAdvertisementVacancies.pay_scale',
                'PostAdvertisementVacancies.grand',
                'PostAdvertisementVacancies.grand_text',
                'PostAdvertisementVacancies.vacant_reason',
            ])
            ->where([
                'PostAdvertisementVacancies.post_advertisement_id' =>
                    $postAdvertisementId
            ])
            ->all();
    }


}