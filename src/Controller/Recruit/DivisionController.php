<?php

namespace App\Controller\Recruit;

use App\Controller\AppController;
use Cake\Datasource\ConnectionManager;
use Cake\ORM\TableRegistry;
use Cake\Http\Client;
use Cake\Http\Exception\BadRequestException;
use Cake\Http\Response;
use Cake\I18n\FrozenTime;
use Cake\Log\Log;
use DateTime;
use stdClass;
use Cake\Routing\Router;
use Cake\Core\Configure;
use Laminas\Diactoros\UploadedFile;
use App\Service\EsdlStorageService;



//App\Controller\stdClass


class DivisionController extends AppController
{
    private $user_id;
    private $username;
    private $UD;
    private $did;
    private $dcode;
    private $statuses;
    
    public function initialize(): void
    {
        parent::initialize();
        //$this->loadComponent('RequestHandler');

    }

    public function beforeFilter(\Cake\Event\EventInterface $event)
    {
        parent::beforeFilter($event);

       
        $this->FormProtection->setConfig('unlockedActions', 
        [
            'processIndividualApprovalOrder',
            'ng2gApproveTransfer','ng2gRejectTransfer',
            'users','editUser','staffSeniorityList',
            'advertisementVacancyAjax',
            'advertisementList',
            'staffOnboardApprove',
            'staffOnboardRejectPrepare',
            'addShalarthEmployeeRecord',
            'staffOnboardReject',
            'staffOnboardForward',
            'headerUpload',
            'headerDelete',
            'staffOnboardGenrateFile',
            'advertisementPostApprovel',
            'advertisementRejectPrepare',
            'advertisementPostApprovelDYD',
            'advertisementGenrateFile',
            'shalarthStaffList',
            'staffOnboardShalarthForward',
            'secondaryStaffList',
            'shalarthHigherStaffList',
            'staffOnboardReturnPrepare',
            'staffOnboardReturn',
            'advertisementReturnPrepare',
        ]);

        $user = $this->request->getAttribute('identity');
        if (!$user) {
            $this->Flash->error('Please log in with your authorized credentials to continue.');
            return $this->redirect(['controller' => 'Recruit', 'action' => 'login']);
        }
        
        $sessionUser = $this->request->getSession()->read('Auth.User');
       
        if (!$sessionUser) {
            $this->Flash->error('Please log in with your authorized credentials to continue.');
            return $this->redirect(['controller' => 'Recruit', 'action' => 'login']);
        }

        $role = $user->getOriginalData()->role ?? null;

       
        if ($role !== 'division') {
            $this->Flash->error('Access denied.');
            return $this->redirect(['controller' => 'Recruit', 'action' => 'login']);
        }

        $this->user_id = $this->request->getSession()->read('Auth.User.id');
        $this->username = $this->request->getSession()->read('Auth.User.username');

        $hasActiveHeaderFile = $this->fetchTable('HeaderFiles')->find()
            ->where([
                'user_id' => (int)$this->user_id,
                'is_active' => true,
            ])
            ->select(['id'])
            ->first() !== null;
        $this->set('hasActiveHeaderFile', $hasActiveHeaderFile);
     

        $user = $this->request->getSession()->read('Auth.User');
        $division = $this->request->getSession()->read('Auth.Division');
        $this->did =  $division->id;
        $this->dcode =  $division->code;

         $this->statuses = [
                        'dyd_desk_pending',
                        //'eo_desk_pending',
                        //'dy_director_desk_pending'
                    ];

                    

        /*echo "<pre>";
        print_r( $division);
        exit;*/
        $this->set('user', $user);
        $this->set('division', $division);
       
        $event->setResult(false); // Correct way to set a result or stop the flow
    	return; // Do not return a value
    }

    
    public function users()
    {
        $this->Authorization->skipAuthorization();
        $this->viewBuilder()->setLayout('division');
        $userspre = substr($this->username, 0, 6);
        $userLists = [
                        $userspre.'CLRP',
                        $userspre.'DEIP',
                        $userspre.'CLRS',
                        $userspre.'DEIS',
                        $userspre.'CLRH',
                        $userspre.'ADIH',
                        $userspre.'ADH'
                    ];


        $usersTable = TableRegistry::getTableLocator()->get('Users');

        $users = $usersTable
                        ->find()
                        ->select(['id', 'username', 'full_name', 'mobile', 'email'])
                        ->where(['username IN' => $userLists])->order('id')->all();

         
        $this->set('users', $users);

     
    }

    public function editUser()
    {
        
        $this->request->allowMethod(['post', 'put']);

        $usersTable = TableRegistry::getTableLocator()->get('Users');

        $userId = $this->request->getData('user_id');
        $mobile = $this->request->getData('mobile');
        $email  = $this->request->getData('email');

        $responseData = ['status' => 'error', 'message' => 'An unknown error occurred.'];

        if (empty($userId)) {
            $responseData = ['status' => 'error', 'message' => 'Missing User ID target.'];
        } else {
            try {
                // 3. Find the specific user profile
                $user = $usersTable->get($userId);

                // 4. Safely patch only the explicit allowed properties
                $user = $usersTable->patchEntity($user, [
                    'mobile' => $mobile,
                    'email' => $email
                ]);

                // 5. Save the updated entity data to MySQL
                if ($usersTable->save($user)) {
                    $responseData = [
                        'status' => 'success',
                        'message' => 'User records updated successfully!',
                        'data' => [
                            'id' => $user->id,
                            'mobile' => $user->mobile,
                            'email' => $user->email
                        ]
                    ];
                } else {
                    // Collect model validation rule errors if save fails
                    $responseData = [
                        'status' => 'error',
                        'message' => 'Validation processing failed.',
                        'errors' => $user->getErrors() 
                    ];
                }

            } catch (RecordNotFoundException $e) {
                $responseData = ['status' => 'error', 'message' => 'User record does not exist in database.'];
            }
        }

        // 6. Output clean JSON stream directly back to jQuery
        return $this->response
            ->withType('application/json')
            ->withStringBody(json_encode($responseData));
    }
    public function dashboard()
    {                
        $this->Authorization->skipAuthorization();
        $this->viewBuilder()->setLayout('recruit/division');

      
       $postAdvertisementTable = $this->fetchTable('PostAdvertisement');

       $districtTable = $this->fetchTable('Districts');

        // Get all district codes under the logged-in region
        $regiondistricts = $districtTable->find()
            ->select(['code'])
            ->where([
                'region_id' => $this->did
            ]);

        $advertisementStatusCounts = [
            'total' => 0,
            'pending' => 0,
            'approved' => 0,
            'rejected' => 0,
            'resubmission' => 0
        ];

       // Get advertisement status counts for all region districts
    $advertisementStatusRows = $postAdvertisementTable->find()
        ->select([
            'status' => 'PostAdvertisement.status',
            'count' => $postAdvertisementTable->find()
                ->func()
                ->count('PostAdvertisement.id')
        ])
        ->innerJoin(
            ['Sansthas' => 'sansthas'],
            'Sansthas.code = PostAdvertisement.institution_code'
        )
        ->where([
            'Sansthas.district_code IN' => $regiondistricts,
            'PostAdvertisement.is_direct_approved' => 0
        ])
        ->group([
            'PostAdvertisement.status'
        ])
        ->all();

    // Calculate status-wise counts
    foreach ($advertisementStatusRows as $statusRow) {

        $count = (int)$statusRow->count;

        $advertisementStatusCounts['total'] += $count;

        if ($statusRow->status === 'pending') {

            $advertisementStatusCounts['pending'] = $count;

        } elseif ($statusRow->status === 'approved_dyd') {

            $advertisementStatusCounts['approved'] = $count;

        } elseif ($statusRow->status === 'rejected') {

            $advertisementStatusCounts['rejected'] = $count;

        } elseif (in_array(
            $statusRow->status,
            ['send_back_correction', 'resubmission_required'],
            true
        )) {

            $advertisementStatusCounts['resubmission'] += $count;
        }
    }

    $this->set('advertisementStatusCounts', $advertisementStatusCounts);
        
    }

    
    public function pendingIndividualApproval()
    {
        $this->Authorization->skipAuthorization();
        $this->viewBuilder()->setLayout('division');

        $acYear = "2025-26";

        $storage = new EsdlStorageService();
       
        /*
        
        $fileName = $storage->signedUrl('prod/staff/transfer_orders/707/1774861578_ipro.pdf');
        exit;*/


        $postWorkingTable = $this->fetchTable('PostWorking');

        $ng2g = $postWorkingTable->find()
            ->select([
                'PostWorking.post_type',
                'PostWorking.unaided_vaiyaktik_manyata',
                'PostWorking.post_id',
                'post_name' => 'p.name',
                'PostWorking.aid_id',
                'aid_name'  => 'am.name',
                'school_name' => 'Schools.school_name',

                // New fields from staff_ng2g_transfers
                'transfer_id' => 'snt.id',
                'status' => 'snt.status',
                'personal_recognition_number' => 'snt.personal_recognition_number',
                'personal_recognition_date' => 'snt.personal_recognition_date',
                'personal_recognition_file' => 'snt.personal_recognition_file'
            ])
            ->enableAutoFields(true)

            ->innerJoin(
                ['Schools' => 'schools'],
                'Schools.udise_code = PostWorking.udise_code'
            )
            ->leftJoin(
                ['am' => 'aid_master'],
                ['am.id = PostWorking.aid_id']
            )
            ->leftJoin(
                ['p' => 'posts'],
                [
                    'p.code = PostWorking.post_id',
                    'p.staff_type = PostWorking.post_type'
                ]
            )
            ->leftJoin(
                ['snt' => 'staff_ng2g_transfers'],
                ['snt.post_working_id = PostWorking.id']
            )
            ->where([
                'snt.status' => 'individual_order_eo_pending',
                'snt.fwd_to' => 1,
                'snt.fwd_to_target' => (int) $this->dcode,
                'PostWorking.ac_year' => $acYear,
                'PostWorking.aid_id IN' => [2,3,4,5,6]
            ])

            ->order([
                'PostWorking.date_of_joining' => 'ASC'
            ])
            ->all();

        foreach ($ng2g as $row) {

            if (!empty($row->personal_recognition_file)) {
                 $row->personal_recognition_file = $storage->signedUrl(
                    $row->personal_recognition_file
                );
            }
        }
       /*echo "<pre>";
       print_r($ng2g);
       exit;*/
        $this->set('ng2g', $ng2g);

    }

    public function processIndividualApprovalOrder()
    {
       
        //$this->request->allowMethod(['post', 'ajax']);
        $data = $this->request->getData();
       
      

        $files = $this->request->getUploadedFiles();

        $connection = ConnectionManager::get('default');
        $connection->begin();

        try {
            /* ===============================
            * 1. SAVE STAFF TRANSFER (TEXT)
            * =============================== */
           
            $staffTransferTable = TableRegistry::getTableLocator()->get('StaffTransfers');
            if (!empty($data['app_id'])) {
                //$transfer = $staffTransferTable->get(['post_working_id' => $data['app_id']]);
                $transfer = $staffTransferTable->find()->where(['post_working_id' => $data['app_id']])->first();
               
            } else {
                return $this->response
                    ->withType('application/json')
                    ->withStringBody(json_encode([
                        'success' => false,
                        'message' => 'Unable to save staff transfer'
                    ]));
            }

            if(isset($data['im_outward_fwd_np']) && $data['im_outward_fwd_np'] == 1){
                $status = 'individual_order_np_pending';
            }else{
                if($data['im_outward_match'] == 1){
                    $status = 'sanstha_application_pending';
                }else{
                    $status = 'individual_order_rejected_by_dyd';
                }
            }
           
            $staffData = [
                'status'            => $status,
               // 'im_outward_match_eo_np_fwd_status'  => $data['im_outward_fwd_np'] ?? null, 
                'im_outward_match_eo_status'  => $data['im_outward_match'] ?? null, 
                'im_outward_match_eo_remark'  => $data['im_outward_matchremark'] ?? null,
                'im_outward_match_eo_user_id' => $this->user_id,
                'im_outward_match_eo_date'  => time()
            ];
            
            $transfer = $staffTransferTable->patchEntity($transfer, $staffData);

            if (!$staffTransferTable->save($transfer)) {
                $ng2g_id= $transfer->id;
                $stTime = time();
                $ng2gApplicationLogsTable = $this->fetchTable('Ng2gApplicationLogs');
                $logData = [
                    'ng2g_id'      => $ng2g_id,
                    'transaction_id' => $stTime,
                    'app_stage'    => $app_stage,
                    'stage_remark' => $data['im_outward_matchremark'] ?? null,
                    'created_by'   => $this->user_id,
                    'created_at'   => $stTime
                ];
                $log = $ng2gApplicationLogsTable->newEntity($logData);
                if ($ng2gApplicationLogsTable->save($log)){     
                    return $this->response
                        ->withType('application/json')
                        ->withStringBody(json_encode([
                            'success' => false,
                            'message' => 'Unable to save staff transfer'
                        ]));
                }
            }

            

            $connection->commit();

            /* ===============================
            * 4. JSON Response
            * =============================== */
            return $this->response
                ->withType('application/json')
                ->withStringBody(json_encode([
                    'success' => true,
                    'id' => $transfer->id,
                    'message' => 'Transfer details saved successfully'
                ]));

           

        } catch (\Throwable $e) {
            $connection->rollback();

            return $this->response
                ->withStatus(422)
                ->withType('application/json')
                ->withStringBody(json_encode([
                    'status' => false,
                    'error' => $e->getMessage()
                ]));
        }
    }

    public function ng2gTransfer()
    {
        $this->Authorization->skipAuthorization();
        $this->viewBuilder()->setLayout('division');
    
        $staffTransfersTable = TableRegistry::getTableLocator()->get('StaffTransfers');
        

        $ng2g = $staffTransfersTable->find()
                ->select([
                            'district' => 'Districts.name',
                            'block' => 'Blocks.name',
                            'cluster' => 'Clusters.name',
                            'StaffTransfers.id', 
                            'StaffTransfers.staff_id', 
                            'StaffTransfers.employee_name', 
                            'StaffTransfers.designation',
                            'institution_name', 
                            'StaffTransfers.school_name', 
                            'StaffTransfers.created_at',  // newly added
                            'StaffTransfers.school_name_at_transfer', 
                            'StaffTransfers.staff_type_name', 
                            'StaffTransfers.aid_name',
                            'StaffTransfers.status',
                            'StaffTransfers.stage1_fwd_to_target'
                            ])
                 ->join([
                    'Schools' => [
                        'table' => 'schools',
                        'type' => 'INNER',
                        'conditions' => 'StaffTransfers.udise_number = Schools.udise_code'
                    ],
                    'Clusters' => [
                        'table' => 'clusters',
                        'type' => 'INNER',
                        'conditions' => 'Clusters.code = Schools.cluster_code'
                    ],
                    'Blocks' => [
                        'table' => 'blocks',
                        'type' => 'INNER',
                        'conditions' => 'Blocks.code = Clusters.block_code::int'
                    ],
                    'Districts' => [
                        'table' => 'districts',
                        'type' => 'INNER',
                        'conditions' => 'Districts.code = Blocks.district_code::int'
                    ]
                    
                ])     
                ->where([
                    'StaffTransfers.status IN' => $this->statuses,
                    //'StaffTransfers.stage1_fwd_to' => 4,
                   // 'StaffTransfers.stage1_fwd_to_target' => (int) $this->dcode
                ])
                ->orderBy([
                    'StaffTransfers.id' => 'ASC'
                ])
                
            ->all();
       /* echo "<pre>";
        print_r($this->statuses);
        print_r($ng2g);
        exit;*/
        $this->set('ng2g', $ng2g);
    }

    public function ng2gTransferPriSec()
    {
        $this->Authorization->skipAuthorization();
        $this->viewBuilder()->setLayout('division');
    
        $staffTransfersTable = TableRegistry::getTableLocator()->get('StaffTransfers');
        

        $ng2g = $staffTransfersTable->find()
                ->select([
                            'district' => 'Districts.name',
                            'block' => 'Blocks.name',
                            'cluster' => 'Clusters.name',
                            'StaffTransfers.id', 
                            'StaffTransfers.staff_id', 
                            'StaffTransfers.employee_name', 
                            'StaffTransfers.designation',
                            'institution_name', 
                            'StaffTransfers.school_name', 
                            'StaffTransfers.school_name_at_transfer', 
                            'StaffTransfers.staff_type_name', 
                            'StaffTransfers.aid_name',
                            'StaffTransfers.status',
                            'StaffTransfers.stage1_fwd_to_target'
                            ])
                 ->join([
                    'Schools' => [
                        'table' => 'schools',
                        'type' => 'INNER',
                        'conditions' => 'StaffTransfers.udise_number = Schools.udise_code'
                    ],
                    'Clusters' => [
                        'table' => 'clusters',
                        'type' => 'INNER',
                        'conditions' => 'Clusters.code = Schools.cluster_code'
                    ],
                    'Blocks' => [
                        'table' => 'blocks',
                        'type' => 'INNER',
                        'conditions' => 'Blocks.code = Clusters.block_code::int'
                    ],
                    'Districts' => [
                        'table' => 'districts',
                        'type' => 'INNER',
                        'conditions' => 'Districts.code = Blocks.district_code::int'
                    ],
                    'Regions' => [
                        'table' => 'regions',
                        'type' => 'INNER',
                        'conditions' => 'Regions.id = Districts.region_id::int' 
                    ]
                    
                ])     
                ->where([
                    'StaffTransfers.status' => 'dyd_desk_pending',
                    'StaffTransfers.stage1_fwd_to IN' => [1,2],
                    //'StaffTransfers.stage1_fwd_to_target' => (int) $this->dcode
                    'Regions.code' => (int)$this->dcode
                    
                ])
                ->orderBy([
                    'StaffTransfers.id' => 'ASC'
                ])
                
            ->all();
        /*echo "<pre>";
        echo "<hr>". $this->dcode;
        echo count($ng2g);
        print_r($ng2g);
        exit;*/
        $this->set('ng2g', $ng2g);

        

    }
    
    public function ng2gApproveTransfer()
    {
        $this->Authorization->skipAuthorization();
        $this->request->allowMethod(['post', 'ajax']);
        $data = $this->request->getData();
        
        /*echo "<pre>";
       
        print_r( $data);
        exit;*/
        $files = $this->request->getUploadedFiles();

        $connection = ConnectionManager::get('default');
        $connection->begin();

        try {
           
           
            $staffTransferTable = TableRegistry::getTableLocator()->get('StaffTransfers');
            
            if (!empty($data['ng2g_id'])) {
                $transfer = $staffTransferTable->get($data['ng2g_id']);
            }else{
                return $this->response
                            ->withType('application/json')
                            ->withStringBody(json_encode([
                                'success' => false,
                                'message' => 'Invalid Application'
                            ]));
            }

            if($transfer->id < 1){
                return $this->response
                            ->withType('application/json')
                            ->withStringBody(json_encode([
                                'success' => false,
                                'message' => 'Invalid Application'
                            ]));
            }
            
            //$status = 'secondary_superintendent_desk_pending';
            $status = 'higher_secondary_dy_director_desk_pending';

            if($transfer->stage1_fwd_to == 1){
                $status= 'primary_dy_director_desk_pending';
            }else if($transfer->stage1_fwd_to == 2){
                $status= 'secondary_dy_director_desk_pending';
            }


            //'pending'::staff_update_statuses_enum
            $staffData = [               
                'status'            => $status, 
                'dyd_remark'        => $data['app_remark'] ?? null,
                'dyd_replied_by' => $this->user_id,
                'dyd_replied_at'  =>  time()           

            ];
            $config = Configure::read('ESDL');
            //staff/<staff_id>/transfers
            //staff/<staff_id>/docs
            $bucketPath = $config['mode'].'/staff/transfers/'.$transfer->id;

           

            if (!empty($data['app_doc']) && $data['app_doc']->getError() === UPLOAD_ERR_OK) {

                $file = $data['app_doc'];
                
                if ($file->getClientMediaType() !== 'application/pdf') {
                    return $this->response
                        ->withType('application/json')
                        ->withStringBody(json_encode([
                            'success' => false,
                            'message' => 'Must be a PDF File'
                        ]));
                }

                if ($file->getSize() > (2 * 1024 * 1024)) {
                    return $this->response
                        ->withType('application/json')
                        ->withStringBody(json_encode([
                            'success' => false,
                            'message' => 'Exceeds 2MB limit File'
                        ]));
                }

                if (!$file || $file->getError() !== UPLOAD_ERR_OK) {
                    return $this->response
                        ->withType('application/json')
                        ->withStringBody(json_encode([
                            'success' => false,
                            'message' => 'Invalid File'
                        ]));
                    //$this->Flash->error('Invalid file');
                }


                // Get temp path safely
                $tmpPath = $file->getStream()->getMetadata('uri');

                // Extract extension (safe)
                $extension = pathinfo($file->getClientFilename(), PATHINFO_EXTENSION);

                // New filename
                $newFileName = 'dyd_replied_file.' . $extension;

                // Create NEW UploadedFile object
                $renamedFile = new UploadedFile(
                    $tmpPath,
                    $file->getSize(),
                    $file->getError(),
                    $newFileName,
                    $file->getClientMediaType()
                );

                $storage = new EsdlStorageService();
                $fileName = $storage->upload($renamedFile, $bucketPath);

                $staffData['dyd_replied_file'] = $fileName;
            } 
    
            
            $transfer = $staffTransferTable->patchEntity($transfer, $staffData);

            if ($transfer->hasErrors()) {
                return $this->response
                    ->withType('application/json')
                    ->withStringBody(json_encode([
                        'success' => false,
                        'message' => 'Unable to upload file'
                    ]));
            }

            if (!$staffTransferTable->save($transfer)) {
                return $this->response
                    ->withType('application/json')
                    ->withStringBody(json_encode([
                        'success' => false,
                        'message' => 'Unable to reject staff transfer'
                    ]));
            }

            $connection->commit();

            /* ===============================
            * 4. JSON Response
            * =============================== */
            return $this->response
                ->withType('application/json')
                ->withStringBody(json_encode([
                    'success' => true,
                    'id' => $transfer->id,
                    'message' => 'Transfer application rejected successfully'
                ]));

           

        } catch (\Throwable $e) {
            $connection->rollback();

            return $this->response
                ->withStatus(422)
                ->withType('application/json')
                ->withStringBody(json_encode([
                    'status' => false,
                    'error' => $e->getMessage()
                ]));
        }
    }
 
    public function ng2gRejectTransfer()
    {
        $this->Authorization->skipAuthorization();
        $this->request->allowMethod(['post', 'ajax']);
        $data = $this->request->getData();
        
        /*echo "<pre>";
       
        print_r( $data);
        exit;*/
        $files = $this->request->getUploadedFiles();

        $connection = ConnectionManager::get('default');
        $connection->begin();

        try {
           
           
            $staffTransferTable = TableRegistry::getTableLocator()->get('StaffTransfers');
            
            if (!empty($data['ng2g_id'])) {
                $transfer = $staffTransferTable->get($data['ng2g_id']);
            }else{
                return $this->response
                            ->withType('application/json')
                            ->withStringBody(json_encode([
                                'success' => false,
                                'message' => 'Invalid Application'
                            ]));
            }

            if($transfer->id < 1){
                return $this->response
                            ->withType('application/json')
                            ->withStringBody(json_encode([
                                'success' => false,
                                'message' => 'Invalid Application'
                            ]));
            }
        
            
            //'pending'::staff_update_statuses_enum
            $staffData = [               
                'status'            => 'dyd_rejected', 
                'dyd_remark'        => $data['reject_remark'] ?? null,
                'dyd_replied_by' => $this->user_id,
                'dyd_replied_at'  =>  time()           

            ];
            $config = Configure::read('ESDL');
            //staff/<staff_id>/transfers
            //staff/<staff_id>/docs
            $bucketPath = $config['mode'].'/staff/transfers/'.$transfer->id;

            
                

            if (!empty($data['reject_doc']) && $data['reject_doc']->getError() === UPLOAD_ERR_OK) {

                $file = $data['reject_doc'];
                
                if ($file->getClientMediaType() !== 'application/pdf') {
                    return $this->response
                        ->withType('application/json')
                        ->withStringBody(json_encode([
                            'success' => false,
                            'message' => 'Must be a PDF File'
                        ]));
                }

                if ($file->getSize() > (2 * 1024 * 1024)) {
                    return $this->response
                        ->withType('application/json')
                        ->withStringBody(json_encode([
                            'success' => false,
                            'message' => 'Exceeds 2MB limit File'
                        ]));
                }

                if (!$file || $file->getError() !== UPLOAD_ERR_OK) {
                    return $this->response
                        ->withType('application/json')
                        ->withStringBody(json_encode([
                            'success' => false,
                            'message' => 'Invalid File'
                        ]));
                    //$this->Flash->error('Invalid file');
                }


                // Get temp path safely
                $tmpPath = $file->getStream()->getMetadata('uri');

                // Extract extension (safe)
                $extension = pathinfo($file->getClientFilename(), PATHINFO_EXTENSION);

                // New filename
                $newFileName = 'dyd_replied_file.' . $extension;

                // Create NEW UploadedFile object
                $renamedFile = new UploadedFile(
                    $tmpPath,
                    $file->getSize(),
                    $file->getError(),
                    $newFileName,
                    $file->getClientMediaType()
                );

                $storage = new EsdlStorageService();
                $fileName = $storage->upload($renamedFile, $bucketPath);

                $staffData['dyd_replied_file'] = $fileName;
            } 
    
            
            $transfer = $staffTransferTable->patchEntity($transfer, $staffData);

            if ($transfer->hasErrors()) {
                return $this->response
                    ->withType('application/json')
                    ->withStringBody(json_encode([
                        'success' => false,
                        'message' => 'Unable to upload file'
                    ]));
            }

            if (!$staffTransferTable->save($transfer)) {
                return $this->response
                    ->withType('application/json')
                    ->withStringBody(json_encode([
                        'success' => false,
                        'message' => 'Unable to reject staff transfer'
                    ]));
            }

            $connection->commit();

            /* ===============================
            * 4. JSON Response
            * =============================== */
            return $this->response
                ->withType('application/json')
                ->withStringBody(json_encode([
                    'success' => true,
                    'id' => $transfer->id,
                    'message' => 'Transfer application rejected successfully'
                ]));

           

        } catch (\Throwable $e) {
            $connection->rollback();

            return $this->response
                ->withStatus(422)
                ->withType('application/json')
                ->withStringBody(json_encode([
                    'status' => false,
                    'error' => $e->getMessage()
                ]));
        }
    }


