<?php
declare(strict_types=1);

namespace App\Model\Table;

use Cake\ORM\Table;
use Cake\Log\Log;

class PostAdvertisementTable extends Table
{
    public function initialize(array $config): void
    {
        parent::initialize($config);

        $this->setTable('post_advertisement');
        $this->setPrimaryKey('id');


        $this->hasMany('PostAdvertisementVacancies', [
            'foreignKey' => 'post_advertisement_id',
        ]);

        $this->hasMany('PostAdvertisementAuditLogs', [
            'foreignKey' => 'post_advertisement_id',
            'dependent' => false,
        ]);

    }

     public function getAdvertisementList($isPrimary = null,$isSecondary = null,$isHigherSecondary = null)
    {
        $query = $this->find()
            ->select([
                'PostAdvertisement.id',
                'PostAdvertisement.institution_name',
                'PostAdvertisement.institution_code',
                'PostAdvertisement.created_at',
                'PostAdvertisement.status',
                'vacancy_count' => $this->find()
                    ->func()
                    ->count('PostAdvertisementVacancies.id'),
            ])
            ->leftJoinWith('PostAdvertisementVacancies')
            ->group([
                'PostAdvertisement.id',
            ])
            ->order([
                'PostAdvertisement.created_at' => 'DESC',
            ])  
             ->where([
                'is_direct_approved' => 0
            ])
            ->where(function ($exp) {
                    return $exp->or([
                        'PostAdvertisement.is_primary' => '1',
                        'PostAdvertisement.secondary' => '1',
                    ]);
                    });

        return $query->all();
    }


     public function getAdvertisementHSList($isPrimary = null,$isSecondary = null,$isHigherSecondary = null)
    {

        return $this->find()
            ->select([
                'PostAdvertisement.id',
                'PostAdvertisement.institution_name',
                'PostAdvertisement.institution_code',
                'PostAdvertisement.created_at',
                'PostAdvertisement.status',
                'vacancy_count' => $this->find()
                    ->func()
                    ->count('PostAdvertisementVacancies.id'),
            ])
            ->leftJoinWith('PostAdvertisementVacancies')
            ->group([
                'PostAdvertisement.id',
            ])
            ->order([
                'PostAdvertisement.created_at' => 'DESC',
            ])  
             ->where([
                'is_direct_approved' => 0
            ])
            ->where(function ($exp) {
                    return $exp->or([
                        'PostAdvertisement.higher_secondary' => 1,
                    ]);
                })      
            ->all();
    }

    public function getAdvertisementListWithSansthaCode(string $institutionCode)
    {

        return $this->find()
            ->select([
                'PostAdvertisement.id',
                'PostAdvertisement.institution_code',
                'PostAdvertisement.created_at',
                'PostAdvertisement.status',
                'vacancy_count' => $this->find()
                    ->func()
                    ->count('PostAdvertisementVacancies.id'),
            ])
            ->leftJoinWith('PostAdvertisementVacancies')
            ->group([
                'PostAdvertisement.id',
            ])
            ->order([
                'PostAdvertisement.created_at' => 'DESC',
            ])
            ->where([
                'PostAdvertisement.institution_code' => $institutionCode,
                'is_direct_approved' => 0
            ])
            ->all();
    }

    public function getAdvertisementDetails(int $id)
    {
        return $this->find()
            ->select([
                'PostAdvertisement.id',
                'PostAdvertisement.institution_code',
                'PostAdvertisement.institution_name',
                'PostAdvertisement.created_at',
                'PostAdvertisement.status',
                'PostAdvertisement.approval_letter',
                'PostAdvertisement.resolutionfile',
                'PostAdvertisement.sanch_manyata',
                'PostAdvertisement.sm_details',
                'PostAdvertisement.period',
                'PostAdvertisement.period2324',
                'PostAdvertisement.period2324_file',
                'PostAdvertisement.period_file',
                'PostAdvertisement.cadetails',
                'PostAdvertisement.cadetails_file',
                'PostAdvertisement.sanctions_date',
                'PostAdvertisement.outward_number',
                'PostAdvertisement.vacant_reason',
                'PostAdvertisement.grand_text',
                'PostAdvertisement.court_order',
                'PostAdvertisement.court_order_petition_number',
                'PostAdvertisement.court_order_date',
                'PostAdvertisement.court_order_file',
            ])
            ->where([
                'PostAdvertisement.id' => $id
            ])
            ->first();
    }

