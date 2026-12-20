<?php

namespace App\Controller\Recruit;

use App\Controller\AppController;
use Cake\Datasource\ConnectionManager;
use Cake\Event\EventInterface;
use Cake\Http\Response;
use Cake\I18n\FrozenTime;
use Cake\Log\Log;

class SansthaAdvertisementDraftController extends AppController
{
    private $user_id;
    private $username;

    public function beforeFilter(EventInterface $event)
    {
        parent::beforeFilter($event);

        $this->FormProtection->setConfig('unlockedActions', [
            'getAdvertisementDraft',
            'updateAdvertisementDraft',
        ]);

        $identity = $this->request->getAttribute('identity');
        if (!$identity) {
            $this->Flash->error('Please log in with your authorized credentials to continue.');
            return $this->redirect(['controller' => 'Recruit', 'action' => 'login']);
        }

        $session = $this->request->getSession();
        $sessionUser = $session->read('Auth.User');
        if (!$sessionUser) {
            $this->Flash->error('Please log in with your authorized credentials to continue.');
            return $this->redirect(['controller' => 'Users', 'action' => 'login']);
        }

        if (($identity->getOriginalData()->role ?? null) !== 'sanstha') {
            $this->Flash->error('Access denied.');
            return $this->redirect(['controller' => 'Recruit', 'action' => 'login']);
        }

        $this->user_id = $session->read('Auth.User.id');
        $this->username = $session->read('Auth.User.username');
        $this->set('user', $sessionUser);
        $this->set('sanstha', $session->read('Auth.Sanstha'));
        $event->setResult(false);
    }

    public function edit($id = null)
    {
        $this->Authorization->skipAuthorization();
        $this->request->allowMethod(['get']);
        $this->viewBuilder()->setLayout('recruit-sanstha');

        $applicationId = filter_var($id, FILTER_VALIDATE_INT);
        if ($applicationId === false || $applicationId < 1) {
            $this->Flash->error('Invalid advertisement ID.');
            return $this->redirect(['prefix' => 'Recruit', 'controller' => 'Sanstha', 'action' => 'advertisementList']);
        }

        $identity = $this->request->getAttribute('identity');
        $sansthaCode = (string)$identity->Sanstha->code;
        $application = $this->fetchTable('PostAdvertisement')->find()
            ->where([
                'id' => $applicationId,
                'institution_code' => $sansthaCode,
                'status' => 'draft',
            ])
            ->first();
        if ($application === null) {
            $this->Flash->error('Draft advertisement not found or no longer editable.');
            return $this->redirect(['prefix' => 'Recruit', 'controller' => 'Sanstha', 'action' => 'advertisementList']);
        }

        $usedPostIds = $this->fetchTable('PostAdvertisementVacancies')->find()
            ->select(['post_id'])
            ->where([
                'post_id IS NOT' => null,
                'post_advertisement_id !=' => $applicationId,
            ]);
        $vacancyRows = $this->fetchTable('DdoVacantMaster')
            ->getAvailableVacancies($usedPostIds, $sansthaCode)
            ->toArray();
        $vacanciesByLevel = ['S' => [], 'HS' => [], 'P' => []];
        foreach ($vacancyRows as $vacancy) {
            $prefix = strtoupper(trim((string)$vacancy->prefix));
            if (isset($vacanciesByLevel[$prefix])) {
                $vacanciesByLevel[$prefix][] = $vacancy;
            }
        }

        $this->set([
            'applicationId' => $applicationId,
            'minoritySanstha' => (string)$identity->Sanstha->minority_sanstha,
            'vacanciesByLevel' => $vacanciesByLevel,
            'schoolLevelLabels' => [
                'S' => 'माध्यमिक शाळा',
                'HS' => 'उच्च माध्यमिक शाळा',
                'P' => 'प्राथमिक शाळा',
            ],
        ]);
    }