    public function advertisementVacancyAjax()
    {
        $this->request->allowMethod(['post', 'ajax']);
        $data = $this->request->getData();
        $postAdvertisementId = $data['post_id'];
        
        $ng2g = $this->fetchTable('PostAdvertisement')
                     ->getAdvertisementDetails($postAdvertisementId);  
                     
        $approvalLetterUrl = null;
       if ($ng2g && !empty($ng2g->approval_letter)) {
           $storage = new EsdlStorageService();
           $approvalLetterUrl = $storage->signedUrl($ng2g->approval_letter);
       }
       
       $sanchManyataUrls = [];
       if ($ng2g && !empty($ng2g->sanch_manyata)) {
           $storedFiles = json_decode($ng2g->sanch_manyata, true);
           if (!is_array($storedFiles)) {
               $storedFiles = ['document' => $ng2g->sanch_manyata];
           }

           $storage = new EsdlStorageService();
           foreach ($storedFiles as $udiseCode => $storedFile) {
               if (!empty($storedFile)) {
                   $sanchManyataUrls[(string)$udiseCode] =
                       $storage->signedUrl($storedFile);
               }
           }
       }

        $sansthaTable = $this->fetchTable('Sansthas');
        $sansthaRecord = $sansthaTable->find()
                    ->where(['code' => $ng2g['institution_code']])
                    ->first();

        $minority_status =  (($sansthaRecord['minority_sanstha'] == 2) || ($sansthaRecord['minority_sanstha'] == 3)) ? '<span class="badge rounded-pill bg-success">Minority Sanstha ('.$sansthaRecord['sanstha_minority_name'].')</span>' : '<span class="badge rounded-pill bg-warning text-dark">Non-Minority Sanstha</span>';        
       
        $vacancyData = $this->fetchTable('PostAdvertisementVacancies')
                    ->getVacanciesByAdvertisement($postAdvertisementId);

         $html = '';   
         $i = 1;
         foreach($vacancyData as $dataVal){
            $html .= ' <tr> <td>'.$i.'</td>
                                <td>'.$dataVal['school_name'].'</td>
                                <td>'.$dataVal['school_udise_code'].' </td>                                    
                                <td> '.$dataVal['post_name'].'</td>
                                 <td> '.$dataVal['category'].'</td>
                            </tr>';
             $i++;               
         }    

         $auditTable = $this->fetchTable('PostAdvertisementAuditLogs');

        $auditLogs = $auditTable->find()
            ->where([
                'post_advertisement_id' => $postAdvertisementId
            ])
            ->order([
                'created_at' => 'DESC'
            ])
            ->toArray();

        $audithtml = '';
        $j = 1;
       
        if (!empty($auditLogs)) {
            foreach ($auditLogs as $log) {
                 $audithtml .= ' <tr> <td>'.$j.'</td>
                                <td>'.$log->created_at.'</td>
                                <td>'.$log->user_name.' </td>                                    
                                <td> '.$this->getAuditActionBadge($log->action).'</td>
                                <td> '.$log->previous_status.'</td>
                                <td> '.$log->new_status.'</td>
                                <td> '.$log->remarks.'</td>
                                <td> '.$log->ip_address.'</td>
                            </tr>';
             $j++;     
           
        }
        }else{
            $audithtml .='<tr> <td colspan="8"
                                                class="text-center text-muted">
                                                No audit history found.
                                            </td>
                                        </tr>';
        }
        
        

        return $this->response
                ->withType('application/json')
                ->withStringBody(json_encode([
                    'success' => true,
                    'data' => ['ng2g'=>$ng2g,
                    'vancancyData'=>$vacancyData,
                    'approvalLetterUrl' => $approvalLetterUrl,
                    'sanchManyataUrls' => $sanchManyataUrls
                    ],
                    'html'=> $html,
                    'audithtml'=>$audithtml,
                    'minority_status'=> $minority_status,
                    'message' => 'Application forwarded successfully'
                ]));


    }

    function getAuditActionBadge(?string $action): string
        {
            $badgeClass = 'bg-secondary';
            $text = $action ?? '-';

            switch ($action) {

                case 'created':
                    $badgeClass = 'bg-secondary';
                    $text = 'Created';
                    break;

                case 'submitted':
                    $badgeClass = 'bg-primary';
                    $text = 'Submitted';
                    break;

                case 'viewed':
                    $badgeClass = 'bg-info';
                    $text = 'Viewed';
                    break;

                case 'approved':
                    $badgeClass = 'bg-success';
                    $text = 'Approved';
                    break;

                case 'rejected':
                    $badgeClass = 'bg-danger';
                    $text = 'Rejected';
                    break;

                case 'correction':
                case 'send_back_correction':
                    $badgeClass = 'bg-warning text-dark';
                    $text = 'Send Back for Correction';
                    break;

                case 'clarification':
                case 'request_clarification':
                    $badgeClass = 'bg-info';
                    $text = 'Request Clarification';
                    break;

                case 'resubmitted':
                    $badgeClass = 'bg-primary';
                    $text = 'Resubmitted';
                    break;
            }

            return '<span class="badge ' . $badgeClass . '">'
                . h($text)
                . '</span>';
        }


    public function staffSeniorityList()
    {
      
        $mnp_npTable = TableRegistry::getTableLocator()->get('MnpNps');
        $mnp_nps = $mnp_npTable->find()->all();
        $districtTable = TableRegistry::getTableLocator()->get('Districts');
        $districts = $districtTable->find()->all();
        $regionTable = TableRegistry::getTableLocator()->get('Regions');
        $regions = $regionTable->find()->all();
       
        $this->Authorization->skipAuthorization();
        $this->viewBuilder()->setLayout('recruit/division');

        $schoolsTable = TableRegistry::getTableLocator()->get('Schools');

        $schools = $schoolsTable->find()->where(['sanstha_code' => $this->username])
            ->all();

        $casteCategoriesTable = TableRegistry::getTableLocator()->get('CasteCategories');
        $casteCategoriesDetails = $casteCategoriesTable->find()->all();

       
        $horizontalCategoriesTable = TableRegistry::getTableLocator()->get('HorizontalCategories');
        $horizontalCategoriesDetails = $horizontalCategoriesTable->find()->all();
 
              
        $postAdvertisementVacanciesTable = $this->fetchTable('PostAdvertisementVacancies');

     // Get all district codes under the logged-in region
       /* $regiondistricts = $districtTable->find()
            ->select(['code'])
            ->where(['region_id' => $this->did]);

        // Get all Sanstha codes belonging to those districts
        $districtSansthaCodes = $this->fetchTable('Sansthas')->find()
            ->select(['code'])
            ->where([
                'district_code IN' => $regiondistricts
            ]);

         $soaSubquery = $this->fetchTable('StaffOnboardingAppointments')
                ->find()
                ->select([
                    'id' => 'StaffOnboardingAppointments.id',
                    'staff_id' => 'StaffOnboardingAppointments.staff_id',
                    'status' => 'StaffOnboardingAppointments.status',
                ])
                ->where(['StaffOnboardingAppointments.shalarth_status' => 0])
                ->distinct(['StaffOnboardingAppointments.staff_id'])
                ->order([
                    'StaffOnboardingAppointments.staff_id' => 'ASC',
                    'StaffOnboardingAppointments.id' => 'DESC'
                ]);     

        $ng2g = $postAdvertisementVacanciesTable->find()
            ->select([
                'id' => 'PostAdvertisementVacancies.id',
                'post_name' => 'PostAdvertisementVacancies.post_name',
                'school_name' => 'PostAdvertisementVacancies.school_name',
                'udise_code' => 'PostAdvertisementVacancies.school_udise_code',
                'post_id' => 'PostAdvertisementVacancies.post_id',
                'category' => 'PostAdvertisementVacancies.category',
                'post_advertisement_id' => 'PostAdvertisementVacancies.post_advertisement_id',
                'institution_code' => 'PostAdvertisement.institution_code',
                'institution_name' => 'PostAdvertisement.institution_name',
                'status' => 'SOA.status',
                'soa_id' =>'SOA.id',
                'is_onboarding_submitted' => 'CASE
                    WHEN SOA.id IS NOT NULL THEN 1
                    ELSE 0
                END'
            ])
            ->leftJoin(
                ['SOA' => $soaSubquery],
                'CAST(SOA.staff_id AS TEXT) = CAST(PostAdvertisementVacancies.id AS TEXT)'
            )
            ->innerJoin(
                ['PostAdvertisement' => 'post_advertisement'],
                'PostAdvertisement.id = PostAdvertisementVacancies.post_advertisement_id'
            )
            ->where([
                'PostAdvertisement.status' => 'approved',
                'PostAdvertisement.higher_secondary' => 1,
                 'SOA.id IS NOT' => null,
                 'PostAdvertisement.institution_code IN' => $districtSansthaCodes  
            ])
            ->order([
                'PostAdvertisement.created_at' => 'DESC',
                'PostAdvertisementVacancies.id' => 'ASC'
            ])
            ->all();
            */

$StaffOnboardingAppointmentsTable = TableRegistry::getTableLocator()
    ->get('StaffOnboardingAppointments');

$ng2g = $StaffOnboardingAppointmentsTable->find()
    ->select([
        'id'=>'PostAdvertisementVacancies.id',
        'StaffOnboardingAppointments.staff_id',
        'StaffOnboardingAppointments.candidate_name',
        'StaffOnboardingAppointments.shalarth_status',
        'StaffOnboardingAppointments.status',
        'StaffOnboardingAppointments.created_at',
        'StaffOnboardingAppointments.updated_at',
        'post_name' => 'PostAdvertisementVacancies.post_name',
        'school_name' => 'PostAdvertisementVacancies.school_name',
        'udise_code' => 'PostAdvertisementVacancies.school_udise_code',
        'post_id' => 'PostAdvertisementVacancies.post_id',
        'category' => 'PostAdvertisementVacancies.category',
        'post_advertisement_id' => 'PostAdvertisementVacancies.post_advertisement_id',
        'institution_code' => 'Schools.sanstha_code',
        'institution_name' => 'Sansthas.name',
        'is_onboarding_submitted' => 'CASE
        WHEN StaffOnboardingAppointments.id IS NOT NULL THEN 1
        ELSE 0
        END',
        'soa_id' => 'StaffOnboardingAppointments.id',
        'Clusters.name',
        'Blocks.name',
        'district_name' => 'District.name',
    ])
    ->join([
    'PostAdvertisementVacancies' => [
        'table' => 'post_advertisement_vacancies',
        'type' => 'LEFT',
        'conditions' => [
            'CAST(PostAdvertisementVacancies.id AS VARCHAR) = StaffOnboardingAppointments.staff_id'
        ]
    ],
    'Schools' => [
        'table' => 'schools',
        'type' => 'LEFT',
        'conditions' => [
             'CAST(PostAdvertisementVacancies.school_udise_code AS BIGINT) = Schools.udise_code'
        ]
    ],
    'Sansthas' => [
        'table' => 'sansthas',
        'type' => 'LEFT',
        'conditions' => [
             'Schools.sanstha_code = Sansthas.code'
        ]
    ],
    'Clusters' => [
        'table' => 'clusters',
        'type' => 'LEFT',
        'conditions' => [
            'Clusters.code = Schools.cluster_code'
        ]
    ],
    'Blocks' => [
        'table' => 'blocks',
        'type' => 'LEFT',
        'conditions' => [
            'Blocks.code = CAST(Clusters.block_code AS INTEGER)'
        ]
    ],
     'District' => [
        'table' => 'districts',
        'type' => 'LEFT',
        'conditions' => [
            'District.code = CAST(Blocks.district_code AS INTEGER)'
        ]
    ]
])
->where([
    'StaffOnboardingAppointments.staff_id IS NOT' => null,
    'StaffOnboardingAppointments.staff_id !=' => '0',
    'District.region_id' => (int) $this->did,
    'StaffOnboardingAppointments.shalarth_status' => '0',
    'PostAdvertisementVacancies.prefix' => 'HS',
])
->distinct(['StaffOnboardingAppointments.staff_id'])
->orderBy([
    'StaffOnboardingAppointments.staff_id' => 'ASC',
    'StaffOnboardingAppointments.created_at' => 'DESC',
    'StaffOnboardingAppointments.id' => 'DESC'
])
->all();


        $approvedLogDocuments = [];
		$approvedLogdydDocuments = [];
        $applicationIds = array_map(static function ($post): int {
            return (int)$post->soa_id;
        }, $ng2g->toArray());

        if ($applicationIds !== []) {
            $logsTable = $this->fetchTable('StaffOnboardApplicationLogs');
            $approvedLogs = $logsTable->find()
                ->select(['app_id', 'stage_doc', 'created_at'])
                ->where([
                    'app_id IN' => $applicationIds,
                    'app_stage IN' => ['Approved'],
                    'stage_doc IS NOT' => null,
                ])
                ->order(['created_at' => 'DESC'])
                ->all();

            foreach ($approvedLogs as $approvedLog) {
                $approvedLogDocuments[(int)$approvedLog->app_id] ??= $approvedLog->stage_doc;
            }

            $approvedLogsdyd = $logsTable->find()
                ->select(['app_id', 'stage_doc', 'created_at'])
                ->where([
                    'app_id IN' => $applicationIds,
                    'app_stage IN' => ['Approved_dyd'],
                    'stage_doc IS NOT' => null,
                ])
                ->order(['created_at' => 'DESC'])
                ->all();

              foreach ($approvedLogsdyd as $approvedLogdyd) {
                $approvedLogdydDocuments[(int)$approvedLogdyd->app_id] ??= $approvedLogdyd->stage_doc;
            }  
        }



       //echo "<pre>"; print_r($approvedLogDocuments);  exit;
                    
        $this->set('ng2g', $ng2g);
        $this->set('approvedLogDocuments', $approvedLogDocuments);
        $this->set('approvedLogdydDocuments', $approvedLogdydDocuments);
        $this->set('schools', $schools);
        $this->set('casteCategories', $casteCategoriesDetails); 
        $this->set('horizontalCategories', $horizontalCategoriesDetails);  
        $this->set('mnp_nps', $mnp_nps);
        $this->set('districts', $districts);
        $this->set('regions', $regions);


    }

   

     public function staffOnboardApprove()
    {
        $this->Authorization->skipAuthorization();
        $this->request->allowMethod(['post', 'ajax']);
        $data = $this->request->getData();
        $files = $this->request->getUploadedFiles();
        $identity = $this->request->getAttribute('identity');
        $userId = $identity ? $identity->getIdentifier() : null;  
        $connection = ConnectionManager::get('default');
        $connection->begin();
        $fileName = null;
        $forwardReason = trim($data['remark'] ?? '');
        $signedPdfUpload = $data['signed_order_pdf'] ?? null;


        try {
            $StaffOnboardingAppointmentsTable = TableRegistry::getTableLocator()->get('StaffOnboardingAppointments');            
            if (!empty($data['app_id'])) {
                $onboard = $StaffOnboardingAppointmentsTable->get($data['app_id']);
            }else{
                return $this->response
                            ->withType('application/json')
                            ->withStringBody(json_encode([
                                'success' => false,
                                'message' => 'Invalid Application ID'
                            ]));
            }

            if($onboard->id < 1){
                return $this->response
                            ->withType('application/json')
                            ->withStringBody(json_encode([
                                'success' => false,
                                'message' => 'Invalid Application'
                            ]));
            }
            
          
            
            //'pending'::staff_update_statuses_enum
            $staffData = [               
                'status'            => 'Approved_dyd'        

            ];


            $action = 'approve';
             $signedPdfPath = null;
        if ($action === 'approve') {
                if (
                    !$signedPdfUpload instanceof \Psr\Http\Message\UploadedFileInterface
                    || $signedPdfUpload->getError() !== UPLOAD_ERR_OK
                ) {
                $connection->rollback();
                return $this->response
                    ->withType('application/json')
                    ->withStatus(400)
                    ->withStringBody(json_encode([
                        'success' => false,
                            'message' => 'Signed PDF upload is required',
                    ]));
            }

                $pdfStream = $signedPdfUpload->getStream();
                $pdfStream->rewind();
                $pdfBytes = $pdfStream->getContents();
                if (!is_string($pdfBytes)) {
                $connection->rollback();
                return $this->response
                    ->withType('application/json')
                    ->withStatus(400)
                    ->withStringBody(json_encode([
                        'success' => false,
                            'message' => 'Unable to read the signed PDF upload',
                    ]));
            }

            if (strlen($pdfBytes) > 30 * 1024 * 1024) {
                $connection->rollback();
                return $this->response
                    ->withType('application/json')
                    ->withStatus(400)
                    ->withStringBody(json_encode([
                        'success' => false,
                        'message' => 'Signed PDF exceeds the 30 MB limit',
                    ]));
            }

            if (strpos(substr($pdfBytes, 0, 1024), '%PDF-') === false) {
                $connection->rollback();
                return $this->response
                    ->withType('application/json')
                    ->withStatus(400)
                    ->withStringBody(json_encode([
                        'success' => false,
                        'message' => 'Decoded signed data does not contain a PDF header',
                    ]));
            }

            $signedPdfDirectory = WWW_ROOT . 'uploads' . DS . 'staffonboarding' . DS . 'approve' . DS;
            if (!is_dir($signedPdfDirectory) && !mkdir($signedPdfDirectory, 0775, true) && !is_dir($signedPdfDirectory)) {
                $connection->rollback();
                return $this->response
                    ->withType('application/json')
                    ->withStatus(500)
                    ->withStringBody(json_encode([
                        'success' => false,
                        'message' => 'Unable to create signed PDF directory',
                    ]));
            }

            $signedPdfFileName = 'staff_order_dyd_sign_' . $onboard->id . '.pdf';
            $signedPdfPath = 'uploads/staffonboarding/approve/' . $signedPdfFileName;
            $bytesWritten = file_put_contents($signedPdfDirectory . $signedPdfFileName, $pdfBytes, LOCK_EX);
            if ($bytesWritten !== strlen($pdfBytes)) {
                $connection->rollback();
                return $this->response
                    ->withType('application/json')
                    ->withStatus(500)
                    ->withStringBody(json_encode([
                        'success' => false,
                        'message' => 'Unable to save signed PDF',
                    ]));
            }
        }

            
            
            $onboard = $StaffOnboardingAppointmentsTable->patchEntity($onboard, $staffData);

            if ($onboard->hasErrors()) {
                $connection->rollback();
                return $this->response
                    ->withType('application/json')
                    ->withStringBody(json_encode([
                        'success' => false,
                        'message' => 'Unable to upload file'
                    ]));
            }

            if (!$StaffOnboardingAppointmentsTable->save($onboard)) {
                $connection->rollback();
                return $this->response
                    ->withType('application/json')
                    ->withStringBody(json_encode([
                        'success' => false,
                        'message' => 'Unable to approve Staff Onboarding application'
                    ]));
            }

            if (!$this->addApplicationLog(
                                    (int)$onboard->id,
                                    'Approved_dyd',
                                    $userId,
                                    $data['remark'] ?? null,
                                    $signedPdfPath ?? null,
                                )) {
                throw new \RuntimeException('Unable to save approval document in application log');
            }

            
            $connection->commit();
            return $this->response
                ->withType('application/json')
                ->withStringBody(json_encode([
                    'success' => true,
                    'id' => $onboard->id,
                    'file' => $signedPdfPath,
                    'message' => 'Staff Onboarding application approved successfully'
                ]));

           

        } catch (\Throwable $e) {
            $connection->rollback();

            return $this->response
                ->withStatus(422)
                ->withType('application/json')
                ->withStringBody(json_encode([
                    'status' => false,
                    'error' => $e->getMessage()
                ]));
        }
    }

    public function staffOnboardRejectPrepare()
    {
        $this->Authorization->skipAuthorization();
        $this->request->allowMethod(['post', 'ajax']);
        $data = $this->request->getData();
        $staffId = filter_var($data['reject_id'] ?? null, FILTER_VALIDATE_INT);

        if (!$staffId) {
            return $this->response->withStatus(400)->withType('application/json')
                ->withStringBody(json_encode(['success' => false, 'message' => 'Invalid staff application.']));
        }

        $appointmentsTable = $this->fetchTable('StaffOnboardingAppointments');
        $onboard = $appointmentsTable->find()
            ->where(['staff_id' => $staffId])
            ->order(['id' => 'DESC'])
            ->first();

        if (!$onboard) {
            return $this->response->withStatus(404)->withType('application/json')
                ->withStringBody(json_encode(['success' => false, 'message' => 'Staff onboarding application not found.']));
        }

        $rejectedDocuments = $this->getStaffOnboardRejectedDocuments($data);
        $remark = trim((string)($data['reject_remark'] ?? ''));
        if (!$rejectedDocuments && $remark === '') {
            return $this->response->withStatus(400)->withType('application/json')
                ->withStringBody(json_encode(['success' => false, 'message' => 'Select a rejection reason or enter a remark.']));
        }

        $pdfLines = [];
        foreach ($rejectedDocuments as $index => $document) {
            $pdfLines[] = ($index + 1) . '. ' . $document;
        }
        if ($remark !== '') {
            $pdfLines[] = 'शेरा: ' . $remark;
        }

        $generatedDocument = 'uploads/staffonboarding/reject/staff_order_reject_' . $onboard->id . '.pdf';
        $generation = $this->generateStaffRejectLetter((int)$onboard->id, implode("\n", $pdfLines));
        if (is_object($generation) && method_exists($generation, 'getStatusCode') && $generation->getStatusCode() >= 400) {
            $generationData = json_decode((string)$generation->getBody(), true);
            return $this->response->withStatus(500)->withType('application/json')
                ->withStringBody(json_encode([
                    'success' => false,
                    'message' => $generationData['message'] ?? 'Unable to generate the rejection PDF.',
                ]));
        }
        if (!is_file(WWW_ROOT . $generatedDocument)) {
            return $this->response->withStatus(500)->withType('application/json')
                ->withStringBody(json_encode(['success' => false, 'message' => 'Rejection PDF was not created.']));
        }

        $basePath = $this->request->getAttribute('base') ?? '';
        $pdfUrl = $this->request->scheme() . '://' . $this->request->host()
            . $basePath . '/' . ltrim($generatedDocument, '/')
            . '?v=' . filemtime(WWW_ROOT . $generatedDocument);

        return $this->response->withType('application/json')
            ->withStringBody(json_encode([
                'success' => true,
                'url' => $pdfUrl,
                'staff_id' => $staffId,
                'application_id' => $onboard->id,
            ]));
    }

     public function staffOnboardReject()
    {
        $this->Authorization->skipAuthorization();
        $this->request->allowMethod(['post', 'ajax']);
        $data = $this->request->getData();
         $staffId = filter_var($data['reject_id'] ?? null, FILTER_VALIDATE_INT);
         $applicationId = filter_var($data['reject_application_id'] ?? null, FILTER_VALIDATE_INT);
         $signedPdfData = $data['signed_pdf_data'] ?? null;
         if (!$staffId || !$applicationId || !is_string($signedPdfData) || trim($signedPdfData) === '') {
             return $this->response->withStatus(400)->withType('application/json')
                 ->withStringBody(json_encode([
                     'success' => false,
                     'message' => 'Sign the rejection PDF before submitting.',
                 ]));
         }

         $base64Pdf = preg_replace('/^data:application\/pdf;base64,/i', '', trim($signedPdfData));
         $pdfBytes = base64_decode($base64Pdf, true);
         if ($pdfBytes === false || strlen($pdfBytes) > 10 * 1024 * 1024 || substr($pdfBytes, 0, 5) !== '%PDF-') {
             return $this->response->withStatus(400)->withType('application/json')
                 ->withStringBody(json_encode([
                     'success' => false,
                     'message' => 'Signed PDF data is invalid or exceeds 10 MB.',
                 ]));
         }

        $identity = $this->request->getAttribute('identity');
        $userId = $identity ? $identity->getIdentifier() : null;            
        $connection = ConnectionManager::get('default');
        $connection->begin();
        $fileName = null;            
        try {
           
                    
           
            $StaffOnboardingAppointmentsTable = TableRegistry::getTableLocator()->get('StaffOnboardingAppointments');
            
            $onboard = $StaffOnboardingAppointmentsTable->find()
                ->where(['id' => $applicationId, 'staff_id' => $staffId])
                ->first();

            if (!$onboard) {
                return $this->response
                            ->withStatus(404)
                            ->withType('application/json')
                            ->withStringBody(json_encode([
                                'success' => false,
                                'message' => 'Invalid Application'
                            ]));
            }
        
            
            //'pending'::staff_update_statuses_enum
            $staffData = [               
                'status'            => 'Rejected_dyd', 
                
            ];
            $insertData = [];
            $config = Configure::read('ESDL');
           
            $bucketPath = $config['mode'].'/staff/onboarding/'.$onboard->id;

            
                

            if (!empty($data['reject_doc']) && $data['reject_doc']->getError() === UPLOAD_ERR_OK) {

                $file = $data['reject_doc'];
                
                if ($file->getClientMediaType() !== 'application/pdf') {
                    return $this->response
                        ->withType('application/json')
                        ->withStringBody(json_encode([
                            'success' => false,
                            'message' => 'Must be a PDF File'
                        ]));
                }

                if ($file->getSize() > (2 * 1024 * 1024)) {
                    return $this->response
                        ->withType('application/json')
                        ->withStringBody(json_encode([
                            'success' => false,
                            'message' => 'Exceeds 2MB limit File'
                        ]));
                }

                if (!$file || $file->getError() !== UPLOAD_ERR_OK) {
                    return $this->response
                        ->withType('application/json')
                        ->withStringBody(json_encode([
                            'success' => false,
                            'message' => 'Invalid File'
                        ]));
                    //$this->Flash->error('Invalid file');
                }


                // Get temp path safely
                $tmpPath = $file->getStream()->getMetadata('uri');

                // Extract extension (safe)
                $extension = pathinfo($file->getClientFilename(), PATHINFO_EXTENSION);

                // New filename
                $newFileName = 'replied_file.' . $extension;

                // Create NEW UploadedFile object
                $renamedFile = new UploadedFile(
                    $tmpPath,
                    $file->getSize(),
                    $file->getError(),
                    $newFileName,
                    $file->getClientMediaType()
                );

                $storage = new EsdlStorageService();
                $fileName = $storage->upload($renamedFile, $bucketPath);

                // $staffData['eo_clk_replied_file'] = $fileName;
            } 
    
            $rejectedDocumentFields = [
                'ssc_doc_chk' => 'माध्यमिक (SSC)',
                'hsc_doc_chk' => 'उच्च माध्यमिक (HSC)',
                'graduate_doc_chk' => 'पदवी (Graduate Degree)',
                'post_graduate_doc_chk' => 'पदव्युत्तर पदवी (Post Graduate Degree)',
                'adv_approval_doc_chk' => 'जाहिरात मंजूरी पत्र',
                'advertisement_doc_chk' => 'जाहिरात',
                'signature_doc_chk' => 'उमेदवारांच्या स्वाक्षरीची यादी',
                'marking_doc_chk' => 'उमेदवार गुणांकन',
                'resolution_doc_chk' => 'संस्थेचा ठराव',
                'order_doc_chk' => 'आदेश',
                'court_roster_doc_chk' => 'रोस्टर (Roster)',
                'no_post_vacant' => 'पद रिक्त नाही ',
            ];

            foreach ($rejectedDocumentFields as $checkboxName => $fieldName) {
                if (!empty($data[$checkboxName])) {
                    $insertData[] = ['rtn_field_name' => $fieldName];
                }
            }

        $insertDataText = implode(', ', array_column($insertData, 'rtn_field_name'));

        $insertDataText2 = implode('<br> ', array_map(
                function ($item, $index) {
                    return ($index + 1) . '.' . $item['rtn_field_name'];
                },
                $insertData,
                array_keys($insertData)
            ));

        if (!empty($insertDataText)) {
            if (!empty($data['reject_remark'])) {
                $data['reject_remark'] .= "\nDocuments rejected: " . $insertDataText;
            } else {
                $data['reject_remark'] = 'Documents rejected: ' . $insertDataText;
            }
        }

            $signedPdfDirectory = WWW_ROOT . 'uploads' . DS . 'staffonboarding' . DS . 'reject' . DS;
            if (!is_dir($signedPdfDirectory) && !mkdir($signedPdfDirectory, 0775, true) && !is_dir($signedPdfDirectory)) {
                throw new \RuntimeException('Unable to save the signed rejection PDF.');
            }
            $signedPdfFileName = sprintf(
                'staff_order_reject_%d_signed_%s.pdf',
                $onboard->id,
                bin2hex(random_bytes(4))
            );
            $signedPdfRelativePath = 'uploads/staffonboarding/reject/' . $signedPdfFileName;
            $signedPdfAbsolutePath = $signedPdfDirectory . $signedPdfFileName;
            if (file_put_contents($signedPdfAbsolutePath, $pdfBytes, LOCK_EX) !== strlen($pdfBytes)) {
                throw new \RuntimeException('Unable to save the signed rejection PDF.');
            }

            $onboard = $StaffOnboardingAppointmentsTable->patchEntity($onboard, $staffData);

            if ($onboard->hasErrors()) {
                return $this->response
                    ->withType('application/json')
                    ->withStringBody(json_encode([
                        'success' => false,
                        'message' => 'Unable to upload file'
                    ]));
            }

            if (!$StaffOnboardingAppointmentsTable->save($onboard)) {
                return $this->response
                    ->withType('application/json')
                    ->withStringBody(json_encode([
                        'success' => false,
                        'message' => 'Unable to reject staff onboarding application'
                    ]));
            }

            
          $this->addApplicationLog(
                                    $onboard->id,
                                    'rejected_dyd',
                                    $userId,
                                    $data['reject_remark'] ?? null,
                                    $signedPdfRelativePath,
                                );

            $connection->commit();

            /* ===============================
            * 4. JSON Response
            * =============================== */
            return $this->response
                ->withType('application/json')
                ->withStringBody(json_encode([
                    'success' => true,
                    'id' => $onboard->id,
                    'message' => 'Onboarding application rejected successfully'
                ]));

           

        } catch (\Throwable $e) {
            $connection->rollback();
            error_log('staffOnboardReject failed: ' . $e->getMessage());

            return $this->response
                ->withStatus(422)
                ->withType('application/json')
                ->withStringBody(json_encode([
                    'status' => false,
                    'error' => $e->getMessage()
                ]));
        }
    }