    public function getCorrectionReviewFields(int $postAdvertisementId): array
    {
        $advertisement = $this->getAdvertisementDetails($postAdvertisementId);
        if (!$advertisement) {
            return [];
        }

        $fields = [];
        $addValue = static function (string $key, string $label, $value) use (&$fields): void {
            if ($value instanceof \DateTimeInterface) {
                $value = $value->format('d-m-Y');
            } elseif (is_array($value)) {
                $value = json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            } elseif (!is_scalar($value)) {
                $value = '';
            }

            $fields[] = [
                'key' => $key,
                'label' => $label,
                'value' => trim((string)$value),
                'is_file' => false,
                'storage_key' => null,
            ];
        };
        $addFile = static function (string $key, string $label, $storageKey) use (&$fields): void {
            $storageKey = is_string($storageKey) ? trim($storageKey) : '';
            $fields[] = [
                'key' => $key,
                'label' => $label,
                'value' => $storageKey === '' ? 'कागदपत्र उपलब्ध नाही' : 'कागदपत्र जोडलेले',
                'is_file' => true,
                'storage_key' => $storageKey !== '' ? $storageKey : null,
            ];
        };

        $addValue('institution_name', 'संस्थेचे नाव', $advertisement->institution_name);
        $addValue('institution_code', 'संस्था कोड', $advertisement->institution_code);
        $addFile('approval_letter', 'जाहिरात परवानगी पत्र', $advertisement->approval_letter);
        $addFile('resolutionfile', 'रोस्टर दस्तऐवज', $advertisement->resolutionfile);
        $addValue('sanctions_date', 'मंजुरीची तारीख', $advertisement->sanctions_date);
        $addValue('outward_number', 'जावक क्रमांक', $advertisement->outward_number);
        $addValue('period', 'कालावधी', $advertisement->period);
        $addFile('period_file', 'कालावधीचा दस्तऐवज', $advertisement->period_file);
        $addValue('period2324', 'सन २०२३-२४ चा कालावधी', $advertisement->period2324);
        $addFile('period2324_file', 'सन २०२३-२४ चा दस्तऐवज', $advertisement->period2324_file);
        $addValue('cadetails', 'सनदी लेखापाल (CA) तपशील', $advertisement->cadetails);
        $addFile('cadetails_file', 'सनदी लेखापालाचा दस्तऐवज', $advertisement->cadetails_file);

        $courtOrder = (string)($advertisement->court_order ?? '');
        $courtOrderValue = $courtOrder === '1'
            ? 'होय'
            : ($courtOrder === '2' ? 'नाही' : $courtOrder);
        $addValue('court_order', 'न्यायालयीन आदेश आहे का?', $courtOrderValue);
        $addValue(
            'court_order_petition_number',
            'न्यायालयीन याचिका क्रमांक',
            $advertisement->court_order_petition_number
        );
        $addValue('court_order_date', 'न्यायालयीन आदेशाची तारीख', $advertisement->court_order_date);
        $addFile('court_order_file', 'न्यायालयीन आदेश दस्तऐवज', $advertisement->court_order_file);

        $postAdvertisementVacanciesTable = \Cake\ORM\TableRegistry::getTableLocator()
            ->get('PostAdvertisementVacancies');
        $vacancies = $postAdvertisementVacanciesTable->getVacanciesByAdvertisement(
            $postAdvertisementId
        );

        $schoolNames = [];
        foreach ($vacancies as $vacancy) {
            $udiseCode = trim((string)$vacancy->school_udise_code);
            $schoolName = trim((string)$vacancy->school_name);
            if ($udiseCode !== '') {
                $schoolNames[$udiseCode] = $schoolName;
            }

            $vacancyLabel = 'पदभरती तपशील';
            if ($schoolName !== '') {
                $vacancyLabel .= ' - ' . $schoolName;
            }
            if ($udiseCode !== '') {
                $vacancyLabel .= ' (' . $udiseCode . ')';
            }
            $addValue(
                'vacancy:' . (int)$vacancy->id,
                $vacancyLabel,
                implode(' | ', array_filter([
                    trim((string)$vacancy->post_name),
                    trim((string)$vacancy->category),
                    'पदसंख्या: ' . trim((string)$vacancy->vacancy_count),
                    trim((string)$vacancy->pay_scale),
                    trim((string)$vacancy->grand_text),
                ], static function (string $value): bool {
                    return $value !== '';
                }))
            );
            $addValue(
                'vacant_reason:' . (int)$vacancy->id,
                'रिक्त पदाचे कारण' . ($schoolName !== '' ? ' - ' . $schoolName : ''),
                $vacancy->vacant_reason
            );
        }

        $sanchManyataFiles = json_decode((string)$advertisement->sanch_manyata, true);
        if (!is_array($sanchManyataFiles)) {
            $sanchManyataFiles = !empty($advertisement->sanch_manyata)
                ? ['document' => $advertisement->sanch_manyata]
                : [];
        }
        $smDetails = json_decode((string)$advertisement->sm_details, true);
        $smDetails = is_array($smDetails) ? $smDetails : [];
        $schoolCodes = array_unique(array_merge(
            array_keys($schoolNames),
            array_keys($sanchManyataFiles),
            array_keys($smDetails)
        ));
        foreach ($schoolCodes as $udiseCode) {
            $udiseCode = (string)$udiseCode;
            $schoolLabel = $schoolNames[$udiseCode] ?? '';
            $labelSuffix = ($schoolLabel !== '' ? ' - ' . $schoolLabel : '')
                . ($udiseCode !== 'document' ? ' (' . $udiseCode . ')' : '');
            $addFile(
                'sanch_manyata:' . $udiseCode,
                'संच मान्यता दस्तऐवज' . $labelSuffix,
                $sanchManyataFiles[$udiseCode] ?? null
            );

            $schoolDetails = $smDetails[$udiseCode] ?? [];
            $schoolDetails = is_array($schoolDetails) ? $schoolDetails : [];
            $answer = (string)($schoolDetails['smdetails'] ?? '');
            $answer = $answer === '1'
                ? 'होय'
                : ($answer === '2' ? 'नाही' : $answer);
            $addValue(
                'sm_details:' . $udiseCode,
                'शाळेत शिक्षकेतर अतिरिक्त कर्मचारी आहेत का?' . $labelSuffix,
                $answer
            );
            $addFile(
                'sm_details_file:' . $udiseCode,
                'अतिरिक्त कर्मचारी तपशील दस्तऐवज' . $labelSuffix,
                $schoolDetails['file'] ?? null
            );
        }

        return $fields;
    }