    public function getAdvertisementDraft()
    {
        $this->Authorization->skipAuthorization();
        $this->request->allowMethod(['post', 'ajax']);

        $applicationId = filter_var($this->request->getData('post_id'), FILTER_VALIDATE_INT);
        if ($applicationId === false || $applicationId < 1) {
            return $this->advertisementJsonResponse([
                'success' => false,
                'message' => 'Invalid advertisement ID.',
            ], 400);
        }

        $identity = $this->request->getAttribute('identity');
        $sansthaCode = (string)$identity->Sanstha->code;
        $application = $this->fetchTable('PostAdvertisement')->find()
            ->where([
                'id' => $applicationId,
                'institution_code' => $sansthaCode,
                'status' => 'draft',
            ])
            ->first();

        if ($application === null) {
            return $this->advertisementJsonResponse([
                'success' => false,
                'message' => 'Draft advertisement not found.',
            ], 404);
        }

        $isTrue = static function ($value): bool {
            return $value === true || $value === 1 || in_array(strtolower((string)$value), ['1', 't', 'true'], true);
        };
        $schoolLevel = $isTrue($application->higher_secondary)
            ? 'HS'
            : ($isTrue($application->is_primary) ? 'P' : 'S');
        if (is_array($application->sm_details)) {
            $smDetails = $application->sm_details;
        } elseif ($application->sm_details === null || trim((string)$application->sm_details) === '') {
            $smDetails = [];
        } else {
            $smDetails = json_decode((string)$application->sm_details, true);
            if (!is_array($smDetails)) {
                Log::error('Draft advertisement has invalid school details JSON. Application ID: ' . $applicationId);
                return $this->advertisementJsonResponse([
                    'success' => false,
                    'message' => 'Draft advertisement data could not be loaded.',
                ], 500);
            }
        }
        $smDetailsForForm = [];
        if (is_array($smDetails)) {
            foreach ($smDetails as $udiseCode => $details) {
                if (is_array($details)) {
                    $smDetailsForForm[(string)$udiseCode] = [
                        'smdetails' => (string)($details['smdetails'] ?? ''),
                    ];
                }
            }
        }
        $vacantReasonCodes = array_flip(\App\Model\Table\PostAdvertisementVacanciesTable::VACANT_REASON_OPTIONS);
        $vacancies = $this->fetchTable('PostAdvertisementVacancies')->find()
            ->select([
                'post_id',
                'school_udise_code',
                'school_name',
                'post_name',
                'category',
                'grand',
                'vacant_reason',
            ])
            ->where(['post_advertisement_id' => $applicationId])
            ->all()
            ->map(static function ($vacancy) use ($schoolLevel, $vacantReasonCodes) {
                $storedReason = trim((string)$vacancy->vacant_reason);

                return [
                    'vacancy_id' => $vacancy->post_id,
                    'school_level' => $schoolLevel,
                    'school_udise_code' => $vacancy->school_udise_code,
                    'school_name' => $vacancy->school_name,
                    'post_name' => $vacancy->post_name,
                    'category' => $vacancy->category === null ? null : trim((string)$vacancy->category),
                    'grand' => $vacancy->grand,
                    'vacant_reason' => $vacantReasonCodes[$storedReason] ?? '',
                ];
            })
            ->toList();

        return $this->advertisementJsonResponse([
            'success' => true,
            'data' => [
                'application' => [
                    'id' => $application->id,
                    'is_primary' => $application->is_primary,
                    'secondary' => $application->secondary,
                    'higher_secondary' => $application->higher_secondary,
                    'school_level' => $schoolLevel,
                    'period' => $application->period,
                    'period2324' => $application->period2324,
                    'cadetails' => $application->cadetails,
                    'sm_details' => $smDetailsForForm,
                    'sanctions_date' => $application->sanctions_date instanceof \DateTimeInterface
                        ? $application->sanctions_date->format('Y-m-d')
                        : substr((string)$application->sanctions_date, 0, 10),
                    'outward_number' => $application->outward_number,
                    'court_order' => $application->court_order,
                    'court_order_petition_number' => $application->court_order_petition_number,
                    'court_order_date' => $application->court_order_date instanceof \DateTimeInterface
                        ? $application->court_order_date->format('Y-m-d')
                        : substr((string)$application->court_order_date, 0, 10),
                ],
                'vacancies' => $vacancies,
            ],
        ]);
    }