    public function generateStaffRejectLetter($appId, $text)
    {
        $this->autoRender = false;
        try {
            $appId = (int)$appId;
            if ($appId <= 0) {
                throw new \InvalidArgumentException('Invalid application ID.');
            }

            $appointment = $this->fetchTable('StaffOnboardingAppointments')->find()
                ->where(['id' => $appId])
                ->first();
            if (!$appointment) {
                throw new \RuntimeException('Staff onboarding application not found.');
            }

            $vacancy = $this->fetchTable('PostAdvertisementVacancies')->find()
                ->where(['id' => $appointment->staff_id])
                ->first();
            if (!$vacancy) {
                throw new \RuntimeException('Staff vacancy details not found.');
            }

            $uploadDir = WWW_ROOT . 'uploads' . DS . 'staffonboarding' . DS . 'reject' . DS;
            $qrcodeDir = $uploadDir . 'qrcodes' . DS;
            foreach ([$uploadDir, $qrcodeDir] as $directory) {
                if (!is_dir($directory) && !mkdir($directory, 0775, true) && !is_dir($directory)) {
                    throw new \RuntimeException('Unable to create the rejection PDF directory.');
                }
            }

            $endPoint = 'uploads/staffonboarding/reject/staff_order_reject_' . $appId . '.pdf';
            $outputPath = WWW_ROOT . $endPoint;
            $tempHtmlPath = $uploadDir . 'temp_reject_letter.html';
            $basePath = $this->request->getAttribute('base') ?? '';
            $fullUrl = $this->request->scheme() . '://' . $this->request->host() . $basePath . '/' . $endPoint;
            $letterData = [
                'app_id' => $appId,
                'targetAppUrl' => $fullUrl,
                'targetQRUrl' => $this->request->scheme() . '://' . $this->request->host()
                    . $basePath . '/uploads/staffonboarding/reject/qrcodes/staff_order_reject_' . $appId . '.png',
                'targetQRPath' => $qrcodeDir . 'staff_order_reject_' . $appId . '.png',
                'teacher_name' => (string)$appointment->candidate_name,
                'designation' => (string)$vacancy->post_name,
                'school_name' => (string)($vacancy->school_name ?? ''),
                'reject_text' => nl2br(h((string)$text)),
            ];
            $html = $this->renderRejectLetterViewContent($letterData);
            if (file_put_contents($tempHtmlPath, $html) === false) {
                throw new \RuntimeException('Unable to write temporary rejection letter.');
            }

            $wkhtmltopdfBinary = $this->findWkhtmltopdfBinary();
            if ($wkhtmltopdfBinary === null) {
                throw new \RuntimeException('wkhtmltopdf is not installed or not available in PATH.');
            }

            $cmd = sprintf(
                '%s --enable-local-file-access --encoding UTF-8 --page-size A4 %s %s',
                escapeshellarg($wkhtmltopdfBinary),
                escapeshellarg($tempHtmlPath),
                escapeshellarg($outputPath)
            );
            $output = [];
            $statusCode = 0;
            exec($cmd . ' 2>&1', $output, $statusCode);
            if ($statusCode !== 0 || !is_file($outputPath)) {
                throw new \RuntimeException('PDF generation failed: ' . implode("\n", $output));
            }

            return null;
        } catch (\Throwable $e) {
            error_log('generateStaffRejectLetter failed: ' . $e->getMessage());
            return $this->response->withStatus(500)->withType('application/json')
                ->withStringBody(json_encode(['success' => false, 'message' => $e->getMessage()]));
        }
    }



    private function renderRejectLetterViewContent($data): string
    {
        $base64ImageQR = '';
        if (!empty($data['targetQRPath']) && file_exists($data['targetQRPath'])) {
            $imageDataQR = base64_encode(file_get_contents($data['targetQRPath']));
            $base64ImageQR = 'data:image/png;base64,' . $imageDataQR;
        }

        $base64Image = $this->getActiveHeaderImageDataUri((int)$this->user_id);

        return '<!DOCTYPE html>
                <html lang="mr">
                <head>
                    <meta charset="UTF-8">
                    <style>
                        @page {
                            size: A4 portrait;
                            margin: 12mm;
                        }

                        body {
                            font-family: "DejaVu Sans", "Nirmala UI", "Mangal", "Arial Unicode MS", sans-serif;
                            font-size: 20px;
                            line-height: 1.7;
                            margin: 0;
                            padding: 0;
                            color: #111;
                        }

                        .letter-page {
                            width: 100%;
                            box-sizing: border-box;
                        }

                        .indent {
                            display: inline-block;
                            margin-left: 20px;
                        }

                        /* Header image */
                        .header-wrap {
                            width: 100%;
                            margin: 0 0 8px 0;
                            padding: 0;
                        }

                        .header-img {
                            display: block;
                            width: 100%;
                            height: auto;
                            margin: 0 auto;
                        }

                        /* QR code */
                        .qrcode-img {
                            width: 300px;
                            height: auto;
                            border: 2px solid #1da5bd;
                        }

                        /* Metadata table */
                        .meta-table {
                            width: 100%;
                            border-collapse: collapse;
                            margin-bottom: 15px;
                        }

                        .meta-table td {
                            vertical-align: top;
                            padding: 2px 0;
                        }

                        /* Text alignment */
                        .text-right {
                            text-align: right;
                        }

                        .right {
                            float: right;
                        }

                        /* Recipient */
                        .recipient {
                            margin: 15px 0;
                            line-height: 1.6;
                        }

                        /* Subject */
                        .subject-box {
                            font-weight: bold;
                            margin: 15px 0;
                            padding: 6px 10px;
                            background-color: #f4f4f4;
                            border-left: 3px solid #666;
                        }

                        /* Reference */
                        .reference {
                            margin-bottom: 15px;
                        }

                        /* Main content */
                        .content {
                            text-align: justify;
                            text-indent: 30px;
                            margin-top: 15px;
                            line-height: 1.8;
                        }

                        /* Existing signature table */
                        .signature-table {
                            width: 100%;
                            margin-top: 50px;
                            border-collapse: collapse;
                            page-break-inside: avoid;
                        }

                        /* Signature wrapper */
                        .signature-wrap {
                            width: 100%;
                            margin-top: 40px;
                            clear: both;
                        }

                        .signature-block {
                            float: right;
                            width: 260px;
                            text-align: right;
                            margin-top: 10px;
                            margin-bottom: 10px;
                        }

                        .signature {
                            text-align: right;
                            margin: 0;
                        }

                        /* Rejection DSC signature block */
                        .staff-rejection-dsc-signature-block {
                            position: relative;
                            width: 260px;
                            margin-left: auto;
                            margin-right: 0;
                            text-align: right;
                            margin-top: 10px;
                            page-break-inside: avoid;
                        }

                        .staff-rejection-dsc-signature-label {
                            margin: 0;
                            text-align: right;
                            font-size: 20px;
                            font-weight: 600;
                        }

                        .staff-rejection-dsc-signature-area {
                            width: 260px;
                            height: 75px;
                            margin-left: auto;
                            margin-right: 0;
                            text-align: right;
                        }

                        .staff-rejection-dsc-signature-marker {
                            display: block;
                            font-family: Arial, sans-serif;
                            font-size: 8px;
                            line-height: 10px;
                            color: #ffffff;
                            white-space: nowrap;
                        }

                        /* Copy section */
                        .copy-section {
                            margin-top: 40px;
                            padding-top: 10px;
                            border-top: 1px dashed #aaa;
                            font-size: 13px;
                            page-break-inside: avoid;
                        }

                        .copy-to {
                            margin-top: 70px;
                            clear: both;
                            font-weight: 600;
                        }

                        div p {
                            font-family: "DejaVu Sans", "Nirmala UI", "Mangal", "Arial Unicode MS", sans-serif;
                            font-size: 20px;
                            line-height: 1.7;
                            margin: 0 0 12px 0;
                            text-align: justify;
                        }

                        div p b,
                        div p strong {
                            font-family: inherit;
                            font-size: inherit;
                            line-height: inherit;
                            font-weight: bold;
                            vertical-align: baseline;
                        }
                    </style>
                </head>
                <body>
                <div class="letter-page">
                    ' . (!empty($base64Image) ? '<div class="header-wrap"><img class="header-img" src="' . $base64Image . '">
                </div>' : '') . '
                <div>
                    प्रति,
                <div>
                    <span class="indent">अध्यक्ष/सचिव संबंधित संस्था, </span>
                </div>
                <div class="subject">
                    विषय :- कनिष्‍ठ लिपिक/प्रयोगशाळा सहाय्यक/ग्रंथपाल पदी वैयक्तीक मान्‍यताबाबत.
                </div>
                <div>
                    संदर्भ :-
                    <br>
                    ' . $this->transliterateToMarathi("१. शासन पत्र क्र.न्‍यायाप्र/२०२३/प्र.क्र.३०/टिएनटी-२ दि.२१.०२.२०२४.
                    <br>
                    २. शिक्षण संचालनालयाचे पत्रक्र.शिसंमा-२०२४/शिक्षकेत्‍तर/न्‍याप्र-५०५८/२१/टी-४/११७९ दि.०१.०३.२०२४.
                    <br>
                    ३. संचालनालयाचे पत्रक्र.शिसंमा/शिक्षकेत्‍तर पदभरती/कार्यासन टि-४/२५९२ दि.२८.०५.२०२५.
                    <br>
                     ४. शालेय शिक्षण व क्रीडा विभाग यांचे शासन निर्णय क्रमांक संकीर्ण-२०२६/प्र.क्र.२६६/ई-१७६८६६७/टीएनटी-१ दि.११.०८.२०२६.
                    <br>
                    ५. शाळेचा प्रस्‍ताव ") . '
                </div>
                <div>
                    <p>उपरोक्त संदर्भाधिन पत्रानुसार <strong>' . h($data['school_name'] ?? '') . '</strong> येथील <strong>' . h($data['teacher_name'] ?? '') . '</strong> यांची <strong>' . h($data['designation'] ?? '') . '</strong> पदावर नियुक्ती मान्यतेसाठी प्रस्ताव सादर करण्यात आला होता.</p>
                    <p>प्रस्तावाच्या छाननीअंती खालील त्रुटी आढळून आल्या आहेत.</p>
                </div>
                <div>' . ($data['reject_text'] ?? '') . '</div>
                <div>
                    <p>सदर प्रस्तावाची तपासणी केली असता, प्रस्तावामध्ये त्रुटी आढळून आल्याने सदर प्रस्ताव नामंजूर करण्यात येत आहे.</p>
                </div>
                <div>
                    <div class="staff-rejection-dsc-signature-block" id="staff-rejection-dsc-signature-position">
                        <p class="staff-rejection-dsc-signature-label">स्वाक्षरी/-</p>
                        <span class="staff-rejection-dsc-signature-marker">STAFF_REJECTION_DSC_SIGNATURE_POSITION_2026</span>
                        <div class="staff-rejection-dsc-signature-area"></div>
                    </div>
                    <p style="margin:0;">
                        प्रत -
                    </p>
                    <p>
                        १. मुख्‍याध्‍यापक  संबंधित शाळा  यांना माहितीसाठी व पुढील कार्यवाहीसाठी
                    </p>
                    <p>
                        २.संबंधित कर्मचारी यांना मुख्‍याध्‍यापकामार्फत.
                    </p>
                </div>
            </body>
            </html>';
    }

    private function getStaffOnboardRejectedDocuments(array $data): array
    {
        $fields = [
            'ssc_doc_chk' => 'माध्यमिक (SSC)',
            'hsc_doc_chk' => 'उच्च माध्यमिक (HSC)',
            'graduate_doc_chk' => 'पदवी (Graduate Degree)',
            'post_graduate_doc_chk' => 'पदव्युत्तर पदवी (Post Graduate Degree)',
            'horizontalcertificate_doc_chk' => 'समांतर आरक्षण प्रमाणपत्र',
            'castecertificate_doc_chk' => 'जात प्रमाणपत्र',
            'validcastecertificate_doc_chk' => 'जात वैधता प्रमाणपत्र',
            'adv_approval_doc_chk' => 'जाहिरात मंजूरी पत्र',
            'advertisement_doc_chk' => 'जाहिरात',
            'signature_doc_chk' => 'उमेदवारांच्या स्वाक्षरीची यादी',
            'marking_doc_chk' => 'उमेदवार गुणांकन',
            'resolution_doc_chk' => 'संस्थेचा ठराव',
            'order_doc_chk' => 'आदेश',
            'court_roster_doc_chk' => 'रोस्टर (Roster)',
            'court_order_doc_chk' => 'न्यायालयीन आदेश',
            'no_post_vacant' => 'पद रिक्त नाही',
        ];
        $selected = [];
        foreach ($fields as $field => $label) {
            if (!empty($data[$field])) {
                $selected[] = $label;
            }
        }
        return $selected;
    }

     private function addApplicationLog(
        int $appId,
        string $appStage,
        int $createdBy,
        ?string $stageRemark = null,
        ?string $stageDoc = null,
        int $appStageMode = 0
    ): bool {

        $staffOnboardApplicationLogsTable =
            TableRegistry::getTableLocator()->get(
                'StaffOnboardApplicationLogs'
            );
        $transactionId = time();            
        $log = $staffOnboardApplicationLogsTable->newEntity([
            'app_id'          => $appId,
            'app_stage'       => $appStage,
            'stage_remark'    => $stageRemark,
            'created_by'      => $createdBy,
            'created_at'      => time(),
            'transaction_id' => $transactionId,
            'stage_doc'      => $stageDoc,
            'app_stage_mode' => $appStageMode,
        ]);

        return (bool)$staffOnboardApplicationLogsTable->save($log);
    }

 
     public function staffOnboardForward()
    {
        $this->Authorization->skipAuthorization();
        $this->request->allowMethod(['post', 'ajax']);
        $data = $this->request->getData();
        $files = $this->request->getUploadedFiles();
        $identity = $this->request->getAttribute('identity');
        $userId = $identity ? $identity->getIdentifier() : null; 
        $connection = ConnectionManager::get('default');
        $connection->begin();

        try {
            $StaffOnboardingAppointmentsTable = TableRegistry::getTableLocator()->get('StaffOnboardingAppointments');            
            if (!empty($data['app_id'])) {
                $onboard = $StaffOnboardingAppointmentsTable->get($data['app_id']);
            }else{
                return $this->response
                            ->withType('application/json')
                            ->withStringBody(json_encode([
                                'success' => false,
                                'message' => 'Invalid Application ID'
                            ]));
            }

            if($onboard->id < 1){
                return $this->response
                            ->withType('application/json')
                            ->withStringBody(json_encode([
                                'success' => false,
                                'message' => 'Invalid Application'
                            ]));
            }
            
          
            $staffData = [               
                'status'            => 'Forwarded',
                'remark'            => trim($data['remark'] ?? '')

            ];
           
            $onboard = $StaffOnboardingAppointmentsTable->patchEntity($onboard, $staffData);

            if ($onboard->hasErrors()) {
                $connection->rollback();
                return $this->response
                    ->withType('application/json')
                    ->withStringBody(json_encode([
                        'success' => false,
                        'message' => 'Unable to upload file'
                    ]));
            }

            if (!$StaffOnboardingAppointmentsTable->save($onboard)) {
                $connection->rollback();
                return $this->response
                    ->withType('application/json')
                    ->withStringBody(json_encode([
                        'success' => false,
                        'message' => 'Unable to forward Staff Onboarding application'
                    ]));
            }

     
            if (!$this->addApplicationLog(
                                   $onboard->id,
                                    'forword',
                                    $userId,
                                    $data['forword_remark'] ?? null,
                                    $fileName ?? null,
                                )) {
                throw new \RuntimeException('Unable to save approval document in application log');
            }

            
            $connection->commit();
            return $this->response
                ->withType('application/json')
                ->withStringBody(json_encode([
                    'success' => true,
                    'id' => $onboard->id,
                    'message' => 'Staff Onboarding application forwarded successfully'
                ]));

           

        } catch (\Throwable $e) {
            $connection->rollback();

            return $this->response
                ->withStatus(422)
                ->withType('application/json')
                ->withStringBody(json_encode([
                    'status' => false,
                    'error' => $e->getMessage()
                ]));
        }
    }


     public function headerUpload()
    {
        $this->Authorization->skipAuthorization();
        $this->viewBuilder()->setLayout('recruit/division');

        if (!$this->request->is('post')) {
            $headerFilesTable = $this->fetchTable('HeaderFiles');
            $headerFile = $headerFilesTable->find()
                ->where([
                    'user_id' => (int)$this->user_id,
                    'is_active' => true,
                ])
                ->order(['created_at' => 'DESC'])
                ->first();

            if ($headerFile) {
                $storage = new EsdlStorageService();
                $headerFile->set('preview_url', $storage->signedUrl($headerFile->storage_path));
            }

            $this->set('headerFile', $headerFile);
            return;
        }

        $file = $this->request->getUploadedFile('header_file');
        $title = trim((string)$this->request->getData('header_title'));
        $allowedMimeTypes = ['image/png', 'image/jpeg', 'application/pdf'];
        $allowedExtensions = ['png', 'jpg', 'jpeg', 'pdf'];
        $maxFileSize = 2 * 1024 * 1024;

        if (!$file || $file->getError() !== UPLOAD_ERR_OK) {
            $this->Flash->error('Please select a valid file.');
            return;
        }

        $originalName = basename((string)$file->getClientFilename());
        $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
        $mimeType = (string)$file->getClientMediaType();
        $fileSize = (int)$file->getSize();

        if (!in_array($mimeType, $allowedMimeTypes, true)
            || !in_array($extension, $allowedExtensions, true)
            || $fileSize <= 0
            || $fileSize > $maxFileSize
        ) {
            $this->Flash->error('Only PNG, JPG, JPEG, and PDF files up to 2 MB are allowed.');
            return;
        }

        $temporaryPath = $file->getStream()->getMetadata('uri');
        $checksum = hash_file('sha256', $temporaryPath);
        $safeName = preg_replace('/[^A-Za-z0-9._-]/', '_', $originalName);
        $storagePath = 'district/headers/' . $this->user_id;

        try {
            $storage = new EsdlStorageService();
            $storedPath = $storage->upload($file, $storagePath);

            $connection = ConnectionManager::get('default');
            $connection->begin();

            $headerFilesTable = $this->fetchTable('HeaderFiles');
            $headerFilesTable->updateAll(
                ['is_active' => false, 'updated_at' => FrozenTime::now()],
                ['user_id' => (int)$this->user_id, 'is_active' => true]
            );

            $headerFile = $headerFilesTable->newEntity([
                'user_id' => (int)$this->user_id,
                'title' => $title !== '' ? $title : pathinfo($originalName, PATHINFO_FILENAME),
                'original_name' => $originalName,
                'stored_name' => $safeName,
                'storage_path' => $storedPath,
                'mime_type' => $mimeType,
                'file_extension' => $extension,
                'file_size' => $fileSize,
                'file_checksum' => $checksum,
                'is_active' => true,
            ]);

            if (!$headerFilesTable->save($headerFile)) {
                $connection->rollback();
                $this->Flash->error('Unable to save the header file.');
                return;
            }

            $connection->commit();
            $this->Flash->success('Header file uploaded successfully.');
            return $this->redirect(['action' => 'headerUpload']);
        } catch (\Throwable $exception) {
            if (isset($connection) && $connection->inTransaction()) {
                $connection->rollback();
            }

            error_log('headerUpload failed: ' . $exception->getMessage());
            $this->Flash->error('Unable to upload the header file.');
        }
    }

    public function headerDelete()
    {
        $this->Authorization->skipAuthorization();
        $this->request->allowMethod(['post', 'ajax']);

        $headerFilesTable = $this->fetchTable('HeaderFiles');
        $headerFile = $headerFilesTable->find()
            ->where([
                'id' => (int)$this->request->getData('id'),
                'user_id' => (int)$this->user_id,
                'is_active' => true,
            ])
            ->first();

        if (!$headerFile) {
            $this->Flash->error('Header file not found.');
            return $this->redirect(['action' => 'headerUpload']);
        }

        try {
            $storage = new EsdlStorageService();
            $storage->delete($headerFile->storage_path);
        } catch (\Throwable $exception) {
            error_log('headerDelete storage cleanup failed: ' . $exception->getMessage());
        }

        $headerFile->set('is_active', false);
        if ($headerFilesTable->save($headerFile)) {
            $this->Flash->success('Header file deleted successfully.');
        } else {
            $this->Flash->error('Unable to delete the header file.');
        }

        return $this->redirect(['action' => 'headerUpload']);
    }
    

     public function staffOnboardGenrateFile()
    {
        $this->Authorization->skipAuthorization();
        $this->request->allowMethod(['post', 'ajax']);
        $data = $this->request->getData();
        $files = $this->request->getUploadedFiles();
        $identity = $this->request->getAttribute('identity');
        $userId = $identity ? $identity->getIdentifier() : null;
        $connection = ConnectionManager::get('default');
        $connection->begin();
        $fileName = null;
        $appId = $data['app_id'] ?? null;

        if (empty($appId)) {
            return $this->response
                ->withStatus(400)
                ->withType('application/json')
                ->withStringBody(json_encode([
                    'success' => false,
                    'message' => 'Application ID is required',
                ]));
        }

        return $this->generateApprovalLetter((int)$appId);
    }


    public function generateApprovalLetter($appId)
    {
        $this->autoRender = false;

        try {
            $appId = (int)$appId;
            if ($appId <= 0) {
                throw new \InvalidArgumentException('Invalid application ID');
            }

            $appointmentsTable = TableRegistry::getTableLocator()->get('StaffOnboardingAppointments');

        $appointment = $appointmentsTable->find()
            ->contain(['StaffOnboardingDocuments'])
            ->where(['id' => (int)$appId])
            ->first();

            $casteCategoriesTable = TableRegistry::getTableLocator()->get('CasteCategories');

        // Get Original Category
        $originalCategory = null;
        if (!empty($appointment->original_category)) {
            $originalCategory = $casteCategoriesTable->find()
                ->where(['code' => $appointment->original_category])
                ->first();
        }

        $originalCategoryName = $originalCategory ? $originalCategory->category_name: '-';

        $documents = $appointment->staff_onboarding_documents ?? [];
            $qualificationStr = '';
            foreach ($documents as $doc) {
                if($doc->document_type=='ssc'){
                    $qualificationStr .= 'माध्यमिक (SSC), ';

                }
                if($doc->document_type=='hsc'){
                    $qualificationStr .= 'उच्च माध्यमिक (HSC), ';
                }
                if($doc->document_type=='graduate'){
                    $qualificationStr .= 'पदवी (Graduate Degree), ';
                }
                if($doc->document_type=='post_graduate'){
                    $qualificationStr .= 'पदव्युत्तर पदवी (Post Graduate Degree), ';
                }
            }
            $qualificationStr = rtrim($qualificationStr, ', ');

            $postAdvertisementVacanciesTable = TableRegistry::getTableLocator()->get('PostAdvertisementVacancies');
            $postAdvertisementVacancy = $postAdvertisementVacanciesTable->find()
                            ->where(['id' => $appointment->staff_id])
                            ->first();
            $postAdvertisementTable = TableRegistry::getTableLocator()->get('PostAdvertisement');
            $postAdvertisement = $postAdvertisementTable->find()
                            ->where(['id' => $postAdvertisementVacancy->post_advertisement_id])
                            ->first();               

            $staffName = 'श्री. अमोल रमेश पाटील';
            $orderDate = '24-08-2026';
            $post = 'सहाय्यक शिक्षक';
            $proposalNumber = sprintf('NG2G-TRFR-%s-%06d', date('Y'), $appId);
            $proposalDate = '15-08-2026';

            $sansthaCode = '';
            $sansthaName = '';
            $schoolCode = '';
            $sansthaName = 'श्री शिवाजी हायस्कूल व कनिष्ठ महाविद्यालय, कोल्हापूर';

            $sourceAided = 'विना अनुदानित';
            $targetAided = 'अंशतः अनुदानित (२० टक्के)';
            $unaidedTimeFrame = 'विना अनुदान सेवा कालावधी';
            $educationQualification = 'शैक्षणिक पात्रता';
            $payScale = 'वेतनश्रेणी';
            $unaidedOrderDate = 'अनुदानित वरील नेमणुक दिनांक';
            $remark = 'शेरा';
            $status = 'मान्य';

            $refNo = 'जा.क्र.: शिसंमा-' . date('Y') . "/विना-अनु बदली आदेश/" . $staffName . "/" . sprintf('%06d', $appId);
            $letterData = [
                'ref_no' => $refNo,
                'letter_date' => $orderDate,
                'division_name' => 'पुणे',
                'proposal_number' => $proposalNumber,
                'proposal_date' => $proposalDate,
                'teacher_name' => $staffName,
                'designation' => $post,
                'sanstha_code' => $sansthaCode,
                'sanstha_name' => $sansthaName,
                'school_code' => $schoolCode,
                'school_name' => $sansthaName,
                'source_aided' => $sourceAided,
                'target_aided' => $targetAided,
                'unaided_time_frame' => $unaidedTimeFrame,
                'education_qualification' => $educationQualification,
                'pay_scale' => $payScale,
                'unaided_order_date' => $unaidedOrderDate,
                'remark' => $remark,
                'status' => $status,
                'staffRows' => [[
                    'sanstha_name' =>$postAdvertisement->institution_name,
                    'sanstha_code' =>$postAdvertisement->institution_code,
                    'name' => $appointment->candidate_name,
                    'designation' => $postAdvertisementVacancy ? $postAdvertisementVacancy->post_name : '-',
                    'gender' => $appointment->gender,
                    'married_status'=>'married',
                    'dob_date' => $appointment->dob_date,
                    'qualification' => $qualificationStr,
                    'caste_category' => $originalCategoryName,                    
                    'appointment_date' => $appointment->appointment_date,
                    'eo_date' => $appointment->eo_date,
                    'pay_scale' => $postAdvertisementVacancy ? $postAdvertisementVacancy->pay_scale : '-',
                    'approval_type' => $appointment->approval_type,
                    'remark' => $appointment->remark,
                ]],
            ];

            $uploadDir = WWW_ROOT . 'uploads' . DS . 'staffonboarding' . DS . 'approve' . DS;
            $qrcodeDir = $uploadDir . 'qrcodes' . DS;

            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0777, true);
            }