     public function getAdvertisementdistrictList($isPrimary = null,$isSecondary = null,$isHigherSecondary = null, ?int $districtCode = null)
    {
        $query = $this->find()
            ->select([
                'PostAdvertisement.id',
                'PostAdvertisement.institution_name',
                'PostAdvertisement.institution_code',
                'PostAdvertisement.created_at',
                'PostAdvertisement.status',
                'vacancy_count' => $this->find()
                    ->func()
                    ->count('PostAdvertisementVacancies.id'),
            ])
            ->leftJoinWith('PostAdvertisementVacancies')
            ->group([
                'PostAdvertisement.id',
            ])
            ->order([
                'PostAdvertisement.created_at' => 'DESC',
            ])  
             ->where([
                'is_direct_approved' => 0
            ])
            ->where(function ($exp) {
                    return $exp->or([
                        'PostAdvertisement.is_primary' => '1',
                        'PostAdvertisement.secondary' => '1',
                    ]);
                    });

        if ($districtCode !== null) {
            $query->leftJoin(
                        ['Sansthas' => 'sansthas'],
                        'Sansthas.code = PostAdvertisement.institution_code'
                    )
                    ->where(['Sansthas.district_code' => $districtCode]);
        }

     
    
        return $query->all();
    }


 public function getAdvertisementHSdistrictList($isPrimary = null,$isSecondary = null,$isHigherSecondary = null, ?array $districtCodes = null)
    {
         $query =  $this->find()
            ->select([
                'PostAdvertisement.id',
                'PostAdvertisement.institution_name',
                'PostAdvertisement.institution_code',
                'PostAdvertisement.created_at',
                'PostAdvertisement.status',
                'vacancy_count' => $this->find()
                    ->func()
                    ->count('PostAdvertisementVacancies.id'),
            ])
            ->leftJoinWith('PostAdvertisementVacancies')
            ->group([
                'PostAdvertisement.id',
            ])
            ->order([
                'PostAdvertisement.created_at' => 'DESC',
            ])  
             ->where([
                'is_direct_approved' => 0
            ])
            ->where(function ($exp) {
                    return $exp->or([
                        'PostAdvertisement.higher_secondary' => 1,
                    ]);
                });      
         if (!empty($districtCodes)) {
                        $query->innerJoin(
                            ['Sansthas' => 'sansthas'],
                            'Sansthas.code = PostAdvertisement.institution_code'
                        )
                        ->where([
                            'Sansthas.district_code IN' => $districtCodes
                        ]);
            }

        return $query->all();
    }

}