    public function updateAdvertisementDraft()
    {
        $this->Authorization->skipAuthorization();
        $this->request->allowMethod(['post', 'ajax']);

        $data = $this->request->getData();
        $applicationId = filter_var($data['edit_advertisement_id'] ?? null, FILTER_VALIDATE_INT);
        if ($applicationId === false || $applicationId < 1) {
            return $this->advertisementJsonResponse([
                'success' => false,
                'message' => 'A valid advertisement ID is required.',
            ], 400);
        }

        $identity = $this->request->getAttribute('identity');
        $sansthaCode = (string)$identity->Sanstha->code;
        $sansthaName = (string)$identity->Sanstha->name;
        $userId = (string)$this->user_id;
        $isMinoritySanstha = in_array((int)$identity->Sanstha->minority_sanstha, [2, 3], true);
        $postAdvertisementTable = $this->fetchTable('PostAdvertisement');
        $application = $postAdvertisementTable->find()
            ->where([
                'id' => $applicationId,
                'institution_code' => $sansthaCode,
            ])
            ->first();
        if ($application === null) {
            return $this->advertisementJsonResponse([
                'success' => false,
                'message' => 'Only your own draft advertisements can be edited.',
            ], 404);
        }
        $submissionKey = strtolower(trim((string)($data['submission_key'] ?? '')));
        $fingerprint = hash('sha256', json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
        if ((string)$application->status !== 'draft') {
            if (
                (string)$application->submission_key === $submissionKey &&
                hash_equals((string)$application->submission_fingerprint, $fingerprint)
            ) {
                return $this->advertisementJsonResponse(['success' => true, 'message' => 'Application forwarded successfully.']);
            }

            return $this->advertisementJsonResponse([
                'success' => false,
                'message' => 'Only draft advertisements can be edited.',
            ], 409);
        }

        $schoolLevelInput = $data['school_level'] ?? '';
        $schoolLevel = is_scalar($schoolLevelInput)
            ? $this->normalizeAdvertisementSchoolLevel((string)$schoolLevelInput)
            : null;
        $vacancies = $data['vacancies'] ?? null;
        $uploadTokens = $data['upload_tokens'] ?? null;
        $period = (string)($data['period'] ?? '');
        $period2324 = (string)($data['period2324'] ?? '');
        $caDetails = (string)($data['cadetails'] ?? '');
        $courtOrder = (string)($data['courtOrder'] ?? '0') === '1' ? 1 : 0;
        $sanctionsDate = $data['sanctions_date'] ?? null;
        $outwardNumber = trim((string)($data['outward_number'] ?? ''));
        $courtOrderPetitionNumber = trim((string)($data['courtOrderPetitionNumber'] ?? ''));
        $courtOrderDate = trim((string)($data['courtOrderDate'] ?? ''));

        if ($schoolLevel === null || !is_array($vacancies) || !$vacancies || !is_array($uploadTokens)) {
            return $this->advertisementJsonResponse([
                'success' => false,
                'message' => 'Complete the required advertisement fields and select at least one post.',
            ], 400);
        }
        if (!preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[1-8][0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/', $submissionKey)) {
            return $this->advertisementJsonResponse(['success' => false, 'message' => 'Invalid submission key. Refresh and try again.'], 400);
        }
        $duplicateSubmission = $postAdvertisementTable->find()
            ->where([
                'submission_key' => $submissionKey,
                'id !=' => $applicationId,
            ])
            ->first();
        if ($duplicateSubmission !== null) {
            return $this->advertisementJsonResponse(['success' => false, 'message' => 'This submission key is already in use. Refresh and try again.'], 409);
        }
        if (!$isMinoritySanstha && (
            !is_string($sanctionsDate) ||
            !preg_match('/^\d{4}-\d{2}-\d{2}$/D', $sanctionsDate) ||
            !checkdate((int)substr($sanctionsDate, 5, 2), (int)substr($sanctionsDate, 8, 2), (int)substr($sanctionsDate, 0, 4)) ||
            $outwardNumber === ''
        )) {
            return $this->advertisementJsonResponse(['success' => false, 'message' => 'Enter a valid sanctions date and outward number.'], 400);
        }
        if (!in_array($period, ['1', '2'], true) || !in_array($caDetails, ['1', '2'], true) ||
            ($period === '2' && !in_array($period2324, ['1', '2'], true))) {
            return $this->advertisementJsonResponse(['success' => false, 'message' => 'Complete the required application choices.'], 400);
        }

        $categoryOptions = ['SC', 'ST', 'OBC', 'VJNT', 'EWS', 'GENERAL', 'SEBC'];
        $grandOptions = \App\Model\Table\PostAdvertisementVacanciesTable::GRAND_OPTIONS;
        $reasonOptions = \App\Model\Table\PostAdvertisementVacanciesTable::VACANT_REASON_OPTIONS;
        $vacancyPayload = [];
        $vacancyIds = [];
        foreach ($vacancies as $vacancy) {
            if (!is_array($vacancy)) {
                return $this->advertisementJsonResponse(['success' => false, 'message' => 'Invalid vacancy selection.'], 400);
            }
            $vacancyId = filter_var($vacancy['vacancy_id'] ?? null, FILTER_VALIDATE_INT);
            $category = $vacancy['category'] ?? null;
            $grand = $vacancy['grand'] ?? null;
            $reason = $vacancy['vacant_reason'] ?? null;
            $categoryIsValid = $isMinoritySanstha
                ? ($category === '' || $category === null)
                : (is_string($category) && in_array($category, $categoryOptions, true));
            if (!$vacancyId || isset($vacancyIds[$vacancyId]) ||
                !$categoryIsValid ||
                !is_scalar($grand) || !array_key_exists((string)$grand, $grandOptions) ||
                !is_scalar($reason) || !array_key_exists((string)$reason, $reasonOptions)) {
                return $this->advertisementJsonResponse(['success' => false, 'message' => 'Invalid or duplicate vacancy selection.'], 400);
            }
            $vacancyIds[$vacancyId] = true;
            $vacancyPayload[] = [
                'vacancy_id' => (int)$vacancyId,
                'category' => $isMinoritySanstha ? '' : $category,
                'grand' => (int)$grand,
                'grand_text' => $grandOptions[(string)$grand],
                'vacant_reason' => $reasonOptions[(string)$reason],
            ];
        }
        $vacancyIds = array_keys($vacancyIds);

        $usedVacancy = $this->fetchTable('PostAdvertisementVacancies')->find()
            ->where(['post_id IN' => $vacancyIds, 'post_advertisement_id !=' => $applicationId])
            ->first();
        if ($usedVacancy !== null) {
            return $this->advertisementJsonResponse(['success' => false, 'message' => 'One or more selected vacancies are already part of another advertisement.'], 409);
        }

        $ddoVacancies = $this->fetchTable('DdoVacantMaster')->find()
            ->where(['id IN' => $vacancyIds])
            ->all()
            ->toArray();
        if (count($ddoVacancies) !== count($vacancyIds)) {
            return $this->advertisementJsonResponse(['success' => false, 'message' => 'One or more selected vacancies are no longer available.'], 409);
        }
        $ddoById = [];
        $udiseCodes = [];
        foreach ($ddoVacancies as $vacancy) {
            $ddoById[(int)$vacancy->id] = $vacancy;
            $udiseCodes[trim((string)$vacancy->school_udise_code)] = true;
            $requiredPrefix = [
                'primary' => 'P',
                'secondary' => 'S',
                'higher_secondary' => 'HS',
            ][$schoolLevel];
            if (strtoupper(trim((string)$vacancy->prefix)) !== $requiredPrefix) {
                return $this->advertisementJsonResponse(['success' => false, 'message' => 'Selected vacancies must belong to the same school level.'], 400);
            }
        }
        $schools = $this->fetchTable('Schools')->find()
            ->where(['udise_code IN' => array_keys($udiseCodes), 'sanstha_code' => $sansthaCode])
            ->all()
            ->toArray();
        $schoolByUdise = [];
        foreach ($schools as $school) {
            $schoolByUdise[trim((string)$school->udise_code)] = $school;
        }
        $selectedUdise = [];
        foreach ($ddoById as $vacancy) {
            $udise = trim((string)$vacancy->school_udise_code);
            if (!isset($schoolByUdise[$udise])) {
                return $this->advertisementJsonResponse(['success' => false, 'message' => 'A selected vacancy does not belong to this Sanstha.'], 403);
            }
            $selectedUdise[$udise] = true;
        }

        $smChoices = $data['smdetails'] ?? null;
        if (!is_array($smChoices)) {
            return $this->advertisementJsonResponse(['success' => false, 'message' => 'Select an answer for every selected school.'], 400);
        }
        foreach ($selectedUdise as $udise => $_) {
            if (!isset($smChoices[$udise]) || !in_array((string)$smChoices[$udise], ['1', '2'], true)) {
                return $this->advertisementJsonResponse(['success' => false, 'message' => 'Select an answer for every selected school.'], 400);
            }
        }
        foreach ($smChoices as $udise => $choice) {
            if (!isset($selectedUdise[(string)$udise]) || !in_array((string)$choice, ['1', '2'], true)) {
                return $this->advertisementJsonResponse(['success' => false, 'message' => 'Invalid school details selection.'], 400);
            }
        }

        $expectedUploads = [
            'resolutionFile:' => ['document_type' => 'resolutionFile', 'udise_code' => null],
            'CADetailsFile:' => ['document_type' => 'CADetailsFile', 'udise_code' => null],
        ];
        if (!$isMinoritySanstha) {
            $expectedUploads['advApprovelFile:'] = ['document_type' => 'advApprovelFile', 'udise_code' => null];
        }
        if ($courtOrder === 1) {
            $expectedUploads['courtOrderFile:'] = ['document_type' => 'courtOrderFile', 'udise_code' => null];
        }
        if ($period === '1') {
            $expectedUploads['periodFile:'] = ['document_type' => 'periodFile', 'udise_code' => null];
        } elseif ($period2324 === '1') {
            $expectedUploads['period2324File:'] = ['document_type' => 'period2324File', 'udise_code' => null];
        }
        foreach (array_keys($selectedUdise) as $udise) {
            $expectedUploads['sanch_manyata:' . $udise] = ['document_type' => 'sanch_manyata', 'udise_code' => $udise];
            if ((string)$smChoices[$udise] === '2') {
                $expectedUploads['smDetailsFile:' . $udise] = ['document_type' => 'smDetailsFile', 'udise_code' => $udise];
            }
        }
        $flatTokens = [];
        foreach ($uploadTokens as $documentType => $value) {
            if (in_array($documentType, ['sanch_manyata', 'smDetailsFile'], true) && is_array($value)) {
                foreach ($value as $udise => $token) {
                    $flatTokens[$documentType . ':' . trim((string)$udise)] = $token;
                }
            } elseif (in_array($documentType, ['advApprovelFile', 'resolutionFile', 'CADetailsFile', 'periodFile', 'period2324File', 'courtOrderFile'], true)) {
                $flatTokens[$documentType . ':'] = $value;
            } else {
                return $this->advertisementJsonResponse(['success' => false, 'message' => 'Invalid document upload tokens.'], 400);
            }
        }
        if (count($flatTokens) !== count($expectedUploads)) {
            return $this->advertisementJsonResponse(['success' => false, 'message' => 'Upload all required PDFs before submitting.'], 400);
        }
        $tokenValues = [];
        foreach ($expectedUploads as $key => &$expected) {
            $token = $flatTokens[$key] ?? null;
            if (!is_string($token) || !preg_match('/^[0-9a-f]{64}$/', $token)) {
                return $this->advertisementJsonResponse(['success' => false, 'message' => 'A required PDF upload is missing.'], 400);
            }
            $expected['token'] = $token;
            $tokenValues[] = $token;
        }
        unset($expected);
        if (count(array_unique($tokenValues)) !== count($tokenValues)) {
            return $this->advertisementJsonResponse(['success' => false, 'message' => 'The same PDF cannot be used for multiple documents.'], 400);
        }

        $uploadTokensTable = $this->fetchTable('PostAdvertisementUploadTokens');
        try {
            ConnectionManager::get('default')->transactional(function () use (
                $applicationId,
                $sansthaCode,
                $sansthaName,
                $userId,
                $schoolLevel,
                $vacancyPayload,
                $ddoById,
                $schoolByUdise,
                $selectedUdise,
                $smChoices,
                $period,
                $period2324,
                $caDetails,
                $courtOrder,
                $courtOrderPetitionNumber,
                $courtOrderDate,
                $sanctionsDate,
                $outwardNumber,
                $submissionKey,
                $fingerprint,
                $expectedUploads,
                $tokenValues,
                $uploadTokensTable,
                $postAdvertisementTable
            ) {
                $lockedApplication = $postAdvertisementTable->find()
                    ->where(['id' => $applicationId, 'institution_code' => $sansthaCode, 'status' => 'draft'])
                    ->epilog('FOR UPDATE')
                    ->first();
                if ($lockedApplication === null) {
                    throw new \DomainException('This draft is no longer editable.');
                }

                $tokenRows = $uploadTokensTable->find()->where(['token IN' => $tokenValues])->epilog('FOR UPDATE')->all()->toArray();
                if (count($tokenRows) !== count($expectedUploads)) {
                    throw new \DomainException('One or more PDF upload tokens are invalid or expired.');
                }
                $rowsByToken = [];
                foreach ($tokenRows as $tokenRow) {
                    $rowsByToken[trim((string)$tokenRow->token)] = $tokenRow;
                }
                $fileKeys = [];
                foreach ($expectedUploads as $key => $expected) {
                    $row = $rowsByToken[$expected['token']] ?? null;
                    if ($row === null) {
                        Log::warning('Draft advertisement upload token row was not found for application ID ' . $applicationId . '.');
                        throw new \DomainException('A PDF upload token is invalid, expired, or for a different document.');
                    }

                    $rowUdiseCode = $row->udise_code === null ? null : trim((string)$row->udise_code);
                    $expectedUdiseCode = $expected['udise_code'] === null
                        ? null
                        : trim((string)$expected['udise_code']);
                    $expiresAt = $row->expires_at;
                    if (!$expiresAt instanceof \DateTimeInterface) {
                        $expiresAt = FrozenTime::parse((string)$expiresAt);
                    }
                    $mismatches = [];
                    if (trim((string)$row->user_id) !== trim($userId)) {
                        $mismatches[] = 'owner';
                    }
                    if (trim((string)$row->sanstha_code) !== trim($sansthaCode)) {
                        $mismatches[] = 'institution';
                    }
                    if (trim((string)$row->status) !== 'uploaded') {
                        $mismatches[] = 'status';
                    }
                    if ($expiresAt <= FrozenTime::now()) {
                        $mismatches[] = 'expired';
                    }
                    if (trim((string)$row->document_type) !== $expected['document_type']) {
                        $mismatches[] = 'document type';
                    }
                    if ($rowUdiseCode !== $expectedUdiseCode) {
                        $mismatches[] = 'school';
                    }
                    if ($mismatches !== []) {
                        Log::warning(
                            'Draft advertisement upload token validation failed (' .
                            implode(', ', $mismatches) . ') for application ID ' . $applicationId . '.'
                        );
                        throw new \DomainException('A PDF upload token is invalid, expired, or for a different document.');
                    }
                    $fileKeys[$key] = (string)$row->storage_key;
                }

                $smDetails = [];
                $sanchManyata = [];
                foreach (array_keys($selectedUdise) as $udise) {
                    $sanchManyata[$udise] = $fileKeys['sanch_manyata:' . $udise];
                    $smDetails[$udise] = [
                        'smdetails' => (string)$smChoices[$udise],
                        'file' => (string)$smChoices[$udise] === '2' ? $fileKeys['smDetailsFile:' . $udise] : null,
                    ];
                }
                $postData = [
                    'institution_name' => $sansthaName,
                    'status' => 'pending',
                    'is_primary' => $schoolLevel === 'primary' ? 1 : 0,
                    'secondary' => $schoolLevel === 'secondary' ? 1 : 0,
                    'higher_secondary' => $schoolLevel === 'higher_secondary' ? 1 : 0,
                    'approval_letter' => $fileKeys['advApprovelFile:'] ?? null,
                    'resolutionfile' => $fileKeys['resolutionFile:'],
                    'cadetails' => $caDetails,
                    'cadetails_file' => $fileKeys['CADetailsFile:'],
                    'period' => $period,
                    'period_file' => $period === '1' ? $fileKeys['periodFile:'] : null,
                    'period2324' => $period === '2' ? $period2324 : null,
                    'period2324_file' => $period === '2' && $period2324 === '1' ? $fileKeys['period2324File:'] : null,
                    'sanch_manyata' => json_encode($sanchManyata, JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR),
                    'sm_details' => json_encode($smDetails, JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR),
                    'submission_key' => $submissionKey,
                    'submission_fingerprint' => $fingerprint,
                    'sanctions_date' => $sanctionsDate,
                    'outward_number' => $outwardNumber,
                    'court_order' => $courtOrder,
                    'court_order_petition_number' => $courtOrder === 1 ? $courtOrderPetitionNumber : null,
                    'court_order_date' => $courtOrder === 1 ? $courtOrderDate : null,
                    'court_order_file' => $courtOrder === 1 ? $fileKeys['courtOrderFile:'] : null,
                ];
                $updatedApplication = $postAdvertisementTable->patchEntity($lockedApplication, $postData);
                if (!$postAdvertisementTable->save($updatedApplication)) {
                    throw new \RuntimeException('Unable to update the draft advertisement.');
                }
                if ($postAdvertisementTable->updateAll(
                    [
                        'is_primary' => $schoolLevel === 'primary' ? 1 : 0,
                        'secondary' => $schoolLevel === 'secondary' ? 1 : 0,
                        'higher_secondary' => $schoolLevel === 'higher_secondary' ? 1 : 0,
                        'court_order' => $courtOrder,
                        'court_order_petition_number' => $courtOrder === 1 ? $courtOrderPetitionNumber : null,
                        'court_order_date' => $courtOrder === 1 ? $courtOrderDate : null,
                        'court_order_file' => $courtOrder === 1 ? $fileKeys['courtOrderFile:'] : null,
                    ],
                    ['id' => $applicationId]
                ) < 1) {
                    throw new \RuntimeException('Unable to save draft advertisement details.');
                }

                $vacancyTable = $this->fetchTable('PostAdvertisementVacancies');
                $vacancyTable->deleteAll(['post_advertisement_id' => $applicationId]);
                foreach ($vacancyPayload as $vacancyInput) {
                    $vacancy = $ddoById[$vacancyInput['vacancy_id']];
                    $udise = trim((string)$vacancy->school_udise_code);
                    $school = $schoolByUdise[$udise];
                    $vacancyEntity = $vacancyTable->newEntity([
                        'post_advertisement_id' => $applicationId,
                        'school_udise_code' => $udise,
                        'school_name' => $school->school_name,
                        'post_id' => $vacancyInput['vacancy_id'],
                        'post_code' => $vacancy->post_id,
                        'post_name' => $vacancy->post_name,
                        'prefix' => $vacancy->prefix,
                        'highest_class' => $school->highest_class,
                        'pay_scale' => $vacancy->pay_scale,
                        'category' => $vacancyInput['category'],
                        'grand' => $vacancyInput['grand'],
                        'grand_text' => $vacancyInput['grand_text'],
                        'vacant_reason' => $vacancyInput['vacant_reason'],
                    ]);
                    if (!$vacancyTable->save($vacancyEntity)) {
                        throw new \RuntimeException('Unable to update a selected advertisement post.');
                    }
                }
                if (!$this->createAdvertisementAudit(
                    $applicationId,
                    $this->user_id ? (int)$this->user_id : null,
                    'submitted',
                    'draft',
                    'pending',
                    'Draft advertisement submitted',
                    1
                )) {
                    throw new \RuntimeException('Unable to save the advertisement audit entry.');
                }
                $consumedCount = $uploadTokensTable->updateAll(
                    [
                        'status' => 'consumed',
                        'consumed_at' => FrozenTime::now(),
                        'post_advertisement_id' => (string)$applicationId,
                    ],
                    ['token IN' => $tokenValues, 'status' => 'uploaded']
                );
                if ($consumedCount !== count($tokenValues)) {
                    throw new \DomainException('A PDF token was consumed by another submission. Please retry.');
                }
            });
        } catch (\DomainException $exception) {
            $latestApplication = $postAdvertisementTable->find()
                ->where(['id' => $applicationId, 'institution_code' => $sansthaCode])
                ->first();
            if (
                $latestApplication !== null &&
                (string)$latestApplication->status !== 'draft' &&
                (string)$latestApplication->submission_key === $submissionKey &&
                hash_equals((string)$latestApplication->submission_fingerprint, $fingerprint)
            ) {
                return $this->advertisementJsonResponse(['success' => true, 'message' => 'Application forwarded successfully']);
            }

            $message = $exception->getMessage();
            $response = ['success' => false, 'message' => $message];
            if (strpos($message, 'PDF') !== false || strpos($message, 'PDF token') !== false) {
                $response['code'] = 'UPLOAD_TOKENS_STALE';
            }

            return $this->advertisementJsonResponse($response, 409);
        } catch (\Throwable $exception) {
            Log::error('Draft advertisement update failed: ' . $exception->getMessage());
            return $this->advertisementJsonResponse(['success' => false, 'message' => 'Unable to update draft advertisement. Please retry.'], 500);
        }

        return $this->advertisementJsonResponse([
            'success' => true,
            'message' => 'Application forwarded successfully',
        ]);
    }

    private function normalizeAdvertisementSchoolLevel(string $schoolLevel): ?string
    {
        $schoolLevel = strtoupper(trim($schoolLevel));

        return [
            'P' => 'primary',
            'PRIMARY' => 'primary',
            'S' => 'secondary',
            'SECONDARY' => 'secondary',
            'HS' => 'higher_secondary',
            'HIGHER_SECONDARY' => 'higher_secondary',
        ][$schoolLevel] ?? null;
    }

    private function advertisementJsonResponse(array $body, int $status = 200): Response
    {
        return $this->response
            ->withType('application/json')
            ->withStatus($status)
            ->withStringBody(json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }

    private function createAdvertisementAudit(
        int $postAdvertisementId,
        ?int $userId,
        string $action,
        ?string $previousStatus,
        ?string $newStatus,
        ?string $remarks = null,
        ?int $version = null
    ): bool {
        $auditTable = $this->fetchTable('PostAdvertisementAuditLogs');
        $request = $this->getRequest();
        $audit = $auditTable->newEntity([
            'post_advertisement_id' => $postAdvertisementId,
            'user_id' => $userId,
            'user_name' => $this->username,
            'action' => $action,
            'previous_status' => $previousStatus,
            'new_status' => $newStatus,
            'remarks' => $remarks,
            'ip_address' => $request->clientIp(),
            'user_agent' => $request->getHeaderLine('User-Agent'),
            'version' => $version,
            'metadata' => null,
        ]);

        return (bool)$auditTable->save($audit);
    }
}