            if (!is_dir($qrcodeDir)) {
                mkdir($qrcodeDir, 0777, true);
            }

            $endPoint = 'uploads/staffonboarding/approve/dyd_staff_order_' . $appId . '.pdf';
            $outputPath = WWW_ROOT . $endPoint;
            $tempHtmlPath = $uploadDir . 'temp_dyd_approval_letter.html';

            $basePath = $this->request->getAttribute('base') ?? '';
            $fullUrl = $this->request->scheme() . '://' . $this->request->host() . $basePath . '/' . $endPoint;

            $letterData['app_id'] = $appId;
            $letterData['targetAppUrl'] = $fullUrl;
            $letterData['targetQRUrl'] = $this->request->scheme() . '://' . $this->request->host() . $basePath . '/uploads/staffonboarding/approve/qrcodes/dyd_staff_order_' . $appId . '.png';
            $letterData['targetQRPath'] = $qrcodeDir . 'dyd_staff_order_' . $appId . '.png';

            //$this->generateQRCode($fullUrl, $appId);
            $html = $this->normalizeMarathiText($this->renderApprovalLetterViewContent($letterData));


            //echo "<pre>";print_r($html);exit;

            $writeResult = file_put_contents($tempHtmlPath, $html);
            if ($writeResult === false) {
                throw new \RuntimeException('Unable to write temporary approval letter HTML.');
            }

            $wkhtmltopdfBinary = $this->findWkhtmltopdfBinary();
            if ($wkhtmltopdfBinary === null) {
                throw new \RuntimeException('wkhtmltopdf is not installed or not available in PATH.');
            }

            $cmd = sprintf(
                '%s --enable-local-file-access --encoding UTF-8 --page-size A4 --orientation Portrait --margin-top 12mm --margin-right 12mm --margin-bottom 12mm --margin-left 12mm %s %s',
                escapeshellarg($wkhtmltopdfBinary),
                escapeshellarg($tempHtmlPath),
                escapeshellarg($outputPath)
            );

            exec($cmd . ' 2>&1', $output, $statusCode);

            if ($statusCode !== 0 || !file_exists($outputPath)) {
                $error = implode("\n", $output);
                throw new \RuntimeException('PDF generation failed: ' . $error);
            }

            return $this->response
                ->withType('application/json')
                ->withStringBody(json_encode([
                    'success' => true,
                    'url' => $fullUrl,
                    'staffId' => $appId,
                    'path' => $outputPath,
                    'message' => 'Approval letter generated successfully',
                ]));
        } catch (\Throwable $e) {
            error_log('generateApprovalLetter failed: ' . $e->getMessage());

            return $this->response
                ->withStatus(500)
                ->withType('application/json')
                ->withStringBody(json_encode([
                    'success' => false,
                    'message' => $e->getMessage(),
                ]));
        }
    }

private function findWkhtmltopdfBinary(): ?string
{
    $candidates = [
        'C:\\Program Files\\wkhtmltopdf\\bin\\wkhtmltopdf.exe',
        'C:\\Program Files (x86)\\wkhtmltopdf\\bin\\wkhtmltopdf.exe',
        'wkhtmltopdf', 
        'C:\\wkhtmltopdf\\bin\\wkhtmltopdf.exe',
    ];

    foreach ($candidates as $candidate) {
            if (empty($candidate)) {
                continue;
            }

            if (is_executable($candidate) || is_file($candidate)) {
                return $candidate;
            }

            $command = strtoupper(substr(PHP_OS, 0, 3)) === 'WIN'
                ? 'where "' . $candidate . '" 2>nul'
                : 'command -v "' . $candidate . '" 2>/dev/null';

            $result = @shell_exec($command);
            if (!empty($result)) {
                $path = trim((string) explode(PHP_EOL, $result)[0]);
                if ($path !== '') {
                    return $path;
                }
            }
        }

    return null;
}

    private function renderApprovalLetterViewContent($data): string
    {
        $base64ImageQR = '';
        if (!empty($data['targetQRPath']) && file_exists($data['targetQRPath'])) {
            $imageDataQR = base64_encode(file_get_contents($data['targetQRPath']));
            $base64ImageQR = 'data:image/png;base64,' . $imageDataQR;
        }

        $base64Image = $this->getActiveHeaderImageDataUri((int)$this->user_id);
        $staffRows = $data['staffRows'] ?? $data['staff_rows'] ?? [];
        $staffTableRows = '';

        if (empty($staffRows)) {
            $staffTableRows = '<tr><td colspan="10">कोणताही कर्मचारी डेटा उपलब्ध नाही.</td></tr>';
        } else {
            foreach ($staffRows as $index => $row) {
                $staffTableRows .= '<tr>
                    <td>' . h($index + 1) . '</td>
                    <td>' . h($row['sanstha_name'] ?? $row['sanstha_name'] ?? '—') . '</td>
                    <td>' . h($row['sanstha_code'] ?? $row['sanstha_code'] ?? '—') . '</td>
                    <td>' . h($row['name'] ?? $row['employee_name'] ?? '—') . '</td>
                    <td>' . h($row['designation'] ?? $row['post_name'] ?? '—') . '</td>
                    <td>' . h($row['gender'] ?? $row['gender'] ?? '—') . '</td>
                    <td>' . h($row['married_status'] ?? $row['married_status'] ?? '—') . '</td>                    
                    <td>' . h($row['dob_date'] ?? $row['dob_date'] ?? '—') . '</td>
                    <td>' . h($row['eo_date'] ?? '—') . '</td>
                    <td>' . h($row['eo_date'] ?? '—') . '</td>
                    <td>' . h($row['approval_type'] ?? $row['status'] ?? '—') . '</td>
                    <td>' . h($row['pay_scale'] ?? $row['salary_scale'] ?? '—') . '</td>                    
                    <td>' . h($row['remark'] ?? '—') . '</td>
                </tr>';
            }
        }

        $regularPath = WWW_ROOT . 'font' . DS . 'NotoSansDevanagari-Regular.ttf';
        $boldPath    = WWW_ROOT . 'font' . DS . 'NotoSansDevanagari-Bold.ttf';

        $regularUrl = 'file:///' . str_replace('\\', '/', $regularPath);
        $boldUrl    = 'file:///' . str_replace('\\', '/', $boldPath);

        $css = "
        @font-face {
            font-family: 'NotoDevanagari';
            src: url('{$regularUrl}') format('truetype');
            font-weight: normal;
        }
        @font-face {
            font-family: 'NotoDevanagari';
            src: url('{$boldUrl}') format('truetype');
            font-weight: bold;
        }";

        return '<!DOCTYPE html>
                <html lang="mr">
                <head>
                    <meta charset="UTF-8">
                    <style>
                        @page {
                            size: A4 portrait;
                            margin: 12mm;
                        }
                        body {
                            font-family: "Kokila", "Arial Unicode MS", "Noto Sans Devanagari","Mangal", sans-serif;
                            font-size: 24px;
                            line-height: 1.7;
                            margin: 0;
                            padding: 0;
                            color: #111;
                        }
                        .letter-page {
                            width: 100%;
                            box-sizing: border-box;
                        }
                        .indent {
                            display: inline-block;
                            margin-left: 20px;
                        }
                        .header-wrap {
                            text-align: center;
                            margin: 0 auto 12px auto;
                        }
                        .header-img {
                            display: block;
                            width: 100%;
                            height: auto;
                            margin: 0 auto 8px auto;
                        }
                        .letter-title {
                            font-size: 20px;
                            font-weight: 700;
                            text-align: center;
                            margin-top: 6px;
                            letter-spacing: 0.5px;
                        }
                        .approval-order-heading {
                            width: 100%;
                            box-sizing: border-box;
                            text-align: center;
                            font-family: inherit;
                            font-size: 24px;
                            font-weight: bold;
                            line-height: 1.5;
                            text-indent: 0;
                            margin: 10px 0 15px 0;
                            padding: 0;
                        }
                        .qrcode-img {
                            width: 300px;
                            border:2px solid #1da5bd;
                        }
                        .meta-table {
                            width: 100%;
                            border-collapse: collapse;
                            margin-bottom: 15px;
                        }
                        .meta-table td {
                            vertical-align: top;
                            padding: 2px 0;
                        }
                        .text-right {
                            text-align: right;
                        }
                        .recipient {
                            margin: 15px 0;
                            line-height: 1.6;
                        }
                        .subject-box {
                            font-weight: bold;
                            margin: 15px 0;
                            padding: 6px 10px;
                            background-color: #f4f4f4;
                            border-left: 3px solid #666;
                        }
                        .reference {
                            margin-bottom: 15px;
                        }
                        .content {
                            width: 100%;
                            box-sizing: border-box;
                            text-align: justify;
                            text-indent: 0;
                            margin-top: 15px;
                            line-height: 1.7;
                            overflow-wrap: break-word;
                        }

                        .content p {
                            width: 100%;
                            box-sizing: border-box;
                            margin: 10px 0;
                            padding: 0;
                            text-indent: 30px;
                            text-align: justify;
                            line-height: 1.7;
                            overflow-wrap: break-word;
                            word-wrap: break-word;
                        }

                        .content p b,
                        .content p strong {
                            font-family: inherit;
                            font-size: inherit;
                            line-height: inherit;
                            font-weight: bold;
                            vertical-align: baseline;
                            overflow-wrap: break-word;
                            word-wrap: break-word;
                        }
                        .signature-table {
                            width: 100%;
                            margin-top: 50px;
                            border-collapse: collapse;
                            page-break-inside: avoid;
                        }
                        .copy-section {
                            margin-top: 40px;
                            padding-top: 10px;
                            border-top: 1px dashed #aaa;
                            font-size: 13px;
                            page-break-inside: avoid;
                        }
                        .right {
                            float:right;
                        }
                        .signature-wrap {
                            width: 100%;
                            margin-top: 40px;
                            clear: both;
                        }
                        .signature-block {
                            float: right;
                            width: 260px;
                            text-align: right;
                            margin-top: 10px;
                            margin-bottom: 10px;
                        }
                        .signature {
                            text-align: right;
                            margin: 0;
                        }
                        .staff-approval-dsc-signature-block {
                            width: 260px;
                            margin-left: auto;
                            margin-top: 10px;
                            text-align: right;
                            page-break-inside: avoid;
                            break-inside: avoid;
                        }

                        .staff-approval-dsc-signature-label {
                            margin: 0;
                            text-align: right;
                        }

                        .staff-approval-dsc-signature-marker {
                            display: block;
                            font-family: Arial, sans-serif;
                            font-size: 8px;
                            line-height: 10px;
                            color: #ffffff;
                            white-space: nowrap;
                        }

                        .staff-approval-dsc-signature-area {
                            height: 75px;
                            width: 260px;
                            margin-left: auto;
                        }
                        .copy-to {
                            margin-top: 70px;
                            clear: both;
                            font-weight: 600;
                        }
                        table {
                            border-collapse: collapse;
                            width: 100%;
                            table-layout: fixed;
                        }
                        th, td {
                            border: 1px solid #000;
                            padding: 6px 4px;
                            vertical-align: top;
                            text-align: center;
                            word-wrap: break-word;
                        }
                        .content table,
                        .content th,
                        .content td {
                            text-indent: 0;
                            text-align: center;
                            vertical-align: top;
                            box-sizing: border-box;
                            overflow-wrap: break-word;
                            word-wrap: break-word;
                        }
                        .copy-recipient-list {
                            font-family: "DejaVu Sans", "Nirmala UI", "Mangal", "Arial Unicode MS", sans-serif;
                            font-size: 20px;
                            line-height: 1.4;
                            margin-top: 5px;
                            text-align: left;
                        }

                        .copy-recipient-list div {
                            margin: 0;
                            padding: 0;
                            line-height: 1.4;
                        }
                        /* Signature starts on next page */
                        .staff-approval-dsc-signature-block {
                            page-break-before: always;
                            break-before: page;
                            page-break-inside: avoid;
                            break-inside: avoid;
                        }
                        table th,
                        table td {
                            padding: 12px 5px !important;
                            line-height: 1.6;
                        }
                    </style>
                </head>
                <body>
                <div class="letter-page">
                    ' . (!empty($base64Image) ? '<div class="header-wrap"><img class="header-img" src="' . $base64Image . '">
                </div>' : '') . '
                <br>
                <div class="approval-order-heading">
                    आदेश :-
                </div>
                <br>
                    प्रति,
                
                <div>
                    <span class="indent">अध्यक्ष / सचिव, संबंधित संस्था,</span>
                </div>
                <div class="subject">
                    विषय :-शालार्थ प्रणालीमध्ये नांव समाविष्ट करण्याबाबत.
                </div>
                <div>
                    संदर्भ :-
                    <p>' . $this->transliterateToMarathi("१.शासन पत्र क्र.न्‍यायाप्र/२०२३/प्र.क्र.३०/टिएनटी-२ दि.२१.०२.२०२४.</p>
                    <p> २. शिक्षण संचालनालयाचे पत्रक्र.शिसंमा-२०२४/शिक्षकेत्‍तर/न्‍याप्र-५०५८/२१/टी-४/११७९ दि.०१.०३.२०२४. </p>
                    <p> ३. संचालनालयाचे पत्रक्र.शिसंमा/शिक्षकेत्‍तर पदभरती/कार्यासन टि-४/२५९२ दि.२८.०५.२०२५. </p>
                     <p> ४. शालेय शिक्षण व क्रीडा विभाग यांचे शासन निर्णय क्रमांक संकीर्ण-२०२६/प्र.क्र.२६६/ई- १७६८६६७/टीएनटी-१ दि.११.०८.२०२६. </p>
                    <p> ५. विभागीय शिक्षण उपसंचालक/शिक्षणाधिकारी यांचा प्रस्ताव दि.--- ") . ' </p>
                </div>

                <div>
                    <p>उपरोक्त संदर्भाधीन पत्रानुसार निर्देशित करण्यात येते की, संदर्भाधीन प्रस्तावामध्ये महाराष्ट्र हायस्कूल व ज्युनियर कॉलेज कोल्हापूर या शाळेतील नियुक्त अर्धवेळ शिक्षक / शिक्षण सेवक यांचे शालार्थ प्रणालीमध्ये नाव समाविष्ट करण्यासाठी प्रस्ताव सादर करण्यात आलेला होता. त्यास अनुसरून कार्यालय स्तरावर करण्यात आलेल्या छाननीअंती परिपूर्ण असलेल्या २ शिक्षकेतर कर्मचारी नावे शालार्थ प्रणालीमध्ये समाविष्ट करण्यास परवानगी देण्यात येत आहे.</p>
                    <p>शालार्थ प्रणालीमध्ये नाव समाविष्ट करण्यास मान्यता दिलेल्या २ शिक्षकेतर कर्मचारी माहिती त्यासोबत जोडलेल्या प्रपत्रातील १ ते १३ रकान्यामध्ये दर्शविण्यात आलेली आहे. सदर माहिती शालार्थ प्रणालीमध्ये नोंद करण्यात आलेली असून उर्वरित माहितीसाठी शाळेच्या लॉग इन ला उपलब्ध करून देण्यात आले आहे. उर्वरित माहिती शाळेने पूर्ण भरून अधीक्षक वेतन पथक, (माध्यमिक) यांच्या लॉग इन ला पाठवून मान्य करून घ्यावयाची आहे.</p>
                    <br>
                    <p> संबंधित कर्मचाऱ्यांची संपूर्ण माहिती भरल्यानंतर त्यांचे नाव शालार्थ प्रणालीतील वेतन देयकात समाविष्ट होईल.</p>
                    <p>सोबत प्रपत्र – १ ते १३ (२ शिक्षकेतर कर्मचारी)</p> 
                    <br>
                    <table style="width:100%; border:1px solid green; border-collapse: collapse;">
                        <tr>
                            <th colspan="13">शालार्थ प्रणालीमध्ये नाव समाविष्ट करण्यासाठी मान्य करण्यात आलेल्या कर्मचाऱ्यांची माहिती</th>
                        </tr>
                        <tr>
                            <th style="border:1px solid green; height: 80px; vertical-align: top;">अ.क्र.</th>
                            <th style="border:1px solid green; height: 80px; vertical-align: top;">शाळेचे नाव</th>
                            <th style="border:1px solid green; height: 80px; vertical-align: top;">शाळेचा शालार्थ कोड</th>
                            <th style="border:1px solid green; height: 80px; vertical-align: top;">शालार्थ प्रणालीमध्ये समाविष्ट करावयाच्या कर्मचाऱ्यांचे नाव </th>
                            <th style="border:1px solid green; height: 80px; vertical-align: top;">पदनाम</th>
                            <th style="border:1px solid green; height: 80px; vertical-align: top;">लिंग स्त्री/पुरुष</th>
                            <th style="border:1px solid green; height: 80px; vertical-align: top;">विवाहित/अविवाहित</th>
                            <th style="border:1px solid green; height: 80px; vertical-align: top;">जन्मतारीख</th>
                            <th style="border:1px solid green; height: 80px; vertical-align: top;">रुजू दिनांक</th>
                            <th style="border:1px solid green; height: 80px; vertical-align: top;">वेतनश्रेणी</th>
                            <th style="border:1px solid green; height: 80px; vertical-align: top;">ग्रेड पे</th>
                            <th style="border:1px solid green; height: 80px; vertical-align: top;">मूळ वेतन / मानधन</th>
                            <th style="border:1px solid green; height: 80px; vertical-align: top;">शेरा</th>
                        </tr>
                        <tr>
                            <td style="height: 80px; vertical-align: middle;">1</td>
                            <td style="height: 80px; vertical-align: middle;">2</td>
                            <td style="height: 80px; vertical-align: middle;">3</td>
                            <td style="height: 80px; vertical-align: middle;">4</td>
                            <td style="height: 80px; vertical-align: middle;">5</td>
                            <td style="height: 80px; vertical-align: middle;">6</td>
                            <td style="height: 80px; vertical-align: middle;">7</td>
                            <td style="height: 80px; vertical-align: middle;">8</td>
                            <td style="height: 80px; vertical-align: middle;">9</td>
                            <td style="height: 80px; vertical-align: middle;">10</td>
                            <td style="height: 80px; vertical-align: middle;">11</td>
                            <td style="height: 80px; vertical-align: middle;">12</td>
                            <td style="height: 80px; vertical-align: middle;">13</td>
                        </tr>
                        ' . $staffTableRows . '
                    </table>
                </div>
                <br>
                <div>  
                    <div class="staff-approval-dsc-signature-block" id="staff-approval-dsc-signature-position">
                        <p class="staff-approval-dsc-signature-label">स्वाक्षरी/-</p>
                        <span class="staff-approval-dsc-signature-marker">STAFF_APPROVAL_DSC_SIGNATURE_POSITION_2026</span>
                        <div class="staff-approval-dsc-signature-area"></div>
                    </div>
                    <p style="margin:0;">
                        प्रत -
                    </p>
                    <div class="copy-recipient-list">
                        <div>१. शिक्षणाधिकारी (माध्यमिक), जि. प.</div>
                        <div>२. अधीक्षक वेतन पथक व भविष्य निर्वाह निधी पथक (माध्यमिक)</div>
                        <div>३. शालार्थ पोर्टल</div>
                        <div>४. अध्यक्ष / सचिव</div>
                        <div>५. मुख्याध्यापक</div>
                        <div>६. संबंधित कर्मचारी</div>
                    </div>
                    <br>
                    <p style="margin:0;">
                        प्रत माहितीस्तव व कार्यवाहीस्तव-
                    </p>
                    <div class="copy-recipient-list">
                        <div>१. संबंधित विभागीय शिक्षण उपसंचालक.</div>
                        <div>२. संबंधित शिक्षणाधिकारी.</div>
                        <div>३. संबंधित अधिक्षक वेतन पथक भविष्‍य निर्वाह निधी.</div>
                    </div>
                    <br>
                    <p style="margin:0;">प्रत सविनय सादर-</p>
                    <div class="copy-recipient-list">
                        <div>१. मा.आयुक्त(शिक्षण) शिक्षण आयुक्तालय म.रा पुणे.</div>
                        <div>२. शिक्षण संचालक, (माध्यमिक व उच्च माध्यमिक) शिक्षण संचालनालय म.रा पुणे.</div>
                    </div>
                </div>
                <div style="clear:both;"></div>
                
            </body>
            </html>';
    }


    private function normalizeMarathiText(string $text): string
    {
        if (class_exists(\Normalizer::class)) {
            $normalized = \Normalizer::normalize($text, \Normalizer::FORM_C);
            if (is_string($normalized)) {
                $text = $normalized;
            }
        }

        return str_replace("्‍य", "्य", $text);
    }

    function transliterateToMarathi($text)
    {
        $eng = ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'];
        $mar = ['०', '१', '२', '३', '४', '५', '६', '७', '८', '९'];
        return str_replace($eng, $mar, (string)$text);
    }


     public function advertisementList()
    {
      
        $districtTable = TableRegistry::getTableLocator()->get('Districts');
        $districts = $districtTable->find()->all();
        $regionTable = TableRegistry::getTableLocator()->get('Regions');
        $regions = $regionTable->find()->all();

       $regiondistricts = $districtTable->find()
                            ->select(['code'])
                            ->where(['region_id' => $this->did])
                            ->all()
                            ->extract('code')
                            ->toList();

        $this->Authorization->skipAuthorization();
        $this->viewBuilder()->setLayout('recruit/division');

        $schoolsTable = TableRegistry::getTableLocator()->get('Schools');

        $schools = $schoolsTable->find()->where(['sanstha_code' => $this->username])
            ->all();

        $casteCategoriesTable = TableRegistry::getTableLocator()->get('CasteCategories');
        $casteCategoriesDetails = $casteCategoriesTable->find()->all();

        
        $horizontalCategoriesTable = TableRegistry::getTableLocator()->get('HorizontalCategories');
        $horizontalCategoriesDetails = $horizontalCategoriesTable->find()->all();
         
        $acYear = ["2025-26","2026-27"];
        $postWorkingTable = $this->fetchTable('PostWorking');

        $postAdvertisementTable = $this->fetchTable('PostAdvertisement');
        $ng2g = $postAdvertisementTable->getAdvertisementHSdistrictList(null, null, null, $regiondistricts);     
   Log::info("NG2G district List: " . json_encode($regiondistricts));
Log::info("NG2G Advertisement List: " . json_encode($ng2g->toArray()));
        $ddovacantTable = $this->fetchTable('DdoVacantMaster');    
        $PostAdvertisementVacanciesTable = $this->fetchTable('PostAdvertisementVacancies');
        $usedPostIds = $PostAdvertisementVacanciesTable->find()
                        ->select(['post_id'])
                        ->where(['post_id IS NOT' => null]);
                        
        $ddovacant = $ddovacantTable->find()
                       ->select([
                        'DdoVacantMaster.id',
                        'DdoVacantMaster.post_name',
                        'DdoVacantMaster.post_id',
                        'school_name' => 'schools.school_name',
                        'udise_code' => 'schools.udise_code',                       
                    ])  
                     ->enableAutoFields(true)
                    ->innerJoin(
                        ['Schools' => 'schools'],
                        'CAST(Schools.udise_code AS VARCHAR) = DdoVacantMaster.school_udise_code'
                    ) 
                    ->innerJoin(
                        ['Sansthas' => 'sansthas'],
                        'Schools.sanstha_code = Sansthas.code'
                    )  
                      ->where([
                        'DdoVacantMaster.id NOT IN' => $usedPostIds,
                    ])
                    /* ->where([
                        'Schools.sanstha_code' => $this->username,
                    ])*/ 
                    ->all();

        $approvedLogDocuments = [];
        $rejectLogDocuments = [];
          $returnLogDocuments = [];
        $applicationIds = array_map(static function ($post): int {
            return (int)$post->id;
        }, $ng2g->toArray());

        
        if ($applicationIds !== []) {
            $logsTable = TableRegistry::getTableLocator()->get('PostAdvertisementAuditLogs');
            $approvedLogs = $logsTable->find()
                ->select(['post_advertisement_id', 'stage_doc', 'created_at'])
                ->where([
                    'post_advertisement_id IN' => $applicationIds,
                    'new_status' => 'approved',
                    'stage_doc IS NOT' => null,
                ])
                ->order(['created_at' => 'DESC'])
                ->all();

            foreach ($approvedLogs as $approvedLog) {
                $approvedLogDocuments[(int)$approvedLog->post_advertisement_id] ??= $approvedLog->stage_doc;
            }

             $rejectLogs = $logsTable->find()
                ->select(['post_advertisement_id', 'stage_doc', 'created_at'])
                ->where([
                    'post_advertisement_id IN' => $applicationIds,
                    'new_status' => 'rejected',
                    'stage_doc IS NOT' => null,
                ])
                ->order(['created_at' => 'DESC'])
                ->all();

            
            foreach ($rejectLogs as $rejectLog) {
                $rejectLogDocuments[(int)$rejectLog->post_advertisement_id] ??= $rejectLog->stage_doc;
            }

             $returnLogs = $logsTable->find()
                ->select(['post_advertisement_id', 'stage_doc', 'created_at'])
                ->where([
                    'post_advertisement_id IN' => $applicationIds,
                    'new_status' => 'send_back_correction',
                    'stage_doc IS NOT' => null,
                ])
                ->order(['created_at' => 'DESC'])
                ->all();

            foreach ($returnLogs as $returnLog) {
                $returnLogDocuments[(int)$returnLog->post_advertisement_id] ??= $returnLog->stage_doc;
            }
        }

        //echo "<pre>";print_r($approvedLogDocuments);exit;
        $this->set('ddovacant', $ddovacant);               
        $this->set('ng2g', $ng2g);
        $this->set('schools', $schools);
        $this->set('casteCategories', $casteCategoriesDetails); 
        $this->set('horizontalCategories', $horizontalCategoriesDetails);        
        $this->set('districts', $districts);
        $this->set('regions', $regions);
        $this->set('approvedLogDocuments', $approvedLogDocuments);
        $this->set('rejectLogDocuments', $rejectLogDocuments);
        $this->set('returnLogDocuments', $returnLogDocuments);

    }


    
    public function advertisementPostApprovel(){

         $this->request->allowMethod(['post', 'ajax']);
        $data = $this->request->getData();
        $postAdvertisementId = $data['post_id'];
        $action = strtolower(trim($data['action'] ?? ''));
        $forwardReason = trim($data['remark'] ?? '');
       

          // Validate post_id
        if (empty($postAdvertisementId)) {
            return $this->response
                ->withType('application/json')
                ->withStatus(400)
                ->withStringBody(json_encode([
                    'success' => false,
                    'message' => 'Post ID is required'
                ]));
        }

        if ($action === 'reject') {
            return $this->response
                ->withType('application/json')
                ->withStatus(400)
                ->withStringBody(json_encode([
                    'success' => false,
                    'message' => 'Refresh the page and use the rejection PDF review and DSC signing process before submitting.'
                ]));
        }

        // Convert action to database status
        $statusMap = [
            'approve' => 'approved',
        ];

        // Validate action
        if (!isset($statusMap[$action])) {
            return $this->response
                ->withType('application/json')
                ->withStatus(400)
                ->withStringBody(json_encode([
                    'success' => false,
                    'message' => 'Invalid action'
                ]));
        }

        $newStatus = $statusMap[$action];

        // Find advertisement
         $postAdvertisementTable = $this->fetchTable('PostAdvertisement');

        $postAdvertisement = $postAdvertisementTable->find()
            ->where([
                'id' => $postAdvertisementId
            ])
            ->first();

        // Check record exists
        if (!$postAdvertisement) {
            return $this->response
                ->withType('application/json')
                ->withStatus(404)
                ->withStringBody(json_encode([
                    'success' => false,
                    'message' => 'Advertisement not found'
                ]));
        }

        $previousStatus = $postAdvertisement->status;

        // Save reject reason
        if ($action === 'reject') {
            $postAdvertisement->reject_reason = $rejectReason;
        }
        
         $identity = $this->request->getAttribute('identity');

        $userId = $identity
            ? $identity->getIdentifier()
            : null;

        $stage_doc = null;
        if ($action === 'approve') {
            $stage_doc = $this->generateAdvertisementApprovalPdf($postAdvertisementId);
            if ($stage_doc === null) {
                return $this->response
                    ->withType('application/json')
                    ->withStatus(500)
                    ->withStringBody(json_encode([
                        'success' => false,
                        'message' => 'Unable to generate the approval document'
                    ]));
            }
        }

        // Persist approval only after the document has been generated.
        $postAdvertisement->status = $newStatus;

        // Save
        if ($postAdvertisementTable->save($postAdvertisement)) {

            $messages = [
                'approved' => 'Application Approved successfully',
                //'send_back_correction' => 'Application sent back for correction successfully',
                //'request_clarification' => 'Clarification requested successfully'
            ];

            $this->createAdvertisementAudit(
                    $postAdvertisementId,
                    $userId,
                    $action,
                    $previousStatus,
                    $newStatus,
                    $forwardReason,
                    1,
                    $stage_doc
                );

            return $this->response
                ->withType('application/json')
                ->withStringBody(json_encode([
                    'success' => true,
                    'data' => [
                        'post_id' => $postAdvertisementId,
                        'action' => $action,
                        'status' => $newStatus
                    ],
                    'message' => $messages[$newStatus]
                ]));
        }

        // Save failed
        return $this->response
            ->withType('application/json')
            ->withStatus(500)
            ->withStringBody(json_encode([
                'success' => false,
                'message' => 'Failed to update application status',
                'errors' => $postAdvertisement->getErrors()
            ]));
        
   

    }

    public function advertisementRejectPrepare()
    {
        $this->request->allowMethod(['post', 'ajax']);

        $postAdvertisementId = filter_var(
            $this->request->getData('post_id'),
            FILTER_VALIDATE_INT
        );
        $rejectReason = trim((string)$this->request->getData('reject_reason'));

        if (!$postAdvertisementId || $rejectReason === '') {
            return $this->response
                ->withType('application/json')
                ->withStatus(400)
                ->withStringBody(json_encode([
                    'success' => false,
                    'message' => 'Advertisement ID and rejection reason are required.'
                ]));
        }

        $postAdvertisement = $this->fetchTable('PostAdvertisement')->find()
            ->where([
                'id' => $postAdvertisementId,
                'status' => 'forwarded_dyd_ad',
            ])
            ->first();

        if (!$postAdvertisement) {
            return $this->response
                ->withType('application/json')
                ->withStatus(409)
                ->withStringBody(json_encode([
                    'success' => false,
                    'message' => 'This advertisement is no longer awaiting a Division decision.'
                ]));
        }

        $pdfPath = $this->generateAdvertisementRejectPdf($postAdvertisementId, $rejectReason);
        if ($pdfPath === null) {
            return $this->response
                ->withType('application/json')
                ->withStatus(500)
                ->withStringBody(json_encode([
                    'success' => false,
                    'message' => 'Unable to generate the rejection document.'
                ]));
        }

        $basePath = $this->request->getAttribute('base') ?? '';
        $pdfUrl = $this->request->scheme() . '://' . $this->request->host()
            . $basePath . '/' . ltrim($pdfPath, '/');
        $pdfUrl .= '?v=' . filemtime(WWW_ROOT . str_replace('/', DS, $pdfPath));

        return $this->response
            ->withType('application/json')
            ->withStringBody(json_encode([
                'success' => true,
                'url' => $pdfUrl,
                'post_id' => $postAdvertisementId,
            ]));
    }

    public function advertisementPostApprovelDYD()
    {
        $this->request->allowMethod(['post', 'ajax']);

        $postAdvertisementId = filter_var(
            $this->request->getData('post_id'),
            FILTER_VALIDATE_INT
        );
        $action = strtolower(trim((string)$this->request->getData('action')));
        $rawReason = $action === 'correction'
            ? $this->request->getData('remark')
            : $this->request->getData('reject_reason');
        $reason = is_string($rawReason) ? trim($rawReason) : '';
        $signedPdfData = $this->request->getData('signed_pdf_data');

        if (!$postAdvertisementId || !in_array($action, ['reject', 'correction'], true)) {
            return $this->response
                ->withType('application/json')
                ->withStatus(400)
                ->withStringBody(json_encode([
                    'success' => false,
                    'message' => 'A valid advertisement ID and decision action are required.'
                ]));
        }

        if (
            $reason === ''
            || ($action === 'correction' && mb_strlen($reason) > 5000)
            || !is_string($signedPdfData)
            || trim($signedPdfData) === ''
        ) {
            return $this->response
                ->withType('application/json')
                ->withStatus(400)
                ->withStringBody(json_encode([
                    'success' => false,
                    'message' => $action === 'correction'
                        ? 'Enter the correction remark and sign the return PDF before submitting.'
                        : 'Sign the rejection PDF and enter its reason before submitting.'
                ]));
        }

        $base64Pdf = preg_replace(
            '/^data:application\/pdf;base64,/i',
            '',
            trim($signedPdfData)
        );
        $pdfBytes = base64_decode($base64Pdf, true);
        if (
            $pdfBytes === false
            || strlen($pdfBytes) > 20 * 1024 * 1024
            || substr($pdfBytes, 0, 5) !== '%PDF-'
        ) {
            return $this->response
                ->withType('application/json')
                ->withStatus(400)
                ->withStringBody(json_encode([
                    'success' => false,
                    'message' => 'Signed PDF data is invalid or exceeds 20 MB.',
                ]));
        }

        $postAdvertisementTable = $this->fetchTable('PostAdvertisement');
        $postAdvertisement = $postAdvertisementTable->find()
            ->where([
                'id' => $postAdvertisementId,
                'status' => 'forwarded_dyd_ad',
            ])
            ->first();

        if (!$postAdvertisement) {
            return $this->response
                ->withType('application/json')
                ->withStatus(409)
                ->withStringBody(json_encode([
                    'success' => false,
                    'message' => 'This advertisement is no longer awaiting a Division decision.'
                ]));
        }

        $documentDirectory = $action === 'correction' ? 'advreturn' : 'advtreject';
        $signedPdfDirectory = WWW_ROOT . 'uploads' . DS . 'staffonboarding' . DS . $documentDirectory . DS;
        if (
            !is_dir($signedPdfDirectory)
            && !mkdir($signedPdfDirectory, 0775, true)
            && !is_dir($signedPdfDirectory)
        ) {
            return $this->response
                ->withType('application/json')
                ->withStatus(500)
                ->withStringBody(json_encode([
                    'success' => false,
                    'message' => 'Unable to create signed PDF directory',
                ]));
        }

        $signedPdfFileName = sprintf(
            'advt_division_%s_signed_%d_%s.pdf',
            $action === 'correction' ? 'return' : 'reject',
            $postAdvertisementId,
            bin2hex(random_bytes(4))
        );
        $signedPdfPath = 'uploads/staffonboarding/' . $documentDirectory . '/' . $signedPdfFileName;
        $signedPdfAbsolutePath = $signedPdfDirectory . $signedPdfFileName;
        $bytesWritten = file_put_contents($signedPdfAbsolutePath, $pdfBytes, LOCK_EX);
        if ($bytesWritten !== strlen($pdfBytes)) {
            return $this->response
                ->withType('application/json')
                ->withStatus(500)
                ->withStringBody(json_encode([
                    'success' => false,
                    'message' => 'Unable to save signed PDF',
                ]));
        }

        $identity = $this->request->getAttribute('identity');
        $userId = $identity ? (int)$identity->getIdentifier() : null;
        $previousStatus = $postAdvertisement->status;
        $newStatus = $action === 'correction' ? 'send_back_correction' : 'rejected';
        $postAdvertisement->status = $newStatus;
        if ($action === 'correction') {
            $postAdvertisement->remark = $reason;
        } else {
            $postAdvertisement->reject_reason = $reason;
        }

        try {
            $postAdvertisementTable->getConnection()->transactional(function () use (
                $postAdvertisementTable,
                $postAdvertisement,
                $postAdvertisementId,
                $userId,
                $action,
                $previousStatus,
                $newStatus,
                $reason,
                $signedPdfPath
            ): void {
                if (!$postAdvertisementTable->save($postAdvertisement)) {
                    throw new \RuntimeException(
                        'Unable to save the advertisement decision: '
                        . json_encode($postAdvertisement->getErrors())
                    );
                }

                if (!$this->createAdvertisementAudit(
                    (int)$postAdvertisementId,
                    $userId,
                    $action,
                    $previousStatus,
                    $newStatus,
                    $reason,
                    1,
                    $signedPdfPath
                )) {
                    throw new \RuntimeException(
                        'Unable to save the signed advertisement decision PDF to the audit history.'
                    );
                }
            });
        } catch (\Throwable $exception) {
            if (is_file($signedPdfAbsolutePath)) {
                unlink($signedPdfAbsolutePath);
            }
            error_log('advertisementPostApprovelDYD failed: ' . $exception->getMessage());

            return $this->response
                ->withType('application/json')
                ->withStatus(500)
                ->withStringBody(json_encode([
                    'success' => false,
                    'message' => 'Failed to save the advertisement decision and signed PDF.'
                ]));
        }

        return $this->response
            ->withType('application/json')
            ->withStringBody(json_encode([
                'success' => true,
                'data' => [
                    'post_id' => $postAdvertisementId,
                    'action' => $action,
                    'status' => $newStatus
                ],
                'message' => $action === 'correction'
                    ? 'Application sent back for correction successfully'
                    : 'Application Rejected successfully'
            ]));
    }

    
private function generateAdvertisementRejectPdf($appId, $rejectReason): ?string
    {
        $this->autoRender = false;

        try {
            $appId = (int)$appId;
            if ($appId <= 0) {
                throw new \InvalidArgumentException('Invalid application ID');
            }

            $staffName = 'श्री. अमोल रमेश पाटील';
            $orderDate = '24-08-2026';
            $post = 'सहाय्यक शिक्षक';
            $proposalNumber = sprintf('NG2G-TRFR-%s-%06d', date('Y'), $appId);
            $proposalDate = '15-08-2026';

            $sansthaCode = '';
            $sansthaName = '';
            $schoolCode = '';
            $sansthaName = 'श्री शिवाजी हायस्कूल व कनिष्ठ महाविद्यालय, कोल्हापूर';

            $sourceAided = 'विना अनुदानित';
            $targetAided = 'अंशतः अनुदानित (२० टक्के)';
            $unaidedTimeFrame = 'विना अनुदान सेवा कालावधी';
            $educationQualification = 'शैक्षणिक पात्रता';
            $payScale = 'वेतनश्रेणी';
            $unaidedOrderDate = 'अनुदानित वरील नेमणुक दिनांक';
            $remark = 'शेरा';
            $status = 'मान्य';

            $refNo = 'जा.क्र.: शिसंमा-' . date('Y') . "/विना-अनु बदली आदेश/" . $staffName . "/" . sprintf('%06d', $appId);
            $letterData = [
                'ref_no' => $refNo,
                'letter_date' => $orderDate,
                'division_name' => 'पुणे',
                'proposal_number' => $proposalNumber,
                'proposal_date' => $proposalDate,
                'teacher_name' => $staffName,
                'designation' => $post,
                'sanstha_code' => $sansthaCode,
                'sanstha_name' => $sansthaName,
                'school_code' => $schoolCode,
                'school_name' => $sansthaName,
                'source_aided' => $sourceAided,
                'target_aided' => $targetAided,
                'unaided_time_frame' => $unaidedTimeFrame,
                'education_qualification' => $educationQualification,
                'pay_scale' => $payScale,
                'unaided_order_date' => $unaidedOrderDate,
                'remark' => $remark,
                'status' => $status,
            ];

            $uploadDir = WWW_ROOT . 'uploads' . DS . 'staffonboarding' . DS . 'advtreject' . DS;
            $qrcodeDir = $uploadDir . 'qrcodes' . DS;

            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0777, true);
            }

            if (!is_dir($qrcodeDir)) {
                mkdir($qrcodeDir, 0777, true);
            }

            $endPoint = 'uploads/staffonboarding/advtreject/advt_dyd_order_reject_' . $appId . '.pdf';
            $outputPath = WWW_ROOT . $endPoint;
            $tempHtmlPath = $uploadDir . 'temp_advt_dyd_reject_letter.html';

            $basePath = $this->request->getAttribute('base') ?? '';
            $fullUrl = $this->request->scheme() . '://' . $this->request->host() . $basePath . '/' . $endPoint;

            $vacancyData = $this->fetchTable('PostAdvertisementVacancies')
                    ->getVacanciesByAdvertisement($appId);

            $letterData['app_id'] = $appId;
            $letterData['Datalist'] = $vacancyData;
            $letterData['rejectReason'] = $rejectReason;
            $letterData['targetAppUrl'] = $fullUrl;
            $letterData['targetQRUrl'] = $this->request->scheme() . '://' . $this->request->host() . $basePath . '/uploads/staffonboarding/advtreject/qrcodes/advt_dyd_order_reject_' . $appId . '.png';
            $letterData['targetQRPath'] = $qrcodeDir . 'advt_dyd_order_reject_' . $appId . '.png';

            //$this->generateQRCode($fullUrl, $appId);
            $html = $this->renderAdvertisementRejectLetterViewContent($letterData);

            $writeResult = file_put_contents($tempHtmlPath, $html);
            if ($writeResult === false) {
                throw new \RuntimeException('Unable to write temporary reject letter HTML.');
            }

            $wkhtmltopdfBinary = $this->findWkhtmltopdfBinary();
            if ($wkhtmltopdfBinary === null) {
                throw new \RuntimeException('wkhtmltopdf is not installed or not available in PATH.');
            }

            $cmd = sprintf(
                '%s --enable-local-file-access --encoding UTF-8 --page-size A4 %s %s',
                escapeshellarg($wkhtmltopdfBinary),
                escapeshellarg($tempHtmlPath),
                escapeshellarg($outputPath)
            );

            exec($cmd . ' 2>&1', $output, $statusCode);

            if ($statusCode !== 0 || !file_exists($outputPath)) {
                $error = implode("\n", $output);
                throw new \RuntimeException('PDF generation failed: ' . $error);
            }

            return $endPoint;
            
        } catch (\Throwable $e) {
            error_log('generateRejectLetter failed: ' . $e->getMessage());
            return null;
        }
    }


    private function renderAdvertisementRejectLetterViewContent($data): string
    {
        $base64ImageQR = '';
        if (!empty($data['targetQRPath']) && file_exists($data['targetQRPath'])) {
            $imageDataQR = base64_encode(file_get_contents($data['targetQRPath']));
            $base64ImageQR = 'data:image/png;base64,' . $imageDataQR;
        }

        $base64Image = $this->getActiveHeaderImageDataUri((int)$this->user_id);
        $todate = date('d-m-Y', time());

        $html = '<!DOCTYPE html>
                <html lang="mr">
                <head>
                    <meta charset="UTF-8">
                    <style>
                        @page {
                            size: A4 portrait;
                            margin: 12mm;
                        }

                        body {
                            font-family: "Kokila", "Arial Unicode MS", "Noto Sans Devanagari",
                                        "Mangal", sans-serif;
                            font-size: 24px;
                            line-height: 1.7;
                            margin: 0;
                            padding: 0;
                            color: #111;
                        }

                        .letter-page {
                            width: 100%;
                            box-sizing: border-box;
                        }

                        .indent {
                            display: inline-block;
                            margin-left: 20px;
                        }

                        .header-wrap {
                            text-align: center;
                            margin: 0 auto 12px auto;
                        }

                        .header-img {
                            display: block;
                            width: 100%;
                            height: auto;
                            margin: 0 auto 8px auto;
                        }

                        .letter-title {
                            font-size: 20px;
                            font-weight: 700;
                            text-align: center;
                            margin-top: 6px;
                            letter-spacing: 0.5px;
                        }

                        .approval-order-heading {
                            width: 100%;
                            box-sizing: border-box;
                            text-align: center;
                            font-family: inherit;
                            font-size: 24px;
                            font-weight: bold;
                            line-height: 1.5;
                            text-indent: 0;
                            margin: 10px 0 15px 0;
                            padding: 0;
                        }

                        .qrcode-img {
                            width: 300px;
                            border: 2px solid #1da5bd;
                        }

                        .meta-table {
                            width: 100%;
                            border-collapse: collapse;
                            margin-bottom: 15px;
                        }

                        .meta-table td {
                            vertical-align: top;
                            padding: 2px 0;
                        }

                        .text-right {
                            text-align: right;
                        }

                        .recipient {
                            margin: 15px 0;
                            line-height: 1.6;
                        }

                        .subject-box {
                            font-weight: bold;
                            margin: 15px 0;
                            padding: 6px 10px;
                            background-color: #f4f4f4;
                            border-left: 3px solid #666;
                        }

                        .reference {
                            margin-bottom: 15px;
                        }

                        .content {
                            width: 100%;
                            box-sizing: border-box;
                            text-align: justify;
                            text-indent: 0;
                            margin-top: 15px;
                            line-height: 1.7;
                            overflow-wrap: break-word;
                        }

                        .content p {
                            width: 100%;
                            box-sizing: border-box;
                            margin: 10px 0;
                            padding: 0;
                            text-indent: 30px;
                            text-align: justify;
                            line-height: 1.7;
                            overflow-wrap: break-word;
                            word-wrap: break-word;
                        }

                        .content p b,
                        .content p strong {
                            font-family: inherit;
                            font-size: inherit;
                            line-height: inherit;
                            font-weight: bold;
                            vertical-align: baseline;
                            overflow-wrap: break-word;
                            word-wrap: break-word;
                        }

                        .signature-table {
                            width: 100%;
                            margin-top: 50px;
                            border-collapse: collapse;
                            page-break-inside: avoid;
                        }

                        .copy-section {
                            margin-top: 40px;
                            padding-top: 10px;
                            border-top: 1px dashed #aaa;
                            font-size: 13px;
                            page-break-inside: avoid;
                        }

                        .right {
                            float: right;
                        }

                        .signature-wrap {
                            width: 100%;
                            margin-top: 40px;
                            clear: both;
                        }

                        .signature-block {
                            float: right;
                            width: 260px;
                            text-align: right;
                            margin-top: 10px;
                            margin-bottom: 10px;
                        }

                        .signature {
                            text-align: right;
                            margin: 0;
                        }

                        /* Reject Letter DSC Signature */
                        .reject-dsc-signature-block {
                            width: 260px;
                            margin-left: auto;
                            margin-top: 10px;
                            text-align: right;
                            page-break-inside: avoid;
                        }

                        .reject-dsc-signature-label {
                            margin: 0;
                            text-align: right;
                        }

                        .reject-dsc-signature-area {
                            height: 75px;
                            width: 260px;
                            margin-left: auto;
                        }

                        .reject-dsc-signature-marker {
                            display: block;
                            font-family: Arial, sans-serif;
                            font-size: 8px;
                            line-height: 10px;
                            color: #ffffff;
                            white-space: nowrap;
                        }

                        .copy-to {
                            margin-top: 70px;
                            clear: both;
                            font-weight: 600;
                        }

                        table {
                            border-collapse: collapse;
                            width: 100%;
                            table-layout: fixed;
                        }

                        th,
                        td {
                            border: 1px solid #000;
                            padding: 6px 4px;
                            vertical-align: top;
                            text-align: center;
                            word-wrap: break-word;
                        }

                        .content table,
                        .content th,
                        .content td {
                            text-indent: 0;
                            text-align: center;
                            vertical-align: top;
                            box-sizing: border-box;
                            overflow-wrap: break-word;
                            word-wrap: break-word;
                        }
                    </style>
                </head>
                <body>
                <div class="letter-page">
                    ' . (!empty($base64Image) ? '<div class="header-wrap"><img class="header-img" src="' . $base64Image . '">
                </div>' : '') . '
                <div class="approval-order-heading">
                    आदेश :-
                </div>
                    प्रति,
                <div>
                    <span class="indent">अध्यक्ष / सचिव, संबंधित संस्था, </span>
    
                </div>
                <div>
                    विषय :- कनिष्ठ लिपिक प्रयोगशाळा सहाय्यक / ग्रंथपाल / भरतीसाठी जाहीरात परवानगी बाबत.
                </div>
                <div>
                      संदर्भ :-
                    <br>
                    ' . $this->transliterateToMarathi("१. शासन निर्णय दिनांक ११/०८/२०२६ व दि.१६/०८/२०२६ नुसार.
                    <br>
                    २. आपल्या  संस्थेची  जाहीरात  परवानगी  मागणी  दि १६/०८/२०२६ ") . ' 
                </div>

                <div>
                    <p>संस्थेने दि. ________ रोजी सादर केलेल्या प्रस्तावाची पडताळणी केली असता,शिक्षकेतर पदभरतीची मागणी खालीलप्रमाणे आहे.</p>
                    <table style="width:100%; border:1px solid green; border-collapse: collapse;">
                        <tr>
                            <th style="border:1px solid green; padding: 5px;">अ.क्र.</th>
                            <th style="border:1px solid green; padding: 5px;">संस्थेचे नाव </th>
                            <th style="border:1px solid green; padding: 5px;">संस्था कोड</th>
                            <th style="border:1px solid green; padding: 5px;">पदभरतीच्या पदांचा तपशील</th>
                            <th style="border:1px solid green; padding: 5px;">संवर्ग</th>
                            <th style="border:1px solid green; padding: 5px;">पदसंख्या</th>
                            <th style="border:1px solid green; padding: 5px;">वेतनश्रेणी</th>
                        </tr>';
                    $i = 1;
                     foreach ($data['Datalist'] as $item) {
                        $html .= '<tr>
                            <td>' . h($i) . '.</td>
                            <td>' . h($item['school_name']) . '</td>
                            <td>' . h($item['school_udise_code']) . '</td>
                            <td>' . h($item['post_name']) . '</td>
                            <td>' . h($item['category']) . '</td>
                            <td>' . h($item['vacancy_count']) . '</td>
                            <td>' . h($item['pay_scale']) . '</td>
                        </tr>';
                        $i++;
                     }   
                   
                      
                  $html .='  </table>
                    <p>सादर प्रस्तावामध्ये खालीलप्रमाणे त्रुटी दिसून येतात:</p>
                    ' . nl2br(h((string)($data['rejectReason'] ?? ''))) . '
                    <p>सादर केलेल्या प्रस्तावामध्ये वर नमूद केलेल्या त्रुटी असल्यामुळे, जाहिरात परवानगी  प्रस्ताव अमान्य / परत करण्यात येत आहे.</p>
                </div>
                <div>
                    <div class="reject-dsc-signature-block" id="reject-dsc-signature-position">
                        <p class="reject-dsc-signature-label">स्वाक्षरी/-</p>
                        <span class="reject-dsc-signature-marker">DSC_REJECT_POSITION_2026</span>
                        <div class="reject-dsc-signature-area"></div>
                    </div>

                   <div style="height: 100px;"></div>
                        <p style="margin:0;">
                            प्रत -
                        </p>
                        <p>
                            १. मुख्याध्यापक / संबंधित शाळा
                        </p>
                    </div>
                </div>
                <div style="clear:both;"></div>
            </body>
            </html>';

        return $html; 
    
    }

    
    private function createAdvertisementAudit(
                        int $postAdvertisementId,
                        ?int $userId,
                        string $action,
                        ?string $previousStatus,
                        ?string $newStatus,
                        ?string $remarks = null,
                        ?int $version = null,
                        ?string $stage_doc = null,)
    {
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
            'stage_doc' => $stage_doc,
            'metadata' => null
        ]);

        return $auditTable->save($audit);
    }
    

    public function advertisementGenrateFile()
    {
        $this->Authorization->skipAuthorization();
        $this->request->allowMethod(['post', 'ajax']);
        $data = $this->request->getData();
        $appId = (int)($data['app_id'] ?? 0);

        if ($appId <= 0) {
            return $this->response
                ->withStatus(400)
                ->withType('application/json')
                ->withStringBody(json_encode([
                    'success' => false,
                    'message' => 'Application ID is required',
                ]));
        }

        $fileName = $this->generateAdvertisementApprovalPdf($appId);
        if ($fileName === null) {
            return $this->response
                ->withStatus(500)
                ->withType('application/json')
                ->withStringBody(json_encode([
                    'success' => false,
                    'message' => 'Unable to generate the approval document',
                ]));
        }

        $basePath = $this->request->getAttribute('base') ?? '';
        $pdfUrl = $this->request->scheme() . '://' . $this->request->host()
            . $basePath . '/' . ltrim($fileName, '/');

        return $this->response
            ->withType('application/json')
            ->withStringBody(json_encode([
                'success' => true,
                'url' => $pdfUrl,
                'staffId' => $appId,
            ]));
    }

     private function generateAdvertisementApprovalPdf($appId): ?string
    {
        $this->autoRender = false;

        try {
            $appId = (int)$appId;
            if ($appId <= 0) {
                throw new \InvalidArgumentException('Invalid application ID');
            }

            $staffName = 'श्री. अमोल रमेश पाटील';
            $orderDate = '24-08-2026';
            $post = 'सहाय्यक शिक्षक';
            $proposalNumber = sprintf('NG2G-TRFR-%s-%06d', date('Y'), $appId);
            $proposalDate = '15-08-2026';

            $sansthaCode = '';
            $sansthaName = '';
            $schoolCode = '';
            $sansthaName = 'श्री शिवाजी हायस्कूल व कनिष्ठ महाविद्यालय, कोल्हापूर';

            $sourceAided = 'विना अनुदानित';
            $targetAided = 'अंशतः अनुदानित (२० टक्के)';
            $unaidedTimeFrame = 'विना अनुदान सेवा कालावधी';
            $educationQualification = 'शैक्षणिक पात्रता';
            $payScale = 'वेतनश्रेणी';
            $unaidedOrderDate = 'अनुदानित वरील नेमणुक दिनांक';
            $remark = 'शेरा';
            $status = 'मान्य';

            $refNo = 'जा.क्र.: शिसंमा-' . date('Y') . "/विना-अनु बदली आदेश/" . $staffName . "/" . sprintf('%06d', $appId);
            $letterData = [
                'ref_no' => $refNo,
                'letter_date' => $orderDate,
                'division_name' => 'पुणे',
                'proposal_number' => $proposalNumber,
                'proposal_date' => $proposalDate,
                'teacher_name' => $staffName,
                'designation' => $post,
                'sanstha_code' => $sansthaCode,
                'sanstha_name' => $sansthaName,
                'school_code' => $schoolCode,
                'school_name' => $sansthaName,
                'source_aided' => $sourceAided,
                'target_aided' => $targetAided,
                'unaided_time_frame' => $unaidedTimeFrame,
                'education_qualification' => $educationQualification,
                'pay_scale' => $payScale,
                'unaided_order_date' => $unaidedOrderDate,
                'remark' => $remark,
                'status' => $status,
            ];

            $uploadDir = WWW_ROOT . 'uploads' . DS . 'staffonboarding' . DS . 'advtapprove' . DS;
            $qrcodeDir = $uploadDir . 'qrcodes' . DS;

            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0777, true);
            }

            if (!is_dir($qrcodeDir)) {
                mkdir($qrcodeDir, 0777, true);
            }

            $endPoint = 'uploads/staffonboarding/advtapprove/advt_dyd_order_' . $appId . '.pdf';
            $outputPath = WWW_ROOT . $endPoint;
            $tempHtmlPath = $uploadDir . 'temp_advt_dyd_approval_letter.html';

            $basePath = $this->request->getAttribute('base') ?? '';
            $fullUrl = $this->request->scheme() . '://' . $this->request->host() . $basePath . '/' . $endPoint;

            $vacancyData = $this->fetchTable('PostAdvertisementVacancies')
                    ->getVacanciesByAdvertisement($appId);

            $letterData['app_id'] = $appId;
            $letterData['Datalist'] = $vacancyData;
            $letterData['targetAppUrl'] = $fullUrl;
            $letterData['targetQRUrl'] = $this->request->scheme() . '://' . $this->request->host() . $basePath . '/uploads/staffonboarding/advtapprove/qrcodes/advt_dyd_order_' . $appId . '.png';
            $letterData['targetQRPath'] = $qrcodeDir . 'advt_dyd_order_' . $appId . '.png';

            //$this->generateQRCode($fullUrl, $appId);
            $html = $this->renderAdvertisementApprovalLetterViewContent($letterData);

            $writeResult = file_put_contents($tempHtmlPath, $html);
            if ($writeResult === false) {
                throw new \RuntimeException('Unable to write temporary approval letter HTML.');
            }

            $wkhtmltopdfBinary = $this->findWkhtmltopdfBinary();
            if ($wkhtmltopdfBinary === null) {
                throw new \RuntimeException('wkhtmltopdf is not installed or not available in PATH.');
            }

            $cmd = sprintf(
                '%s --enable-local-file-access --encoding UTF-8 --page-size A4 %s %s',
                escapeshellarg($wkhtmltopdfBinary),
                escapeshellarg($tempHtmlPath),
                escapeshellarg($outputPath)
            );

            exec($cmd . ' 2>&1', $output, $statusCode);

            if ($statusCode !== 0 || !file_exists($outputPath)) {
                $error = implode("\n", $output);
                throw new \RuntimeException('PDF generation failed: ' . $error);
            }

            return $endPoint;
            
        } catch (\Throwable $e) {
            error_log('generateApprovalLetter failed: ' . $e->getMessage());
            return null;
        }
    }


    private function renderAdvertisementApprovalLetterViewContent($data): string
    {
        $base64ImageQR = '';
        if (!empty($data['targetQRPath']) && file_exists($data['targetQRPath'])) {
            $imageDataQR = base64_encode(file_get_contents($data['targetQRPath']));
            $base64ImageQR = 'data:image/png;base64,' . $imageDataQR;
        }

        $base64Image = $this->getActiveHeaderImageDataUri((int)$this->user_id);
        $todate = date('d-m-Y', time());

        $html = '<!DOCTYPE html>
                <html lang="mr">
                <head>
                    <meta charset="UTF-8">
                    <style>
                        @page {
                            size: A4 portrait;
                            margin: 12mm;
                        }

                        body {
                            font-family: "Kokila", "Arial Unicode MS", "Noto Sans Devanagari",
                                        "Mangal", sans-serif;
                            font-size: 24px;
                            line-height: 1.7;
                            margin: 0;
                            padding: 0;
                            color: #111;
                        }

                        .letter-page {
                            width: 100%;
                            box-sizing: border-box;
                        }

                        .indent {
                            display: inline-block;
                            margin-left: 20px;
                        }

                        .header-wrap {
                            text-align: center;
                            margin: 0 auto 12px auto;
                        }

                        .header-img {
                            display: block;
                            width: 100%;
                            height: auto;
                            margin: 0 auto 8px auto;
                        }

                        .letter-title {
                            font-size: 20px;
                            font-weight: 700;
                            text-align: center;
                            margin-top: 6px;
                            letter-spacing: 0.5px;
                        }

                        .approval-order-heading {
                            width: 100%;
                            box-sizing: border-box;
                            text-align: center;
                            font-family: inherit;
                            font-size: 24px;
                            font-weight: bold;
                            line-height: 1.5;
                            text-indent: 0;
                            margin: 10px 0 15px 0;
                            padding: 0;
                        }

                        .qrcode-img {
                            width: 300px;
                            border: 2px solid #1da5bd;
                        }

                        .meta-table {
                            width: 100%;
                            border-collapse: collapse;
                            margin-bottom: 15px;
                        }

                        .meta-table td {
                            vertical-align: top;
                            padding: 2px 0;
                        }

                        .text-right {
                            text-align: right;
                        }

                        .recipient {
                            margin: 15px 0;
                            line-height: 1.6;
                        }

                        .subject-box {
                            font-weight: bold;
                            margin: 15px 0;
                            padding: 6px 10px;
                            background-color: #f4f4f4;
                            border-left: 3px solid #666;
                        }

                        .reference {
                            margin-bottom: 15px;
                        }

                        .content {
                            width: 100%;
                            box-sizing: border-box;
                            text-align: justify;
                            text-indent: 0;
                            margin-top: 15px;
                            line-height: 1.7;
                            overflow-wrap: break-word;
                        }

                        .content p {
                            width: 100%;
                            box-sizing: border-box;
                            margin: 10px 0;
                            padding: 0;
                            text-indent: 30px;
                            text-align: justify;
                            line-height: 1.7;
                            overflow-wrap: break-word;
                            word-wrap: break-word;
                        }

                        .content p b,
                        .content p strong {
                            font-family: inherit;
                            font-size: inherit;
                            line-height: inherit;
                            font-weight: bold;
                            vertical-align: baseline;
                            overflow-wrap: break-word;
                            word-wrap: break-word;
                        }

                        .signature-table {
                            width: 100%;
                            margin-top: 50px;
                            border-collapse: collapse;
                            page-break-inside: avoid;
                        }

                        .copy-section {
                            margin-top: 40px;
                            padding-top: 10px;
                            border-top: 1px dashed #aaa;
                            font-size: 13px;
                            page-break-inside: avoid;
                        }

                        .right {
                            float: right;
                        }

                        .signature-wrap {
                            width: 100%;
                            margin-top: 40px;
                            clear: both;
                        }

                        .signature-block {
                            float: right;
                            width: 260px;
                            text-align: right;
                            margin-top: 10px;
                            margin-bottom: 10px;
                        }

                        .signature {
                            text-align: right;
                            margin: 0;
                        }

                        /* Approval DSC Signature */
                        .dsc-signature-block {
                            width: 260px;
                            margin-left: auto;
                            margin-top: 10px;
                            text-align: right;
                            page-break-inside: avoid;
                        }

                        .dsc-signature-label {
                            margin: 0;
                            text-align: right;
                        }

                        .dsc-signature-area {
                            height: 75px;
                            width: 260px;
                            margin-left: auto;
                        }

                        .dsc-signature-marker {
                            display: block;
                            font-family: Arial, sans-serif;
                            font-size: 8px;
                            line-height: 10px;
                            color: #ffffff;
                            white-space: nowrap;
                        }

                        .copy-to {
                            margin-top: 70px;
                            clear: both;
                            font-weight: 600;
                        }

                        table {
                            border-collapse: collapse;
                            width: 100%;
                            table-layout: fixed;
                        }

                        th,
                        td {
                            border: 1px solid #000;
                            padding: 6px 4px;
                            vertical-align: top;
                            text-align: center;
                            word-wrap: break-word;
                        }

                        .content table,
                        .content th,
                        .content td {
                            text-indent: 0;
                            text-align: center;
                            vertical-align: top;
                            box-sizing: border-box;
                            overflow-wrap: break-word;
                            word-wrap: break-word;
                        }
                    </style>
                </head>
                <body>
                <div class="letter-page">
                    ' . (!empty($base64Image) ? '<div class="header-wrap"><img class="header-img" src="' . $base64Image . '">
                </div>' : '') . '
                <div>
                    आदेश :-
                </div>
                    प्रति,
                <div>
                    <span class="indent">अध्यक्ष / सचिव, संबंधित संस्था,</span>                    
                </div>
                <div>
                    विषय :- कनिष्ठ लिपिक प्रयोगशाळा सहाय्यक / ग्रंथपाल / भरतीसाठी जाहीरात परवानगी बाबत.
                </div>
                <div>
                    संदर्भ :-
                    <br>
                    ' . $this->transliterateToMarathi("१. शासन निर्णय दिनांक ११/०८/२०२६ व अधिसूचना दि.१६/०८/२०२६ नंतर.
                    <br>
                    २. आपल्या  संस्थेची  जाहीरात  परवानगी  मागणी  दि १६/०८/२०२६ ") . ' 
                </div>
                <div>
                    <p>संस्थेने दि. १६/०८/२०२६ रोजी सादर केलेल्या प्रस्तावाची पडताळणी केली असता,शिक्षकेतर पदभरतीची मागणी खालीलप्रमाणे आहे.</p>
                    <table style="width:100%; border:1px solid green; border-collapse: collapse;">
                        <tr>
                            <th style="border:1px solid green; padding: 5px;">अ.क्र.</th>
                            <th style="border:1px solid green; padding: 5px;">संस्थेचे नाव </th>
                            <th style="border:1px solid green; padding: 5px;">संस्था कोड</th>
                            <th style="border:1px solid green; padding: 5px;">पदभरतीच्या पदांचा तपशील</th>
                            <th style="border:1px solid green; padding: 5px;">संवर्ग</th>
                            <th style="border:1px solid green; padding: 5px;">पदसंख्या</th>
                            <th style="border:1px solid green; padding: 5px;">वेतनश्रेणी</th>
                        </tr>';
                    $i = 1;
                     foreach ($data['Datalist'] as $item) {
                        $html .= '<tr>
                            <td>' . h($i) . '.</td>
                            <td>' . h($item['school_name']) . '</td>
                            <td>' . h($item['school_udise_code']) . '</td>
                            <td>' . h($item['post_name']) . '</td>
                            <td>' . h($item['category']) . '</td>
                            <td>' . h($item['vacancy_count']) . '</td>
                            <td>' . h($item['pay_scale']) . '</td>
                        </tr>';
                        $i++;
                     }   
                   
                      
                  $html .='  </table>

                    <p>जाहिरात परवानगी बाबत अटी व शर्ती.</p>
                    <p>१.  संस्थेने  मागणी केलेले  व या कार्यालयाकडून  बिंदुनामावली  पडताळणी  अंती  मंजूर  करून दिलेल्या संवर्गातील पदे भरणे बंधनकारक राहील.</p>
                    <p>२. शासन निर्णय दिनांक ११/०८/२०२६ आणि अधिसूचना दि. १६/०८/२०२६ मधील  तरतुदी  नुसार  शैक्षणिक अर्हता असणे  बंधनकारक राहील.</p>
                    <p>३. सदरची  भरती प्रक्रियेची  जाहीरात  स्थानिक व जादा  खपाच्या किमान २ वृत्तपत्रामध्ये प्रसारित करणे बंधनकारक राहील.</p>
                    <p>४. जाहिरात परवानगीमध्ये  दिलेल्या अटी  शर्ती पेक्षा अन्य पदे / संवर्ग  बदल केल्यास वै. मान्यता  व अनुषंगिक  कार्यवाहीसाठी  प्रस्ताव  स्वीकारला जाणार नाही.</p>
                    <p>५. सदर जिल्हा/विभागामध्ये शिक्षकेतर पद अतिरिक्त नसल्याचे प्रमाणित केले आहे.</p>
                    <p>६. संस्था अंतर्गत अनुकंपा पदभरती प्रतीक्षा यादीमध्ये नाव समाविष्ट नाही, तथापि त्याबाबत तक्रार उपलब्ध झाल्यास पदभरतीस  परवानगी रद्द केली जाईल.</p> 
                    <p></p>
                    <p>वरील अटी व शर्तींच्या अधीन राहून पदभरती जाहिरात परवानगी देण्यात येत आहे.</p>
                </div>
                <div>
                    <div class="dsc-signature-block" id="dsc-signature-position">
                        <p class="dsc-signature-label">स्वाक्षरी/-</p>
                        <span class="dsc-signature-marker">DSC_SIGNATURE_POSITION_2026</span>
                        <div class="dsc-signature-area"></div>
                    </div>
                </div>
                <div style="clear:both;"></div>
            </body>
            </html>';

        return $html;
    }

    public function addShalarthEmployeeRecord()
    {
        $this->Authorization->skipAuthorization();
        $this->request->allowMethod(['get','post','ajax']);

          
    $appId = $this->request->getData('app_id');

    $appointmentsTable = TableRegistry::getTableLocator()->get('StaffOnboardingAppointments');

    $appointment = $appointmentsTable->find()
    ->where(['id' => (int)$appId])
    ->first();


    $vacanciesTable = TableRegistry::getTableLocator()->get('PostAdvertisementVacancies');

    $vacancies = $vacanciesTable->find()
    ->where(['id' => $appointment->staff_id])
    ->first();


    //NTR_year_000001

    
    $genderMap = [
        'm' => 'M',
        'male' => 'M',
        'f' => 'F',
        'female' => 'F',
        't' => 'T',
        'third_gender' => 'T',
        'third gender' => 'T',
        'transgender' => 'T',
        'o' => 'O',
        'other' => 'O',
    ];
    $gender = $genderMap[strtolower(trim((string)$appointment->gender))] ?? null;

    $maritalStatusMap = [
        'single' => 'F',
        'married' => 'T',
        'divorced' => 'F',
    ];
    $maritalStatus = $maritalStatusMap[strtolower(trim((string)$appointment->matrimonial_status))] ?? null;

    if ($gender === null || $maritalStatus === null) {
        return $this->response
            ->withStatus(400)
            ->withType('application/json')
            ->withStringBody(json_encode([
                'status' => 400,
                'message' => 'The appointment has an unsupported gender or marital status.',
            ]));
    }

    $employeeData = [];
   // $employeeData['APPLICANT_FULL_NAME'] = $appointment->candidate_name;

    $employeeData['APPLICATION_ID'] = $this->generateApplicationNumber($appointment->id);
    $employeeData['CURRENT_POST'] = $vacancies->post_code;
    $employeeData['FIRST_NAME_AS_UID'] = $appointment->candidate_firstname;
    $employeeData['MIDDLE_NAME_AS_UID'] = $appointment->candidate_middlename;
    $employeeData['LAST_NAME_AS_UID'] = $appointment->candidate_lastname;
    $employeeData["PERCENTAGE_1"] = (int)$appointment->percentage_1;
    $employeeData["NOMINEE_NAME_1"] = $appointment->nominee_name_1;
    $employeeData["NOMINEE_ADDRESS_1"] = $appointment->nominee_address_1;
    $employeeData["NOMINEE_DOB_1"] = $appointment->nominee_dob_1;
    $employeeData["RELATIONSHIP_1"] = $appointment->relationship_1;
    $employeeData["PERCENTAGE_2"] = 0;
    $employeeData["PERCENTAGE_3"] = 0;
    $employeeData['GENDER'] = $gender;
    $employeeData['MARITAL_STATUS'] = $maritalStatus;
    $employeeData['DOB'] = $appointment->dob_date;
    $employeeData['UID_NO'] = $appointment->aadhar_number;
    $employeeData['EMAIL'] = $appointment->candidateemail;
    $employeeData['PAN_NO'] = $appointment->pan_number;
    $employeeData['EMPLOYEE_PHOTO_URL'] = null; 
    $employeeData['EMPLOYEE_SIGNATURE_URL'] = null; 

    //echo json_encode($employeeData); exit;
    /*  $employeeData['CELL_NO'] = $appointment->candidatemobile;
    $employeeData['TEL_NO'] = 0;
    $employeeData['ACAD_QUAL'] = $appointment->graduate_degree.', '.$appointment->post_graduate_degree;
    $employeeData['PROF_QUAL'] = NULL;*/

    
   /* $employeeData['MGMT_CODE'] = "270715SC999";
    $employeeData['SCHL_ID'] = "27040212999";
    $employeeData['DDO_CODE'] = "04630100999";
    $employeeData['DDO_NAME'] = "04630100999";
    $employeeData['SALUTATION'] = "700075";
    $employeeData['EMP_FATHER_MIDDLE_NAME'] = "SURESH GANPAT PATIL";

    $employeeData['JOINING_DT'] = "2024-09-26T00:00:00";
    $employeeData['STATE_CD'] = 27;
    $employeeData['DISTRICT_CD'] = 354;
    $employeeData['ADDRESS_LINE_1'] = "AT SAMPLEWADI";
    $employeeData['ADDRESS_LINE_2'] = "POST SAMPLE TQ SAMPLE";
    $employeeData['LANDMARK'] = "NEAR SAMPLE TEMPLE";
    $employeeData['LOCALITY'] = "SAMPLEWADI";
    $employeeData['VILLAGE'] = "SAMPLEWADI";
    $employeeData['PIN_CODE'] = 431000;
    $employeeData['CADRE'] = "1344";
    $employeeData['SHIKSHAN_SEVAK'] = "Y";
    $employeeData['NEW_RECRUIT_POST_DESC'] = "Graduate Teacher std(9-10)";
    $employeeData['NEW_RECRUIT_POST'] = 431000;
    $employeeData['PAY_COMMISSION'] = 2500347;
    $employeeData['NEW_PAY_SCALE_CD'] = 101;
    $employeeData['BASIC_PAY_SCALE'] = 18000;
    
    $employeeData['sanchManyataPostType'] = 1;
    $employeeData['sanchManyataPostId'] = 1;
    $employeeData['INITIAL_APPT_DT'] = "2024-11-26T00:00:00";
    $employeeData['AIDED'] = "N";
    $employeeData['CURRENT_POST_DT'] = "2024-11-26T00:00:00";
    $employeeData['EMP_TYPE'] = "T";
    $employeeData['ORD_FILE_NAME'] = "https://files.example.org/orders/211000765099";
    $employeeData["ORDER_DT"] = "2024-09-21T00:00:00";
    $employeeData["BRANCH_NAME"] = "44405";
    $employeeData["BANK_AC_NO"] = "00000000000";
    $employeeData["IFSC_CODE"] = "SBIN0000000";
    $employeeData["NPS_APPLICABLE"] = "N";
    $employeeData["NPS_AC_MAINTAIN_BY"] = null;
    $employeeData["PF_AC_MAINTAIN_BY"] = null;
    $employeeData["PF_AC_NUMBER"] = null;
    $employeeData["GIS_APPLICABLE"] = "2";
    $employeeData["GIS_GROUP"] = 0;
    $employeeData["MEMBERSHIP_DT"] = "1911-01-01T00:00:00";
    
   
    $employeeData["NOMINEE_NAME_2"] = null;
    $employeeData["NOMINEE_ADDRESS_2"] = null;
    $employeeData["NOMINEE_DOB_2"] = "1911-01-01T00:00:00";
    $employeeData["RELATIONSHIP_2"] = null;
   
    $employeeData["NOMINEE_NAME_3"] = null;
    $employeeData["NOMINEE_ADDRESS_3"] = null;
    $employeeData["NOMINEE_DOB_3"] = "1911-01-01T00:00:00";
    $employeeData["RELATIONSHIP_3"] = null;
    
    $employeeData["ASST_FLAG"] = "E";
    $employeeData["ENTRY_AUTH"] = "2706DD";
    $employeeData["SYSTEM_IP_ENTRY"] = "203.0.113.10/Chrome/Win10/N";
    $employeeData["ENTRY_DTTS"] = "2025-02-20T00:00:00";
    $employeeData["PH_YES_NO"] = "N";
    $employeeData["ORD_NO"] = "3036";
    $employeeData["BANK_NAME"] = "7920";
    $employeeData["VERIF_AUTH"] = "N";*/



        if (
            !is_array($employeeData) ||
            !isset($employeeData['APPLICATION_ID']) ||
            !is_scalar($employeeData['APPLICATION_ID']) ||
            trim((string)$employeeData['APPLICATION_ID']) === '' ||
            !array_key_exists('CURRENT_POST', $employeeData) ||
            $employeeData['CURRENT_POST'] === null ||
            !is_scalar($employeeData['CURRENT_POST']) ||
            $employeeData['CURRENT_POST'] === ''
        ) {
            return $this->response
                ->withStatus(400)
                ->withType('application/json')
                ->withStringBody(json_encode([
                    'status' => 400,
                    'message' => 'APPLICATION_ID and the selected CURRENT_POST are required.',
                ]));
        }

        $baseUrl = Configure::read('WEB_SHALARTH_URL');
        $apiKey = Configure::read('WEB_SHALARTH_KEY');
        if (!is_string($baseUrl) || trim($baseUrl) === '' || !is_string($apiKey) || trim($apiKey) === '') {
            Log::error('Shalarth employee API URL or API key is not configured.');

            return $this->response
                ->withStatus(500)
                ->withType('application/json')
                ->withStringBody(json_encode([
                    'status' => 500,
                    'message' => 'Shalarth employee API is not configured.',
                ]));
        }

        try {
            $http = new Client([
                'timeout' => 30.0,
                'connect_timeout' => 10.0,
            ]);
            $shalarthResponse = $http->post(
                rtrim($baseUrl, '/') . '/empinfo/getdata/shm',
                json_encode($employeeData, JSON_THROW_ON_ERROR),
                [
                    'type' => 'json',
                    'headers' => [
                        'X-API-KEY' => $apiKey,
                        'Content-Type' => 'application/json',
                    ],
                ]
            );
        } catch (\Throwable $exception) {
            Log::error('Shalarth employee API request failed: ' . $exception->getMessage());


            return $this->response
                ->withStatus(502)
                ->withType('application/json')
                ->withStringBody(json_encode([
                    'status' => 502,
                    'message' => 'Unable to reach the Shalarth employee API.',
                ]));
        }

        $contentType = $shalarthResponse->getHeaderLine('Content-Type');

        //$appointment->shalarth_application_id = $shalarthApplicationId;
        //$appointmentsTable->save($appointment);

        return $this->response
            ->withStatus($shalarthResponse->getStatusCode())
            ->withType($contentType !== '' ? $contentType : 'application/json')
            ->withStringBody($shalarthResponse->getStringBody());
    }


    private function generateApplicationNumber($appId): string
    {
        $year = date('Y');

        return 'NTR_' . $year . '_' . str_pad(
            (string)$appId,
            8,
            '0',
            STR_PAD_LEFT
        );
    }

     public function shalarthStaffList()
    {
      
        $mnp_npTable = TableRegistry::getTableLocator()->get('MnpNps');
        $mnp_nps = $mnp_npTable->find()->all();
        $districtTable = TableRegistry::getTableLocator()->get('Districts');
        $districts = $districtTable->find()->all();
        $regionTable = TableRegistry::getTableLocator()->get('Regions');
        $regions = $regionTable->find()->all();
        
        $this->Authorization->skipAuthorization();
        $this->viewBuilder()->setLayout('recruit/division');

        $schoolsTable = TableRegistry::getTableLocator()->get('Schools');

        $schools = $schoolsTable->find()->where(['sanstha_code' => $this->username])
            ->all();

        $casteCategoriesTable = TableRegistry::getTableLocator()->get('CasteCategories');
        $casteCategoriesDetails = $casteCategoriesTable->find()->all();

       
        $horizontalCategoriesTable = TableRegistry::getTableLocator()->get('HorizontalCategories');
        $horizontalCategoriesDetails = $horizontalCategoriesTable->find()->all();
 
              
        $postAdvertisementVacanciesTable = $this->fetchTable('PostAdvertisementVacancies');

         $StaffOnboardingAppointmentsTable = TableRegistry::getTableLocator()
            ->get('StaffOnboardingAppointments');

        $ng2g = $StaffOnboardingAppointmentsTable->find()
            ->select([
                'id'=>'PostAdvertisementVacancies.id',
                'StaffOnboardingAppointments.staff_id',
                'StaffOnboardingAppointments.candidate_name',
                'StaffOnboardingAppointments.shalarth_status',
                'StaffOnboardingAppointments.status',
                'StaffOnboardingAppointments.created_at',
                'StaffOnboardingAppointments.updated_at',
                'post_name' => 'PostAdvertisementVacancies.post_name',
                'school_name' => 'PostAdvertisementVacancies.school_name',
                'udise_code' => 'PostAdvertisementVacancies.school_udise_code',
                'post_id' => 'PostAdvertisementVacancies.post_id',
                'category' => 'PostAdvertisementVacancies.category',
                'post_advertisement_id' => 'PostAdvertisementVacancies.post_advertisement_id',
                'institution_code' => 'Schools.sanstha_code',
                'institution_name' => 'Sansthas.name',
                'is_onboarding_submitted' => 'CASE
                WHEN StaffOnboardingAppointments.id IS NOT NULL THEN 1
                ELSE 0
                END',
                'soa_id' => 'StaffOnboardingAppointments.id',
                'Clusters.name',
                'Blocks.name',
                'district_name' => 'District.name',
            ])
            ->join([
            'PostAdvertisementVacancies' => [
                'table' => 'post_advertisement_vacancies',
                'type' => 'LEFT',
                'conditions' => [
                    'CAST(PostAdvertisementVacancies.id AS VARCHAR) = StaffOnboardingAppointments.staff_id'
                ]
            ],
            'Schools' => [
                'table' => 'schools',
                'type' => 'LEFT',
                'conditions' => [
                    'CAST(PostAdvertisementVacancies.school_udise_code AS BIGINT) = Schools.udise_code'
                ]
            ],
            'Sansthas' => [
                'table' => 'sansthas',
                'type' => 'LEFT',
                'conditions' => [
                    'Schools.sanstha_code = Sansthas.code'
                ]
            ],
            'Clusters' => [
                'table' => 'clusters',
                'type' => 'LEFT',
                'conditions' => [
                    'Clusters.code = Schools.cluster_code'
                ]
            ],
            'Blocks' => [
                'table' => 'blocks',
                'type' => 'LEFT',
                'conditions' => [
                    'Blocks.code = CAST(Clusters.block_code AS INTEGER)'
                ]
            ],
            'District' => [
                'table' => 'districts',
                'type' => 'LEFT',
                'conditions' => [
                    'District.code = CAST(Blocks.district_code AS INTEGER)'
                ]
            ]
        ])
        ->where([
            'StaffOnboardingAppointments.staff_id IS NOT' => null,
            'StaffOnboardingAppointments.staff_id !=' => '0',
            'District.region_id' => (int) $this->did,
            'StaffOnboardingAppointments.shalarth_status' => '1',
            'PostAdvertisementVacancies.prefix' => 'S',
        ])
        ->distinct(['StaffOnboardingAppointments.staff_id'])
        ->orderBy([
            'StaffOnboardingAppointments.staff_id' => 'ASC',
            'StaffOnboardingAppointments.created_at' => 'DESC',
            'StaffOnboardingAppointments.id' => 'DESC'
        ])
        ->all();


        $approvedLogDocuments = [];
        $rejectLogdydDocuments = [];
        $returnLogdydDocuments = [];
		$approvedLogdydDocuments = [];
        $applicationIds = array_map(static function ($post): int {
            return (int)$post->soa_id;
        }, $ng2g->toArray());

        if ($applicationIds !== []) {
            $logsTable = $this->fetchTable('StaffOnboardApplicationLogs');
           

            $approvedLogsdyd = $logsTable->find()
                ->select(['app_id', 'stage_doc', 'created_at'])
                ->where([
                    'app_id IN' => $applicationIds,
                    'app_stage IN' => ['Approved_dyd'],
                    'stage_doc IS NOT' => null,
                ])
                ->order(['created_at' => 'DESC'])
                ->all();

              foreach ($approvedLogsdyd as $approvedLogdyd) {
                $approvedLogdydDocuments[(int)$approvedLogdyd->app_id] ??= $approvedLogdyd->stage_doc;
            }  

              $rejectLogsdyd = $logsTable->find()
                ->select(['app_id', 'stage_doc', 'created_at'])
                ->where([
                    'app_id IN' => $applicationIds,
                    'app_stage IN' => ['rejected_dyd'],
                    'stage_doc IS NOT' => null,
                ])
                ->order(['created_at' => 'DESC'])
                ->all();

            foreach ($rejectLogsdyd as $rejectLogdyd) {
                $rejectLogdydDocuments[(int)$rejectLogdyd->app_id] ??= $rejectLogdyd->stage_doc;
             }
             
            $returnLogsdyd = $logsTable->find()
                ->select(['app_id', 'stage_doc', 'created_at'])
                ->where([
                    'app_id IN' => $applicationIds,
                    'app_stage IN' => ['returned_dyd'],
                    'stage_doc IS NOT' => null,
                ])
                ->order(['created_at' => 'DESC'])
                ->all();

            foreach ($returnLogsdyd as $returnLogdyd) {
                $returnLogdydDocuments[(int)$returnLogdyd->app_id] ??= $returnLogdyd->stage_doc;
             } 
        }


       //echo "<pre>"; print_r($ng2g);  exit;
                    
        $this->set('ng2g', $ng2g);
        $this->set('schools', $schools);
        $this->set('casteCategories', $casteCategoriesDetails); 
        $this->set('horizontalCategories', $horizontalCategoriesDetails);  
        $this->set('mnp_nps', $mnp_nps);
        $this->set('districts', $districts);
        $this->set('regions', $regions);
        $this->set('approvedLogdydDocuments', $approvedLogdydDocuments);
        $this->set('rejectLogdydDocuments', $rejectLogdydDocuments);
        $this->set('returnLogdydDocuments', $returnLogdydDocuments);


    }


     public function shalarthHigherStaffList()
    {
      
        $mnp_npTable = TableRegistry::getTableLocator()->get('MnpNps');
        $mnp_nps = $mnp_npTable->find()->all();
        $districtTable = TableRegistry::getTableLocator()->get('Districts');
        $districts = $districtTable->find()->all();
        $regionTable = TableRegistry::getTableLocator()->get('Regions');
        $regions = $regionTable->find()->all();
        
        $this->Authorization->skipAuthorization();
        $this->viewBuilder()->setLayout('recruit/division');

        $schoolsTable = TableRegistry::getTableLocator()->get('Schools');

        $schools = $schoolsTable->find()->where(['sanstha_code' => $this->username])
            ->all();

        $casteCategoriesTable = TableRegistry::getTableLocator()->get('CasteCategories');
        $casteCategoriesDetails = $casteCategoriesTable->find()->all();

       
        $horizontalCategoriesTable = TableRegistry::getTableLocator()->get('HorizontalCategories');
        $horizontalCategoriesDetails = $horizontalCategoriesTable->find()->all();
 
              
        $postAdvertisementVacanciesTable = $this->fetchTable('PostAdvertisementVacancies');

        $StaffOnboardingAppointmentsTable = TableRegistry::getTableLocator()
            ->get('StaffOnboardingAppointments');

        $ng2g = $StaffOnboardingAppointmentsTable->find()
            ->select([
                'id'=>'PostAdvertisementVacancies.id',
                'StaffOnboardingAppointments.staff_id',
                'StaffOnboardingAppointments.candidate_name',
                'StaffOnboardingAppointments.shalarth_status',
                'StaffOnboardingAppointments.status',
                'StaffOnboardingAppointments.created_at',
                'StaffOnboardingAppointments.updated_at',
                'post_name' => 'PostAdvertisementVacancies.post_name',
                'school_name' => 'PostAdvertisementVacancies.school_name',
                'udise_code' => 'PostAdvertisementVacancies.school_udise_code',
                'post_id' => 'PostAdvertisementVacancies.post_id',
                'category' => 'PostAdvertisementVacancies.category',
                'post_advertisement_id' => 'PostAdvertisementVacancies.post_advertisement_id',
                'institution_code' => 'Schools.sanstha_code',
                'institution_name' => 'Sansthas.name',
                'is_onboarding_submitted' => 'CASE
                WHEN StaffOnboardingAppointments.id IS NOT NULL THEN 1
                ELSE 0
                END',
                'soa_id' => 'StaffOnboardingAppointments.id',
                'Clusters.name',
                'Blocks.name',
                'district_name' => 'District.name',
            ])
            ->join([
            'PostAdvertisementVacancies' => [
                'table' => 'post_advertisement_vacancies',
                'type' => 'LEFT',
                'conditions' => [
                    'CAST(PostAdvertisementVacancies.id AS VARCHAR) = StaffOnboardingAppointments.staff_id'
                ]
            ],
            'Schools' => [
                'table' => 'schools',
                'type' => 'LEFT',
                'conditions' => [
                    'CAST(PostAdvertisementVacancies.school_udise_code AS BIGINT) = Schools.udise_code'
                ]
            ],
            'Sansthas' => [
                'table' => 'sansthas',
                'type' => 'LEFT',
                'conditions' => [
                    'Schools.sanstha_code = Sansthas.code'
                ]
            ],
            'Clusters' => [
                'table' => 'clusters',
                'type' => 'LEFT',
                'conditions' => [
                    'Clusters.code = Schools.cluster_code'
                ]
            ],
            'Blocks' => [
                'table' => 'blocks',
                'type' => 'LEFT',
                'conditions' => [
                    'Blocks.code = CAST(Clusters.block_code AS INTEGER)'
                ]
            ],
            'District' => [
                'table' => 'districts',
                'type' => 'LEFT',
                'conditions' => [
                    'District.code = CAST(Blocks.district_code AS INTEGER)'
                ]
            ]
        ])
        ->where([
            'StaffOnboardingAppointments.staff_id IS NOT' => null,
            'StaffOnboardingAppointments.staff_id !=' => '0',
            'District.region_id' => (int) $this->did,
            'StaffOnboardingAppointments.shalarth_status' => '1',
            'PostAdvertisementVacancies.prefix' => 'HS',
        ])
        ->distinct(['StaffOnboardingAppointments.staff_id'])
        ->orderBy([
            'StaffOnboardingAppointments.staff_id' => 'ASC',
            'StaffOnboardingAppointments.created_at' => 'DESC',
            'StaffOnboardingAppointments.id' => 'DESC'
        ])
        ->all();



       //echo "<pre>"; print_r($ng2g);  exit;
                    
        $this->set('ng2g', $ng2g);
        $this->set('schools', $schools);
        $this->set('casteCategories', $casteCategoriesDetails); 
        $this->set('horizontalCategories', $horizontalCategoriesDetails);  
        $this->set('mnp_nps', $mnp_nps);
        $this->set('districts', $districts);
        $this->set('regions', $regions);


    }


    public function secondaryStaffList()
    {
      
        $mnp_npTable = TableRegistry::getTableLocator()->get('MnpNps');
        $mnp_nps = $mnp_npTable->find()->all();
        $districtTable = TableRegistry::getTableLocator()->get('Districts');
        $districts = $districtTable->find()->all();
        $regionTable = TableRegistry::getTableLocator()->get('Regions');
        $regions = $regionTable->find()->all();
       
        $this->Authorization->skipAuthorization();
        $this->viewBuilder()->setLayout('recruit/division');

        $schoolsTable = TableRegistry::getTableLocator()->get('Schools');

        $schools = $schoolsTable->find()->where(['sanstha_code' => $this->username])
            ->all();

        $casteCategoriesTable = TableRegistry::getTableLocator()->get('CasteCategories');
        $casteCategoriesDetails = $casteCategoriesTable->find()->all();

       
        $horizontalCategoriesTable = TableRegistry::getTableLocator()->get('HorizontalCategories');
        $horizontalCategoriesDetails = $horizontalCategoriesTable->find()->all();
 
              
        $postAdvertisementVacanciesTable = $this->fetchTable('PostAdvertisementVacancies');

     

$StaffOnboardingAppointmentsTable = TableRegistry::getTableLocator()
    ->get('StaffOnboardingAppointments');

$ng2g = $StaffOnboardingAppointmentsTable->find()
    ->select([
        'id'=>'PostAdvertisementVacancies.id',
        'StaffOnboardingAppointments.staff_id',
        'StaffOnboardingAppointments.candidate_name',
        'StaffOnboardingAppointments.shalarth_status',
        'StaffOnboardingAppointments.status',
        'StaffOnboardingAppointments.created_at',
        'StaffOnboardingAppointments.updated_at',
        'post_name' => 'PostAdvertisementVacancies.post_name',
        'school_name' => 'PostAdvertisementVacancies.school_name',
        'udise_code' => 'PostAdvertisementVacancies.school_udise_code',
        'post_id' => 'PostAdvertisementVacancies.post_id',
        'category' => 'PostAdvertisementVacancies.category',
        'post_advertisement_id' => 'PostAdvertisementVacancies.post_advertisement_id',
        'institution_code' => 'Schools.sanstha_code',
        'institution_name' => 'Sansthas.name',
        'is_onboarding_submitted' => 'CASE
        WHEN StaffOnboardingAppointments.id IS NOT NULL THEN 1
        ELSE 0
        END',
        'soa_id' => 'StaffOnboardingAppointments.id',
        'Clusters.name',
        'Blocks.name',
        'district_name' => 'District.name',
    ])
    ->join([
    'PostAdvertisementVacancies' => [
        'table' => 'post_advertisement_vacancies',
        'type' => 'LEFT',
        'conditions' => [
            'CAST(PostAdvertisementVacancies.id AS VARCHAR) = StaffOnboardingAppointments.staff_id'
        ]
    ],
    'Schools' => [
        'table' => 'schools',
        'type' => 'LEFT',
        'conditions' => [
             'CAST(PostAdvertisementVacancies.school_udise_code AS BIGINT) = Schools.udise_code'
        ]
    ],
    'Sansthas' => [
        'table' => 'sansthas',
        'type' => 'LEFT',
        'conditions' => [
             'Schools.sanstha_code = Sansthas.code'
        ]
    ],
    'Clusters' => [
        'table' => 'clusters',
        'type' => 'LEFT',
        'conditions' => [
            'Clusters.code = Schools.cluster_code'
        ]
    ],
    'Blocks' => [
        'table' => 'blocks',
        'type' => 'LEFT',
        'conditions' => [
            'Blocks.code = CAST(Clusters.block_code AS INTEGER)'
        ]
    ],
     'District' => [
        'table' => 'districts',
        'type' => 'LEFT',
        'conditions' => [
            'District.code = CAST(Blocks.district_code AS INTEGER)'
        ]
    ]
])
->where([
    'StaffOnboardingAppointments.staff_id IS NOT' => null,
    'StaffOnboardingAppointments.staff_id !=' => '0',
    'District.region_id' => (int) $this->did,
    'StaffOnboardingAppointments.shalarth_status' => '0',
    'PostAdvertisementVacancies.prefix' => 'S',
])
->distinct(['StaffOnboardingAppointments.staff_id'])
->orderBy([
    'StaffOnboardingAppointments.staff_id' => 'ASC',
    'StaffOnboardingAppointments.created_at' => 'DESC',
    'StaffOnboardingAppointments.id' => 'DESC'
])
->all();


        $approvedLogDocuments = [];
		$approvedLogdydDocuments = [];
        $applicationIds = array_map(static function ($post): int {
            return (int)$post->soa_id;
        }, $ng2g->toArray());

        if ($applicationIds !== []) {
            $logsTable = $this->fetchTable('StaffOnboardApplicationLogs');
            $approvedLogs = $logsTable->find()
                ->select(['app_id', 'stage_doc', 'created_at'])
                ->where([
                    'app_id IN' => $applicationIds,
                    'app_stage IN' => ['Approved'],
                    'stage_doc IS NOT' => null,
                ])
                ->order(['created_at' => 'DESC'])
                ->all();

            foreach ($approvedLogs as $approvedLog) {
                $approvedLogDocuments[(int)$approvedLog->app_id] ??= $approvedLog->stage_doc;
            }

            $approvedLogsdyd = $logsTable->find()
                ->select(['app_id', 'stage_doc', 'created_at'])
                ->where([
                    'app_id IN' => $applicationIds,
                    'app_stage IN' => ['Approved_dyd'],
                    'stage_doc IS NOT' => null,
                ])
                ->order(['created_at' => 'DESC'])
                ->all();

              foreach ($approvedLogsdyd as $approvedLogdyd) {
                $approvedLogdydDocuments[(int)$approvedLogdyd->app_id] ??= $approvedLogdyd->stage_doc;
            }  
        }



       //echo "<pre>"; print_r($approvedLogDocuments);  exit;
                    
        $this->set('ng2g', $ng2g);
        $this->set('approvedLogDocuments', $approvedLogDocuments);
        $this->set('approvedLogdydDocuments', $approvedLogdydDocuments);
        $this->set('schools', $schools);
        $this->set('casteCategories', $casteCategoriesDetails); 
        $this->set('horizontalCategories', $horizontalCategoriesDetails);  
        $this->set('mnp_nps', $mnp_nps);
        $this->set('districts', $districts);
        $this->set('regions', $regions);


    }


    public function staffOnboardReturnPrepare()
    {
        $this->Authorization->skipAuthorization();
        $this->request->allowMethod(['post', 'ajax']);
        $data = $this->request->getData();
        $staffId = filter_var($data['application_id'] ?? null, FILTER_VALIDATE_INT);

        if (!$staffId) {
            return $this->response->withStatus(400)->withType('application/json')
                ->withStringBody(json_encode(['success' => false, 'message' => 'Invalid staff application.']));
        }

        $appointmentsTable = $this->fetchTable('StaffOnboardingAppointments');
        $onboard = $appointmentsTable->find()
            ->where(['staff_id' => $staffId])
            ->order(['id' => 'DESC'])
            ->first();

        if (!$onboard) {
            return $this->response->withStatus(404)->withType('application/json')
                ->withStringBody(json_encode(['success' => false, 'message' => 'Staff onboarding application not found.']));
        }

        $returnedDocuments = $this->getStaffOnboardRejectedDocuments($data);
        $remark = trim((string)($data['return_remark'] ?? ''));
        if (!$returnedDocuments && $remark === '') {
            return $this->response->withStatus(400)->withType('application/json')
                ->withStringBody(json_encode(['success' => false, 'message' => 'Select a rejection reason or enter a remark.']));
        }

        $pdfLines = [];
        foreach ($returnedDocuments as $index => $document) {
            $pdfLines[] = ($index + 1) . '. ' . $document;
        }
        if ($remark !== '') {
            $pdfLines[] = 'शेरा: ' . $remark;
        }

        $generatedDocument = 'uploads/staffonboarding/return/staff_order_return_' . $onboard->id . '.pdf';
        $generation = $this->generateStaffReturnLetter((int)$onboard->id, implode("\n", $pdfLines));
        if (is_object($generation) && method_exists($generation, 'getStatusCode') && $generation->getStatusCode() >= 400) {
            $generationData = json_decode((string)$generation->getBody(), true);
            return $this->response->withStatus(500)->withType('application/json')
                ->withStringBody(json_encode([
                    'success' => false,
                    'message' => $generationData['message'] ?? 'Unable to generate the rejection PDF.',
                ]));
        }
        if (!is_file(WWW_ROOT . $generatedDocument)) {
            return $this->response->withStatus(500)->withType('application/json')
                ->withStringBody(json_encode(['success' => false, 'message' => 'Return PDF was not created.']));
        }

        $basePath = $this->request->getAttribute('base') ?? '';
        $pdfUrl = $this->request->scheme() . '://' . $this->request->host()
            . $basePath . '/' . ltrim($generatedDocument, '/')
            . '?v=' . filemtime(WWW_ROOT . $generatedDocument);

        return $this->response->withType('application/json')
            ->withStringBody(json_encode([
                'success' => true,
                'url' => $pdfUrl,
                'staff_id' => $staffId,
                'application_id' => $onboard->id,
            ]));
    }


    public function generateStaffReturnLetter($appId, $text)
    {
        $this->autoRender = false;
        try {
            $appId = (int)$appId;
            if ($appId <= 0) {
                throw new \InvalidArgumentException('Invalid application ID.');
            }

            $appointment = $this->fetchTable('StaffOnboardingAppointments')->find()
                ->where(['id' => $appId])
                ->first();
            if (!$appointment) {
                throw new \RuntimeException('Staff onboarding application not found.');
            }

            $vacancy = $this->fetchTable('PostAdvertisementVacancies')->find()
                ->where(['id' => $appointment->staff_id])
                ->first();
            if (!$vacancy) {
                throw new \RuntimeException('Staff vacancy details not found.');
            }

            $uploadDir = WWW_ROOT . 'uploads' . DS . 'staffonboarding' . DS . 'return' . DS;
            $qrcodeDir = $uploadDir . 'qrcodes' . DS;
            foreach ([$uploadDir, $qrcodeDir] as $directory) {
                if (!is_dir($directory) && !mkdir($directory, 0775, true) && !is_dir($directory)) {
                    throw new \RuntimeException('Unable to create the rejection PDF directory.');
                }
            }

            $endPoint = 'uploads/staffonboarding/return/staff_order_return_' . $appId . '.pdf';
            $outputPath = WWW_ROOT . $endPoint;
            $tempHtmlPath = $uploadDir . 'temp_return_letter.html';
            $basePath = $this->request->getAttribute('base') ?? '';
            $fullUrl = $this->request->scheme() . '://' . $this->request->host() . $basePath . '/' . $endPoint;
            $letterData = [
                'app_id' => $appId,
                'targetAppUrl' => $fullUrl,
                'targetQRUrl' => $this->request->scheme() . '://' . $this->request->host()
                    . $basePath . '/uploads/staffonboarding/return/qrcodes/staff_order_return_' . $appId . '.png',
                'targetQRPath' => $qrcodeDir . 'staff_order_return_' . $appId . '.png',
                'teacher_name' => (string)$appointment->candidate_name,
                'designation' => (string)$vacancy->post_name,
                'school_name' => (string)($vacancy->school_name ?? ''),
                'return_text' => nl2br(h((string)$text)),
            ];
            $html = $this->renderReturnLetterViewContent($letterData);
            if (file_put_contents($tempHtmlPath, $html) === false) {
                throw new \RuntimeException('Unable to write temporary return letter.');
            }

            $wkhtmltopdfBinary = $this->findWkhtmltopdfBinary();
            if ($wkhtmltopdfBinary === null) {
                throw new \RuntimeException('wkhtmltopdf is not installed or not available in PATH.');
            }

            $cmd = sprintf(
                '%s --enable-local-file-access --encoding UTF-8 --page-size A4 %s %s',
                escapeshellarg($wkhtmltopdfBinary),
                escapeshellarg($tempHtmlPath),
                escapeshellarg($outputPath)
            );
            $output = [];
            $statusCode = 0;
            exec($cmd . ' 2>&1', $output, $statusCode);
            if ($statusCode !== 0 || !is_file($outputPath)) {
                throw new \RuntimeException('PDF generation failed: ' . implode("\n", $output));
            }

            return null;
        } catch (\Throwable $e) {
            error_log('generateStaffreturnLetter failed: ' . $e->getMessage());
            return $this->response->withStatus(500)->withType('application/json')
                ->withStringBody(json_encode(['success' => false, 'message' => $e->getMessage()]));
        }
    }



    private function renderReturnLetterViewContent($data): string
    {
        $base64ImageQR = '';
        if (!empty($data['targetQRPath']) && file_exists($data['targetQRPath'])) {
            $imageDataQR = base64_encode(file_get_contents($data['targetQRPath']));
            $base64ImageQR = 'data:image/png;base64,' . $imageDataQR;
        }

        $base64Image = $this->getActiveHeaderImageDataUri((int)$this->user_id);

        return '<!DOCTYPE html>
                <html lang="mr">
                <head>
                    <meta charset="UTF-8">
                    <style>
                        @page {
                            size: A4 portrait;
                            margin: 12mm;
                        }

                        body {
                            font-family: "DejaVu Sans", "Nirmala UI", "Mangal", "Arial Unicode MS", sans-serif;
                            font-size: 20px;
                            line-height: 1.7;
                            margin: 0;
                            padding: 0;
                            color: #111;
                        }

                        .letter-page {
                            width: 100%;
                            box-sizing: border-box;
                        }

                        .indent {
                            display: inline-block;
                            margin-left: 20px;
                        }

                        /* Header image */
                        .header-wrap {
                            width: 100%;
                            margin: 0 0 8px 0;
                            padding: 0;
                        }

                        .header-img {
                            display: block;
                            width: 100%;
                            height: auto;
                            margin: 0 auto;
                        }

                        /* QR code */
                        .qrcode-img {
                            width: 300px;
                            height: auto;
                            border: 2px solid #1da5bd;
                        }

                        /* Metadata table */
                        .meta-table {
                            width: 100%;
                            border-collapse: collapse;
                            margin-bottom: 15px;
                        }

                        .meta-table td {
                            vertical-align: top;
                            padding: 2px 0;
                        }

                        /* Text alignment */
                        .text-right {
                            text-align: right;
                        }

                        .right {
                            float: right;
                        }

                        /* Recipient */
                        .recipient {
                            margin: 15px 0;
                            line-height: 1.6;
                        }

                        /* Subject */
                        .subject-box {
                            font-weight: bold;
                            margin: 15px 0;
                            padding: 6px 10px;
                            background-color: #f4f4f4;
                            border-left: 3px solid #666;
                        }

                        /* Reference */
                        .reference {
                            margin-bottom: 15px;
                        }

                        /* Main content */
                        .content {
                            text-align: justify;
                            text-indent: 30px;
                            margin-top: 15px;
                            line-height: 1.8;
                        }

                        /* Existing signature table */
                        .signature-table {
                            width: 100%;
                            margin-top: 50px;
                            border-collapse: collapse;
                            page-break-inside: avoid;
                        }

                        /* Signature wrapper */
                        .signature-wrap {
                            width: 100%;
                            margin-top: 40px;
                            clear: both;
                        }

                        .signature-block {
                            float: right;
                            width: 260px;
                            text-align: right;
                            margin-top: 10px;
                            margin-bottom: 10px;
                        }

                        .signature {
                            text-align: right;
                            margin: 0;
                        }

                        /* Rejection DSC signature block */
                        .staff-rejection-dsc-signature-block {
                            position: relative;
                            width: 260px;
                            margin-left: auto;
                            margin-right: 0;
                            text-align: right;
                            margin-top: 10px;
                            page-break-inside: avoid;
                        }

                        .staff-rejection-dsc-signature-label {
                            margin: 0;
                            text-align: right;
                            font-size: 20px;
                            font-weight: 600;
                        }

                        .staff-rejection-dsc-signature-area {
                            width: 260px;
                            height: 75px;
                            margin-left: auto;
                            margin-right: 0;
                            text-align: right;
                        }

                        .staff-rejection-dsc-signature-marker {
                            display: block;
                            font-family: Arial, sans-serif;
                            font-size: 8px;
                            line-height: 10px;
                            color: #ffffff;
                            white-space: nowrap;
                        }

                         /* return DSC signature block */
                        .staff-return-dsc-signature-block {
                            position: relative;
                            width: 260px;
                            margin-left: auto;
                            margin-right: 0;
                            text-align: right;
                            margin-top: 10px;
                            page-break-inside: avoid;
                        }

                        .staff-return-dsc-signature-label {
                            margin: 0;
                            text-align: right;
                            font-size: 20px;
                            font-weight: 600;
                        }

                        .staff-return-dsc-signature-area {
                            width: 260px;
                            height: 75px;
                            margin-left: auto;
                            margin-right: 0;
                            text-align: right;
                        }

                        .staff-return-dsc-signature-marker {
                            display: block;
                            font-family: Arial, sans-serif;
                            font-size: 8px;
                            line-height: 10px;
                            color: #ffffff;
                            white-space: nowrap;
                        }


                        /* Copy section */
                        .copy-section {
                            margin-top: 40px;
                            padding-top: 10px;
                            border-top: 1px dashed #aaa;
                            font-size: 13px;
                            page-break-inside: avoid;
                        }

                        .copy-to {
                            margin-top: 70px;
                            clear: both;
                            font-weight: 600;
                        }

                        div p {
                            font-family: "DejaVu Sans", "Nirmala UI", "Mangal", "Arial Unicode MS", sans-serif;
                            font-size: 20px;
                            line-height: 1.7;
                            margin: 0 0 12px 0;
                            text-align: justify;
                        }

                        div p b,
                        div p strong {
                            font-family: inherit;
                            font-size: inherit;
                            line-height: inherit;
                            font-weight: bold;
                            vertical-align: baseline;
                        }
                    </style>
                </head>
                <body>
                <div class="letter-page">
                    ' . (!empty($base64Image) ? '<div class="header-wrap"><img class="header-img" src="' . $base64Image . '">
                </div>' : '') . '
                <div>
                    प्रति,
                <div>
                    <span class="indent">अध्यक्ष/सचिव संबंधित संस्था, </span>
                </div>
                <div class="subject">
                    विषय :- कनिष्‍ठ लिपिक/प्रयोगशाळा सहाय्यक/ग्रंथपाल पदी वैयक्तीक मान्‍यताबाबत.
                </div>
                <div>
                    संदर्भ :-
                    <br>
                    ' . $this->transliterateToMarathi("१. शासन पत्र क्र.न्‍यायाप्र/२०२३/प्र.क्र.३०/टिएनटी-२ दि.२१.०२.२०२४.
                    <br>
                    २. शिक्षण संचालनालयाचे पत्रक्र.शिसंमा-२०२४/शिक्षकेत्‍तर/न्‍याप्र-५०५८/२१/टी-४/११७९ दि.०१.०३.२०२४.
                    <br>
                    ३. संचालनालयाचे पत्रक्र.शिसंमा/शिक्षकेत्‍तर पदभरती/कार्यासन टि-४/२५९२ दि.२८.०५.२०२५.
                    <br>
                     ४. शालेय शिक्षण व क्रीडा विभाग यांचे शासन निर्णय क्रमांक संकीर्ण-२०२६/प्र.क्र.२६६/ई-१७६८६६७/टीएनटी-१ दि.११.०८.२०२६.
                    <br>
                    ५. शाळेचा प्रस्‍ताव ") . '
                </div>
                <div>
                    <p>उपरोक्त संदर्भाधिन पत्रानुसार <strong>' . h($data['school_name'] ?? '') . '</strong> येथील <strong>' . h($data['teacher_name'] ?? '') . '</strong> यांची <strong>' . h($data['designation'] ?? '') . '</strong> पदावर नियुक्ती मान्यतेसाठी प्रस्ताव सादर करण्यात आला होता.</p>
                    <p>प्रस्तावाच्या छाननीअंती खालील त्रुटी आढळून आल्या आहेत.</p>
                </div>
                <div>' . ($data['return_text'] ?? '') . '</div>
                <div>
                    <p>उपरोक्त प्रस्तावामध्ये वरील त्रुटी आढळून आल्याने सदर प्रस्ताव परत पाठविण्यात येत आहे. सदर प्रस्तावातील त्रुटींची पूर्तता करून १५ दिवसांच्या आत फेरसादर करावा.</p>
                </div>
                <div>
                    <div class="staff-return-dsc-signature-block" id="staff-return-dsc-signature-position">
                        <p class="staff-return-dsc-signature-label">स्वाक्षरी/-</p>
                        <span class="staff-return-dsc-signature-marker">STAFF_RETURN_DSC_SIGNATURE_POSITION_2026</span>
                        <div class="staff-return-dsc-signature-area"></div>
                    </div>
                    <p style="margin:0;">
                        प्रत -
                    </p>
                    <p>
                        १. मुख्‍याध्‍यापक  संबंधित शाळा  यांना माहितीसाठी व पुढील कार्यवाहीसाठी
                    </p>
                    <p>
                        २.संबंधित कर्मचारी यांना मुख्‍याध्‍यापकामार्फत.
                    </p>
                </div>
            </body>
            </html>';
            //Forwarded_dyd_deis
    }


    public function staffOnboardReturn()
    {
        $this->Authorization->skipAuthorization();
        $this->request->allowMethod(['post', 'ajax']);
        $data = $this->request->getData();

        Log::info("Data List: " . json_encode($data));

         $staffId = filter_var($data['application_id'] ?? null, FILTER_VALIDATE_INT);
         $applicationId = filter_var($data['return_application_id'] ?? null, FILTER_VALIDATE_INT);
         $signedPdfData = $data['signed_pdf_data'] ?? null;
         if (!$staffId || !$applicationId || !is_string($signedPdfData) || trim($signedPdfData) === '') {
             return $this->response->withStatus(400)->withType('application/json')
                 ->withStringBody(json_encode([
                     'success' => false,
                     'message' => 'Sign the return PDF before submitting.',
                 ]));
         }

         $base64Pdf = preg_replace('/^data:application\/pdf;base64,/i', '', trim($signedPdfData));
         $pdfBytes = base64_decode($base64Pdf, true);
         if ($pdfBytes === false || strlen($pdfBytes) > 10 * 1024 * 1024 || substr($pdfBytes, 0, 5) !== '%PDF-') {
             return $this->response->withStatus(400)->withType('application/json')
                 ->withStringBody(json_encode([
                     'success' => false,
                     'message' => 'Signed PDF data is invalid or exceeds 10 MB.',
                 ]));
         }

        $identity = $this->request->getAttribute('identity');
        $userId = $identity ? $identity->getIdentifier() : null;            
        $connection = ConnectionManager::get('default');
        $connection->begin();
        $fileName = null;            
        try {
           
                    
           
            $StaffOnboardingAppointmentsTable = TableRegistry::getTableLocator()->get('StaffOnboardingAppointments');
            
            $onboard = $StaffOnboardingAppointmentsTable->find()
                ->where(['id' => $applicationId, 'staff_id' => $staffId])
                ->first();

            if (!$onboard) {
                return $this->response
                            ->withStatus(404)
                            ->withType('application/json')
                            ->withStringBody(json_encode([
                                'success' => false,
                                'message' => 'Invalid Application'
                            ]));
            }
        
            
            //'pending'::staff_update_statuses_enum
            $staffData = [               
                'status'            => 'Return_dyd', 
                
            ];
            $insertData = [];
            $config = Configure::read('ESDL');
           
            $bucketPath = $config['mode'].'/staff/onboarding/'.$onboard->id;

            
                

            if (!empty($data['return_doc']) && $data['return_doc']->getError() === UPLOAD_ERR_OK) {

                $file = $data['return_doc'];
                
                if ($file->getClientMediaType() !== 'application/pdf') {
                    return $this->response
                        ->withType('application/json')
                        ->withStringBody(json_encode([
                            'success' => false,
                            'message' => 'Must be a PDF File'
                        ]));
                }

                if ($file->getSize() > (2 * 1024 * 1024)) {
                    return $this->response
                        ->withType('application/json')
                        ->withStringBody(json_encode([
                            'success' => false,
                            'message' => 'Exceeds 2MB limit File'
                        ]));
                }

                if (!$file || $file->getError() !== UPLOAD_ERR_OK) {
                    return $this->response
                        ->withType('application/json')
                        ->withStringBody(json_encode([
                            'success' => false,
                            'message' => 'Invalid File'
                        ]));
                    //$this->Flash->error('Invalid file');
                }


                // Get temp path safely
                $tmpPath = $file->getStream()->getMetadata('uri');

                // Extract extension (safe)
                $extension = pathinfo($file->getClientFilename(), PATHINFO_EXTENSION);

                // New filename
                $newFileName = 'replied_file.' . $extension;

                // Create NEW UploadedFile object
                $renamedFile = new UploadedFile(
                    $tmpPath,
                    $file->getSize(),
                    $file->getError(),
                    $newFileName,
                    $file->getClientMediaType()
                );

                $storage = new EsdlStorageService();
                $fileName = $storage->upload($renamedFile, $bucketPath);

                // $staffData['eo_clk_replied_file'] = $fileName;
            } 
    
            $returnedDocumentFields = [
                'ssc_doc_chk' => ['ssc_file', 'माध्यमिक (SSC)', 'ssc_doc_reason'],
                'hsc_doc_chk' => ['hsc_file', 'उच्च माध्यमिक (HSC)', 'hsc_doc_reason'],
                'graduate_doc_chk' => ['graduate_file', 'पदवी (Graduate Degree)', 'graduate_doc_reason'],
                'post_graduate_doc_chk' => ['post_graduate_file', 'पदव्युत्तर पदवी (Post Graduate Degree)', 'post_graduate_doc_reason'],
                'adv_approval_doc_chk' => ['adv_approval_file', 'जाहिरात मंजूरी पत्र', 'adv_approval_doc_reason'],
                'advertisement_doc_chk' => ['advertisement_file', 'जाहिरात', 'advertisement_doc_reason'],
                'signature_doc_chk' => ['signature_file', 'उमेदवारांच्या स्वाक्षरीची यादी', 'signature_doc_reason'],
                'marking_doc_chk' => ['marking_file', 'उमेदवार गुणांकन', 'marking_doc_reason'],
                'resolution_doc_chk' => ['resolution_file', 'संस्थेचा ठराव', 'resolution_doc_reason'],
                'order_doc_chk' => ['order_file', 'आदेश', 'order_doc_reason'],
                'court_roster_doc_chk' => ['court_roster_file', 'रोस्टर (Roster)', 'court_roster_doc_reason'],
                'horizontalcertificate_doc_chk'=> ['horizontalcertificate_file', 'समांतर आरक्षण प्रमाणपत्र  दस्तऐवज', 'horizontalcertificate_doc_reason'],
                'castecertificate_doc_chk'=> ['castecertificate_file', ' जात प्रमाणपत्र दस्तऐवज', 'castecertificate_doc_reason'],
                'court_order_doc_chk'=> ['court_order_file', 'न्यायालयीन आदेश', 'court_order_doc_reason'],
            ];
            $transactionId = $onboard->id . random_int(100000, 999999);
            $createdAt = time();
            $returnRemark = trim((string)($data['return_remark'] ?? ''));
            $returnedDocumentLabels = [];

            foreach ($returnedDocumentFields as $checkboxName => [$fieldName, $fieldLabel, $reasonFieldName]) {
                if (!empty($data[$checkboxName])) {
                    $returnedDocumentLabels[] = $fieldLabel;
                    $insertData[] = [
                        'app_id' => $onboard->id,
                        'transaction_id' => $transactionId,
                        'rtn_field_name' => $fieldName,
                        'rtn_field_reason' => trim((string)($data[$reasonFieldName] ?? '')) ?: $returnRemark,
                        'rtn_user_id' => (int)$userId,
                        'rtn_created_at' => $createdAt,
                        'rtn_fwd_to' => 1,
                        'rtn_fwd_to_target' => '',
                        'status' => 'returned',
                    ];
                }
            }

            if ($returnRemark !== '') {
                $insertData[] = [
                    'app_id' => $onboard->id,
                    'transaction_id' => $transactionId,
                    'rtn_field_name' => 'overall_remark',
                    'rtn_field_reason' => $returnRemark,
                    'rtn_user_id' => (int)$userId,
                    'rtn_created_at' => $createdAt,
                    'rtn_fwd_to' => 1,
                    'rtn_fwd_to_target' => '',
                    'status' => 'returned',
                ];
            }

            if ($returnedDocumentLabels !== []) {
                $documentsText = implode(', ', $returnedDocumentLabels);
                $data['return_remark'] = $returnRemark !== ''
                    ? $returnRemark . "\nDocuments returned: " . $documentsText
                    : 'Documents returned: ' . $documentsText;
            }

            $signedPdfDirectory = WWW_ROOT . 'uploads' . DS . 'staffonboarding' . DS . 'return' . DS;
            if (!is_dir($signedPdfDirectory) && !mkdir($signedPdfDirectory, 0775, true) && !is_dir($signedPdfDirectory)) {
                throw new \RuntimeException('Unable to save the signed return PDF.');
            }
            $signedPdfFileName = sprintf(
                'staff_order_return_%d_signed_%s.pdf',
                $onboard->id,
                bin2hex(random_bytes(4))
            );
            $signedPdfRelativePath = 'uploads/staffonboarding/return/' . $signedPdfFileName;
            $signedPdfAbsolutePath = $signedPdfDirectory . $signedPdfFileName;
            if (file_put_contents($signedPdfAbsolutePath, $pdfBytes, LOCK_EX) !== strlen($pdfBytes)) {
                throw new \RuntimeException('Unable to save the signed return PDF.');
            }

            $onboard = $StaffOnboardingAppointmentsTable->patchEntity($onboard, $staffData);

            if ($onboard->hasErrors()) {
                return $this->response
                    ->withType('application/json')
                    ->withStringBody(json_encode([
                        'success' => false,
                        'message' => 'Unable to upload file'
                    ]));
            }

            if (!$StaffOnboardingAppointmentsTable->save($onboard)) {
                return $this->response
                    ->withType('application/json')
                    ->withStringBody(json_encode([
                        'success' => false,
                        'message' => 'Unable to return staff onboarding application'
                    ]));
            }

            $StaffOnboardApplicationReturnsTable = TableRegistry::getTableLocator()
                ->get('StaffOnboardApplicationReturns');
            $returnEntities = $StaffOnboardApplicationReturnsTable->newEntities($insertData);
            if (!$StaffOnboardApplicationReturnsTable->saveMany($returnEntities)) {
                $connection->rollback();
                return $this->response
                    ->withStatus(422)
                    ->withType('application/json')
                    ->withStringBody(json_encode([
                        'success' => false,
                        'message' => 'Unable to save returned application details'
                    ]));
            }

            
          $this->addApplicationLog(
                                    $onboard->id,
                                    'returned_dyd',
                                    $userId,
                                    $data['return_remark'] ?? null,
                                    $signedPdfRelativePath,
                                );

            $connection->commit();

            /* ===============================
            * 4. JSON Response
            * =============================== */
            return $this->response
                ->withType('application/json')
                ->withStringBody(json_encode([
                    'success' => true,
                    'id' => $onboard->id,
                    'message' => 'Onboarding application returned successfully'
                ]));

           

        } catch (\Throwable $e) {
            $connection->rollback();
            error_log('staffOnboardReturn failed: ' . $e->getMessage());

            return $this->response
                ->withStatus(422)
                ->withType('application/json')
                ->withStringBody(json_encode([
                    'status' => false,
                    'error' => $e->getMessage()
                ]));
        }
    }


     public function advertisementReturnPrepare()
    {
        $this->request->allowMethod(['post', 'ajax']);

        $postAdvertisementId = filter_var(
            $this->request->getData('post_id'),
            FILTER_VALIDATE_INT
        );
        $rawReturnReason = $this->request->getData('remark');
        $returnReason = is_string($rawReturnReason) ? trim($rawReturnReason) : '';

        if (!$postAdvertisementId || $returnReason === '' || mb_strlen($returnReason) > 5000) {
            return $this->response
                ->withType('application/json')
                ->withStatus(400)
                ->withStringBody(json_encode([
                    'success' => false,
                    'message' => 'Advertisement ID and a correction remark of 5000 characters or fewer are required.'
                ]));
        }

        $postAdvertisement = $this->fetchTable('PostAdvertisement')->find()
            ->innerJoin(
                ['Sansthas' => 'sansthas'],
                'Sansthas.code = PostAdvertisement.institution_code'
            )
            ->where([
                'PostAdvertisement.id' => $postAdvertisementId,
                'PostAdvertisement.status IN' => ['forwarded_dyd_ad'],
                //'Sansthas.district_code' => (int)$this->dcode,
            ])
            ->first();

        Log::info("Post Advertisement: " . $this->dcode . " - " . json_encode($postAdvertisement));

        if (!$postAdvertisement) {
            return $this->response
                ->withType('application/json')
                ->withStatus(409)
                ->withStringBody(json_encode([
                    'success' => false,
                    'message' => 'This advertisement is no longer awaiting a Division decision.'
                ]));
        }

        $submittedFields = $this->request->getData('fields');
        if (is_string($submittedFields)) {
            $submittedFields = json_decode($submittedFields, true);
        }
        if (!is_array($submittedFields) || $submittedFields === []) {
            return $this->response
                ->withType('application/json')
                ->withStatus(400)
                ->withStringBody(json_encode([
                    'success' => false,
                    'message' => 'Select at least one advertisement field and provide its correction remark.'
                ]));
        }

        $reviewFields = $this->fetchTable('PostAdvertisement')
            ->getCorrectionReviewFields($postAdvertisementId);
        $reviewFieldsByKey = [];
        foreach ($reviewFields as $reviewField) {
            $reviewFieldsByKey[$reviewField['key']] = $reviewField;
        }

        $selectedFields = [];
        $selectedKeys = [];
        foreach ($submittedFields as $submittedField) {
            if (!is_array($submittedField)) {
                return $this->response
                    ->withType('application/json')
                    ->withStatus(400)
                    ->withStringBody(json_encode([
                        'success' => false,
                        'message' => 'Invalid correction field data.'
                    ]));
            }

            $fieldKey = $submittedField['key'] ?? null;
            $rawFieldRemark = $submittedField['remark'] ?? null;
            if (
                !is_string($fieldKey)
                || !is_string($rawFieldRemark)
                || !isset($reviewFieldsByKey[$fieldKey])
                || isset($selectedKeys[$fieldKey])
            ) {
                return $this->response
                    ->withType('application/json')
                    ->withStatus(400)
                    ->withStringBody(json_encode([
                        'success' => false,
                        'message' => 'Each selected field must be valid and have a correction remark of 1000 characters or fewer.'
                    ]));
            }

            $fieldRemark = trim($rawFieldRemark);
            if ($fieldRemark === '' || mb_strlen($fieldRemark) > 1000) {
                return $this->response
                    ->withType('application/json')
                    ->withStatus(400)
                    ->withStringBody(json_encode([
                        'success' => false,
                        'message' => 'Each selected field must be valid and have a correction remark of 1000 characters or fewer.'
                    ]));
            }

            $field = $reviewFieldsByKey[$fieldKey];
            $selectedFields[] = [
                'label' => $field['label'],
                'value' => $field['value'],
                'remark' => $fieldRemark,
            ];
            $selectedKeys[$fieldKey] = true;
        }

        $pdfPath = $this->generateAdvertisementReturnPdf(
            $postAdvertisementId,
            $returnReason,
            $selectedFields
        );
        if ($pdfPath === null) {
            return $this->response
                ->withType('application/json')
                ->withStatus(500)
                ->withStringBody(json_encode([
                    'success' => false,
                    'message' => 'Unable to generate the correction return document.'
                ]));
        }

        $basePath = $this->request->getAttribute('base') ?? '';
        $pdfUrl = $this->request->scheme() . '://' . $this->request->host()
            . $basePath . '/' . ltrim($pdfPath, '/');

        return $this->response
            ->withType('application/json')
            ->withStringBody(json_encode([
                'success' => true,
                'url' => $pdfUrl,
                'post_id' => $postAdvertisementId,
            ]));
    }


    private function generateAdvertisementReturnPdf(
    int $appId,
    string $returnReason,
    array $reviewFields
): ?string
{
    $temporaryHtmlPath = null;
    $outputPath = null;

    try {
        $advertisement = $this->fetchTable('PostAdvertisement')->find()
            ->where(['id' => $appId])
            ->first();
        if (!$advertisement) {
            throw new \RuntimeException('Advertisement not found while generating correction document.');
        }

        $uploadDirectory = WWW_ROOT . 'uploads' . DS . 'staffonboarding' . DS . 'advreturn' . DS;
        if (!is_dir($uploadDirectory) && !mkdir($uploadDirectory, 0775, true) && !is_dir($uploadDirectory)) {
            throw new \RuntimeException('Unable to create the correction document directory.');
        }

        $fileToken = bin2hex(random_bytes(4));
        $fileName = sprintf('advt_return_%d_%s.pdf', $appId, $fileToken);
        $relativePath = 'uploads/staffonboarding/advreturn/' . $fileName;
        $outputPath = $uploadDirectory . $fileName;
        $temporaryHtmlPath = $uploadDirectory . sprintf('temp_advt_return_%d_%s.html', $appId, $fileToken);

        $headerImage = $this->getActiveHeaderImageDataUri((int)$this->user_id);
        $headerHtml = !empty($headerImage)
            ? '<div class="header"><img src="' . h($headerImage) . '" alt=""></div>'
            : '';

        $createdAt = $advertisement->created_at ?? null;
        $submittedDate = $createdAt instanceof \DateTimeInterface
            ? $createdAt->format('d-m-Y')
            : (string)$createdAt;

        $vacancies = $this->fetchTable('PostAdvertisementVacancies')
            ->getVacanciesByAdvertisement($appId);
        $vacancyHtml = '';
        $index = 1;
        foreach ($vacancies as $vacancy) {
            $vacancyHtml .= '<tr>'
                . '<td>' . h($index) . '</td>'
                . '<td>' . h($vacancy['school_name'] ?? '') . '</td>'
                . '<td>' . h($vacancy['school_udise_code'] ?? '') . '</td>'
                . '<td>' . h($vacancy['post_name'] ?? '') . '</td>'
                . '<td>' . h($vacancy['category'] ?? '') . '</td>'
                . '<td>' . h($vacancy['vacancy_count'] ?? '') . '</td>'
                . '</tr>';
            $index++;
        }
        if ($vacancyHtml === '') {
            $vacancyHtml = '<tr><td colspan="6">पदांचा तपशील उपलब्ध नाही.</td></tr>';
        }

        $reviewFieldsHtml = '';
        foreach ($reviewFields as $field) {
            $reviewFieldsHtml .= '<tr>'
                . '<td>✓</td>'
                . '<td>' . h($field['label']) . '</td>'
                . '<td>' . nl2br(h($field['value'] !== '' ? $field['value'] : 'माहिती उपलब्ध नाही')) . '</td>'
                . '<td>' . nl2br(h($field['remark'])) . '</td>'
                . '</tr>';
        }

        $html = '<!DOCTYPE html>
            <html lang="mr">
            <head>
                <meta charset="UTF-8">
                <style>
                @page{size:A4 portrait;margin:12mm}
                body{font-family:"Kokila","Arial Unicode MS","Noto Sans Devanagari","Mangal",sans-serif;font-size:24px;line-height:1.7;margin:0;padding:0;color:#111}
                .letter-page{width:100%;box-sizing:border-box}
                .header-wrap{text-align:center;margin:0 auto 12px auto}
                .header-img{display:block;width:100%;height:auto;margin:0 auto 8px auto}
                .letter-title{font-size:20px;font-weight:700;text-align:center;margin-top:6px;letter-spacing:.5px}
                .approval-order-heading{width:100%;box-sizing:border-box;text-align:center;font-family:inherit;font-size:24px;font-weight:bold;line-height:1.5;text-indent:0;margin:10px 0 15px 0;padding:0}
                .qrcode-img{width:300px;border:2px solid #1da5bd}
                .meta-table{width:100%;border-collapse:collapse;margin-bottom:15px}
                .meta-table td{vertical-align:top;padding:2px 0}
                .text-right{text-align:right}
                .recipient{margin:15px 0;line-height:1.6}
                .indent{display:inline-block;margin-left:20px}
                .subject{font-weight:bold;margin:15px 0;padding:6px 10px;background-color:#f4f4f4;border-left:3px solid #666;text-align:left;text-indent:0}
                .reference{margin-bottom:15px}
                .content{width:100%;box-sizing:border-box;text-align:justify;text-indent:0;margin-top:15px;line-height:1.7;overflow-wrap:break-word}
                .content p{width:100%;box-sizing:border-box;margin:10px 0;padding:0;text-indent:30px;text-align:justify;line-height:1.7;overflow-wrap:break-word;word-wrap:break-word}
                .content p b,.content p strong{font-family:inherit;font-size:inherit;line-height:inherit;font-weight:bold;vertical-align:baseline;overflow-wrap:break-word;word-wrap:break-word}
                .content table{width:100%;border:1px solid green;border-collapse:collapse;table-layout:fixed;margin:15px 0;page-break-inside:auto}
                .content th,.content td{text-indent:0;text-align:center;vertical-align:top;box-sizing:border-box;overflow-wrap:break-word;word-wrap:break-word;word-break:break-word}
                .content th{border:1px solid green;padding:5px;font-size:13px;font-weight:bold;line-height:1.4;background-color:#f5f5f5}
                .content td{border:1px solid #000;padding:6px 4px;font-size:13px;line-height:1.4}
                .content tr{page-break-inside:avoid}
                .signature-table{width:100%;margin-top:50px;border-collapse:collapse;page-break-inside:avoid}
                .copy-section{margin-top:40px;padding-top:10px;border-top:1px dashed #aaa;font-size:13px;page-break-inside:avoid}
                .right{float:right}
                .signature-wrap{width:100%;margin-top:40px;clear:both}
                .signature-block{float:right;width:260px;text-align:right;margin-top:10px;margin-bottom:10px}
                .signature{text-align:right;margin:0}
                .return-dsc-signature-block{width:260px;margin-left:auto;margin-top:10px;text-align:right;page-break-inside:avoid}
                .return-dsc-signature-label{margin:0;text-align:right}
                .return-dsc-signature-area{height:75px;width:260px;margin-left:auto}
                .return-dsc-signature-marker{display:block;font-family:Arial,sans-serif;font-size:8px;line-height:10px;color:#fff;white-space:nowrap}
                .copy-to{margin-top:70px;clear:both;font-weight:600}
                .copy-to p{text-indent:0}
                table{border-collapse:collapse;width:100%;table-layout:fixed}
                th,td{border:1px solid #000;padding:6px 4px;vertical-align:top;text-align:center;word-wrap:break-word}
                .content table,.content th,.content td{text-indent:0;text-align:center;vertical-align:top;box-sizing:border-box;overflow-wrap:break-word;word-wrap:break-word}
                </style>
            </head>
            <body>'
            . $headerHtml
            .'<div class="approval-order-heading">आदेश :-</div>'
            . '<p><strong>प्रति,</strong><br>अध्यक्ष / सचिव, संबंधित संस्था</p>'
            . '<p><strong>विषय:</strong> जाहिरात परवानगी प्रस्तावातील त्रुटींची पूर्तता करण्यासाठी प्रस्ताव परत पाठविणेबाबत.</p>'
            . '<p><strong>जा.क्र.:</strong> जाहिरात-दुरुस्ती/' . h($appId)
            . '<span style="float:right"><strong>दिनांक:</strong> ' . h(date('d-m-Y')) . '</span></p>'
            . '<p><strong>संस्थेचे नाव:</strong> ' . h($advertisement->institution_name ?? '')
            . '<br><strong>संस्था कोड:</strong> ' . h($advertisement->institution_code ?? '')
            . '<br><strong>अर्ज क्रमांक:</strong> ' . h($appId)
            . '<br><strong>अर्ज दिनांक:</strong> ' . h($submittedDate) . '</p>'
            . '<p>आपल्या संस्थेने सादर केलेल्या प्रस्तावाची तपासणी केली असता खालील पदांचा प्रस्ताव प्राप्त झाला आहे:</p>'
            . '<table><thead><tr><th>अ.क्र.</th><th>शाळेचे नाव</th><th>UDISE</th><th>पद</th><th>प्रवर्ग</th><th>पदसंख्या</th></tr></thead>'
            . '<tbody>' . $vacancyHtml . '</tbody></table>'
            . '<p><strong>दुरुस्तीकरिता निवडलेली माहिती:</strong></p>'
            . '<table class="review-table"><colgroup><col style="width:7%"><col style="width:25%"><col style="width:28%"><col style="width:40%"></colgroup>'
            . '<thead><tr><th>Select</th><th>Field Name</th><th>Current Value</th><th>Remarks</th></tr></thead>'
            . '<tbody>' . $reviewFieldsHtml . '</tbody></table>'
            . '<p><strong>त्रुटी / दुरुस्तीचा शेरा:</strong></p>'
            . '<div class="reason">' . nl2br(h($returnReason)) . '</div>'
            . '<p>वरील त्रुटींची पूर्तता करून आवश्यक दुरुस्तीसह प्रस्ताव पुन्हा सादर करावा.</p>'
            . '<div class="return-dsc-signature-block" id="return-dsc-signature-position"><p class="return-dsc-signature-label">स्वाक्षरी/-</p>'
            . '<span class="return-dsc-signature-marker">DSC_RETURN_POSITION_2027</span>'
            . '<div class="return-dsc-signature-area"></div></div>'
            . '</body></html>';

        if (file_put_contents($temporaryHtmlPath, $html) === false) {
            throw new \RuntimeException('Unable to write correction document HTML.');
        }

        $wkhtmltopdfBinary = $this->findWkhtmltopdfBinary();
        if ($wkhtmltopdfBinary === null) {
            throw new \RuntimeException('wkhtmltopdf is not installed or not available in PATH.');
        }

        $command = sprintf(
            '%s --enable-local-file-access --encoding UTF-8 --page-size A4 %s %s',
            escapeshellarg($wkhtmltopdfBinary),
            escapeshellarg($temporaryHtmlPath),
            escapeshellarg($outputPath)
        );
        exec($command . ' 2>&1', $output, $statusCode);
        if ($statusCode !== 0 || !is_file($outputPath)) {
            throw new \RuntimeException('Correction PDF generation failed: ' . implode("\n", $output));
        }

        unlink($temporaryHtmlPath);
        return $relativePath;
    } catch (\Throwable $exception) {
        if ($temporaryHtmlPath !== null && is_file($temporaryHtmlPath)) {
            unlink($temporaryHtmlPath);
        }
        if ($outputPath !== null && is_file($outputPath)) {
            unlink($outputPath);
        }
        error_log('generateAdvertisementReturnPdf failed: ' . $exception->getMessage());
        return null;
    }
}


}
