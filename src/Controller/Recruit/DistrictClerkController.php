<?php
namespace App\Controller\Recruit;


use App\Controller\AppController;
use Cake\Datasource\ConnectionManager;
use Cake\ORM\TableRegistry;
use Cake\Http\Client;
use Cake\Http\Exception\BadRequestException;
use Cake\Http\Response;
use Cake\I18n\FrozenTime;
use DateTime;
use stdClass;
use Cake\Routing\Router;
use Cake\Core\Configure;
use Laminas\Diactoros\UploadedFile;
use App\Service\EsdlStorageService;
use App\Service\SmsNotificationService;
use Cake\Log\Log;

class DistrictClerkController extends AppController
{
    private $user_id;
    private $username;
    private $UD;
    private $did;
    private $dcode;
    private $statuses;
    private $Jurisdiction;
    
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
            'ng2gApproveTransfer',
            'ng2gRejectTransfer',
            'advertisementPostforword',
            'advertisementVacancyAjax',
            'getStaffOnboardingDetails',
            'staffOnboardApprove',
            'staffOnboardReject',
            'staffOnboardForward',
            'addApplicationLog',
            'updateAdvertisementEducationLevel',
            'deleteAdvertisement'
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
        if ($role !== 'district') {
            $this->Flash->error('Access denied.');
            return $this->redirect(['controller' => 'Recruit', 'action' => 'login']);
        }

        $this->user_id = $this->request->getSession()->read('Auth.User.id');
        $this->username = $this->request->getSession()->read('Auth.User.username');
        $user = $this->request->getSession()->read('Auth.User');
        $district = $this->request->getSession()->read('Auth.District');
        $this->did =  $district->id;
        $this->dcode =  $district->code;
        $this->Jurisdiction =  $district->Jurisdiction;
        $this->statuses = [
                                'eo_clerk_primary_desk_pending','eo_clerk_secondary_desk_pending'
                        ];
        $this->set('user', $user);
        $this->set('district', $district);       
        $event->setResult(false); // Correct way to set a result or stop the flow
    	return; // Do not return a value
    }

    public function dashboard()
    {                
        $this->Authorization->skipAuthorization();
        $this->viewBuilder()->setLayout('recruit-district-clerk');

       /* $schoolsTable = TableRegistry::getTableLocator()->get('Schools');

        //$schools = $schoolsTable->find()->where(['cluster_code' => $this->username])->all();

        $schools = $schoolsTable->find()
                ->join([
                    'Clusters' => [
                        'table' => 'clusters',
                        'type' => 'INNER',
                        'conditions' => 'Clusters.code = Schools.cluster_code'
                    ],
                    'Blocks' => [
                        'table' => 'blocks',
                        'type' => 'INNER',
                        'conditions' => 'Blocks.code = Clusters.block_code::int'
                    ]
                ])
                ->where([
                    'Blocks.district_code' => (int) $this->dcode
                ])
                ->all();

    
       
        $totalSchools = $schools->count();
        // Schools with school_close = 'NO'
        $openSchools = $schools->filter(function ($school) {
            return $school->school_close === 'NO';
        })->count();
        $closeSchools = $totalSchools - $openSchools;
        */

         $postAdvertisementTable = $this->fetchTable('PostAdvertisement');
        $advertisementStatusCounts = [
            'total' => 0,
            'pending' => 0,
            'approved' => 0,
            'rejected' => 0,
            'resubmission' => 0
        ];

         $districtSansthaCodes = $this->fetchTable('Sansthas')->find()
            ->select(['code'])
            ->where(['district_code' => (int)$this->dcode]);

        $advertisementStatusRows = $postAdvertisementTable->find()
            ->select([
                'status' => 'PostAdvertisement.status',
                'count' => $postAdvertisementTable->find()->func()->count('PostAdvertisement.id')
            ])
            ->innerJoin(
                ['Sansthas' => 'sansthas'],
                'Sansthas.code = PostAdvertisement.institution_code'
            )
            ->where([
            		'PostAdvertisement.is_direct_approved' => 0,		
                    'PostAdvertisement.institution_code IN' => $districtSansthaCodes
            ])
            ->group(['PostAdvertisement.status'])
            ->all();

   

        foreach ($advertisementStatusRows as $statusRow) {
            $count = (int)$statusRow->count;
            $advertisementStatusCounts['total'] += $count;

            if ($statusRow->status === 'pending') {
                $advertisementStatusCounts['pending'] = $count;
            } elseif ($statusRow->status === 'approved') {
                $advertisementStatusCounts['approved'] = $count;
            } elseif ($statusRow->status === 'rejected') {
                $advertisementStatusCounts['rejected'] = $count;
            } elseif (in_array($statusRow->status, ['send_back_correction', 'resubmission_required'], true)) {
                $advertisementStatusCounts['resubmission'] += $count;
            }
        }

        /* $staffTransfersTable = TableRegistry::getTableLocator()->get('StaffTransfers');
        

        $ng2gCount = $staffTransfersTable->find()
                ->select(['StaffTransfers.id'])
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
                    ]
                    
                ])     
                ->where([
                    'StaffTransfers.status IN' => $this->statuses,
                    'StaffTransfers.stage1_fwd_to' => $this->Jurisdiction,
                    'StaffTransfers.stage1_fwd_to_target' => (int) $this->dcode
                ])                
            ->count();


        
               
                
        $postWorkingTable = $this->fetchTable('PostWorking');

        $im_ng2gCount = $postWorkingTable->find()
                ->select(['transfer_id' => 'snt.id'])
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
               // 'PostWorking.ac_year' => $acYear,
                'PostWorking.aid_id IN' => [2,3,4,5,6]
            ])

            ->order([
                'PostWorking.date_of_joining' => 'ASC'
            ])
            ->count();
            */

        /* 
        $staffsTable = TableRegistry::getTableLocator()->get('Staffs');

        $query = $staffsTable->find()
            ->select([
                'current_post_aid_type',
                'emp_type',
                'count' => $staffsTable->find()->func()->count('*')
            ])
            ->join([
                'Schools' => [
                    'table' => 'schools',
                    'type' => 'INNER',
                    'conditions' => 'Schools.udise_code = Staffs.udise_code'
                ],
                 'Sansthas' => [
                    'table' => 'sansthas',
                    'type' => 'INNER',
                    'conditions' => 'Sansthas.code = Schools.sanstha_code'
                ]
            ])
            ->where(['schools.sanstha_code' => $this->username])
            ->group([
                'current_post_aid_type',
                'emp_type'
            ]);
           
        $result = [];

        foreach ($query as $row) {
            $adType = 'self';
            if('100%_AIDED' == $row->current_post_aid_type){
                $adType = 'full';
            }else if('PARTIALLY AIDED' == $row->current_post_aid_type){
                $adType = 'part';
            }
            $result[$adType][$row->emp_type] = $row->count;
        }


        
        //pending','in_progress','completed
        //$updateStatus = array('p' => array('t'=>0,'n'=>0,'s'=>0),'i' => array('t'=>0,'n'=>0,'s'=>0),'c' => array('t'=>0,'n'=>0,'s'=>0));

        $onboard = $staffsTable->find()
            ->select([                
                'staff_update_status','emp_type',
                'count' => $staffsTable->find()->func()->count('*')
            ])
            ->join([
                'Schools' => [
                    'table' => 'schools',
                    'type' => 'INNER',
                    'conditions' => 'Schools.udise_code = Staffs.udise_code'
                ],
                 'Sansthas' => [
                    'table' => 'sansthas',
                    'type' => 'INNER',
                    'conditions' => 'Sansthas.code = Schools.sanstha_code'
                ]
            ])
           ->where(['schools.sanstha_code' => $this->username])     
            ->group(['staff_update_status','emp_type']);

            

        
        foreach ($onboard as $row) {
            $updateStatus[$row->staff_update_status][$row->emp_type] =  $row->count;           
        }*/
        
        
       // pending
       //  $sanchPostSanctionWorkingTable = TableRegistry::getTableLocator()->get('SanchPostSanctionWorking');

       /* echo "<pre>";
        print_r($updateStatus);
        exit;*/

       

        $this->set('cluster_code', $this->username);
        //$this->set('schools', $schools);
        //$this->set('totalSchools', $totalSchools);
        //$this->set('openSchools', $openSchools);
        //$this->set('closeSchools', $closeSchools);
        //$this->set('im_ng2gCount', $im_ng2gCount);
        //$this->set('ng2gCount', $ng2gCount);
        $this->set('advertisementStatusCounts', $advertisementStatusCounts);

       // $this->set('updateStatus', $updateStatus);
        //$this->set('staffsType', $result);


        //$this->render('/Headmaster/dashboard');
    }

    public function ng2gReturnedTransfer()
    {
        $this->Authorization->skipAuthorization();
        $this->viewBuilder()->setLayout('recruit-district-clerk');
    
        $staffTransfersTable = TableRegistry::getTableLocator()->get('StaffTransfers');
        
        
        if($this->Jurisdiction == 1){
            $status= ['eo_clerk_primary_desk_returned','eo_clerk_primary_desk_forwarded'];
        }else{
            $status= ['eo_clerk_secondary_desk_returned','eo_clerk_secondary_desk_forwarded'];                   
        }
        


        $ng2g = $staffTransfersTable->find()
                ->select([
                            'block' => 'Blocks.name',
                            'cluster' => 'Clusters.name',
                            'StaffTransfers.id', 
                            'StaffTransfers.created_at', 
                            'StaffTransfers.staff_id', 
                            'StaffTransfers.employee_name', 
                            'StaffTransfers.designation',
                            'institution_name', 
                            'StaffTransfers.created_at',  // newly added
                            'StaffTransfers.school_name', 
                            'StaffTransfers.school_name_at_transfer', 
                            'StaffTransfers.staff_type_name', 
                            'StaffTransfers.aid_name',
                            'StaffTransfers.status'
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
                    ]
                    
                ])     
                ->where([

                    'StaffTransfers.status IN' => $status,
                    'StaffTransfers.stage1_fwd_to' => $this->Jurisdiction,
                    'StaffTransfers.stage1_fwd_to_target' => (int) $this->dcode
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
    public function ng2gTransfer()
    {
        $this->Authorization->skipAuthorization();
        $this->viewBuilder()->setLayout('recruit-district-clerk');   
        $staffTransfersTable = TableRegistry::getTableLocator()->get('StaffTransfers');   
        $ng2g = $staffTransfersTable->find()
                ->select([
                            'block' => 'Blocks.name',
                            'cluster' => 'Clusters.name',
                            'StaffTransfers.id', 
                            'StaffTransfers.created_at', 
                            'StaffTransfers.staff_id', 
                            'StaffTransfers.employee_name', 
                            'StaffTransfers.designation',
                            'institution_name', 
                            'StaffTransfers.created_at',  // newly added
                            'StaffTransfers.school_name', 
                            'StaffTransfers.school_name_at_transfer', 
                            'StaffTransfers.staff_type_name', 
                            'StaffTransfers.aid_name',
                            'StaffTransfers.status'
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
                    ]
                    
                ])     
                ->where([
                    'StaffTransfers.status IN' => $this->statuses,
                    'StaffTransfers.stage1_fwd_to' => $this->Jurisdiction,
                    'StaffTransfers.stage1_fwd_to_target' => (int) $this->dcode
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
            
            $app_stage = 'eo_clerk_primary_approved';
            $status= 'eo_superintendent_primary_desk_pending';
            if($transfer->stage1_fwd_to == 1){
                $app_stage = 'eo_clerk_primary_approved';
                $status= 'eo_superintendent_primary_desk_pending';
            }else if($transfer->stage1_fwd_to == 2){
                $app_stage = 'eo_clerk_secondary_approved';
                $status= 'eo_superintendent_secondary_desk_pending';
            }
            
            //'pending'::staff_update_statuses_enum
            $staffData = [               
                'status'            => $status, 
                'eo_clk_remark'        => $data['app_remark'] ?? null,
                'eo_clk_replied_by' => $this->user_id,
                'eo_clk_replied_at'  =>  time()           

            ];
            $config = Configure::read('ESDL');
            //staff/<staff_id>/transfers
            //staff/<staff_id>/docs
            $bucketPath = $config['mode'].'/staff/transfers/'.$transfer->id;        

            if (!empty($data['app_doc']) && $data['app_doc']->getError() === UPLOAD_ERR_OK) {

                $file = $data['app_doc'];
                
                if ($file->getClientMediaType() !== 'application/pdf') {
                    $connection->rollback();
                    return $this->response
                        ->withType('application/json')
                        ->withStringBody(json_encode([
                            'success' => false,
                            'message' => 'Must be a PDF File'
                        ]));
                }

                if ($file->getSize() > (2 * 1024 * 1024)) {
                    $connection->rollback();
                    return $this->response
                        ->withType('application/json')
                        ->withStringBody(json_encode([
                            'success' => false,
                            'message' => 'Exceeds 2MB limit File'
                        ]));
                }

                if (!$file || $file->getError() !== UPLOAD_ERR_OK) {
                    $connection->rollback();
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
                $newFileName = 'eo_clk_replied_file.' . $extension;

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

                $staffData['eo_clk_replied_file'] = $fileName;
            } 
    
            
            $transfer = $staffTransferTable->patchEntity($transfer, $staffData);

            if ($transfer->hasErrors()) {
                $connection->rollback();
                return $this->response
                    ->withType('application/json')
                    ->withStringBody(json_encode([
                        'success' => false,
                        'message' => 'Unable to upload file'
                    ]));
            }

            if (!$staffTransferTable->save($transfer)) {
                $connection->rollback();
                return $this->response
                    ->withType('application/json')
                    ->withStringBody(json_encode([
                        'success' => false,
                        'message' => 'Unable to reject staff transfer'
                    ]));
            }

            $ng2g_id = $transfer->id;            
            $stTime = time();
            $ng2gApplicationLogsTable = $this->fetchTable('Ng2gApplicationLogs');
            $logData = [
                'ng2g_id'      => $ng2g_id,
                'transaction_id' => $stTime,
                'app_stage'    => $app_stage,
                'stage_remark' => $data['app_remark'] ?? null,
                'created_by'   => $this->user_id,
                'created_at'   => $stTime
            ];

            $log = $ng2gApplicationLogsTable->newEntity($logData);

            if (!$ng2gApplicationLogsTable->save($log)){
                $connection->rollback();
                return $this->response
                    ->withType('application/json')
                    ->withStringBody(json_encode([
                        'success' => false,
                        'message' => 'Unable to Approve Application'
                    ]));  
            }
            $connection->commit();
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
                'status'            => 'eo_clk_rejected', 
                'eo_clk_remark'        => $data['reject_remark'] ?? null,
                'eo_clk_replied_by' => $this->user_id,
                'eo_clk_replied_at'  =>  time()           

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
                $newFileName = 'eo_clk_replied_file.' . $extension;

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

                $staffData['eo_clk_replied_file'] = $fileName;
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

            $app_stage = 'eo_clerk_primary_rejected';           
            if($transfer->stage1_fwd_to == 1){
                $app_stage = 'eo_clerk_primary_rejected';               
            }else if($transfer->stage1_fwd_to == 2){
                $app_stage = 'eo_clerk_secondary_rejected';                
            }
            $ng2g_id = $transfer->id;            
            $stTime = time();
            $ng2gApplicationLogsTable = $this->fetchTable('Ng2gApplicationLogs');
            $logData = [
                'ng2g_id'      => $ng2g_id,
                'transaction_id' => $stTime,
                'app_stage'    => $app_stage,
                'stage_remark' => $data['reject_remark'] ?? null,
                'created_by'   => $this->user_id,
                'created_at'   => $stTime
            ];

            $log = $ng2gApplicationLogsTable->newEntity($logData);

            if (!$ng2gApplicationLogsTable->save($log)){
                $connection->rollback();
                return $this->response
                    ->withType('application/json')
                    ->withStringBody(json_encode([
                        'success' => false,
                        'message' => 'Unable to reject Application'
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


    
     public function advertisementList()
    {
      
        $districtTable = TableRegistry::getTableLocator()->get('Districts');
        $districts = $districtTable->find()->all();
        $regionTable = TableRegistry::getTableLocator()->get('Regions');
        $regions = $regionTable->find()->all();
        
        $this->Authorization->skipAuthorization();
        $this->viewBuilder()->setLayout('recruit-district-clerk');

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
        $ng2g = $postAdvertisementTable->getAdvertisementdistrictList(null, null, null, (int)$this->dcode);       
       
        Log::info('District dcode: ' . (int)$this->dcode);
        Log::info('District Clerk Advertisement List: ' . json_encode($ng2g));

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

        $this->set('ddovacant', $ddovacant);               
        $this->set('ng2g', $ng2g);
        $this->set('schools', $schools);
        $this->set('casteCategories', $casteCategoriesDetails); 
        $this->set('horizontalCategories', $horizontalCategoriesDetails);        
        $this->set('districts', $districts);
        $this->set('regions', $regions);


    }

    public function availableVacantPosts()
    {
        $this->Authorization->skipAuthorization();
        $this->viewBuilder()->setLayout('recruit-district-clerk');

        $usedPostIds = $this->fetchTable('PostAdvertisementVacancies')
            ->find()
            ->select(['post_id'])
            ->where(['post_id IS NOT' => null]);

        $vacancies = $this->fetchTable('DdoVacantMaster')
            ->find()
            ->select([
                'DdoVacantMaster.id',
                'DdoVacantMaster.post_id',
                'DdoVacantMaster.post_name',
                'DdoVacantMaster.sanch_post_id',
                'DdoVacantMaster.prefix',
                'school_name' => 'Schools.school_name',
                'udise_code' => 'Schools.udise_code',
            ])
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
                //'Sansthas.district_code' => (int)$this->dcode,
            ])
            ->order([
                'Schools.school_name' => 'ASC',
                'DdoVacantMaster.post_name' => 'ASC',
            ])
            ->all();
        //available-vacant-posts
        $this->set('vacancies', $vacancies);
    }

    public function notAvailableVacantPosts()
    {
        $this->Authorization->skipAuthorization();
        $this->viewBuilder()->setLayout('recruit-district-clerk');

        $mappedPostIds = $this->fetchTable('PostAdvertisementVacancies')
            ->find()
            ->select(['post_id'])
            ->where(['post_id IS NOT' => null]);

        $vacancies = $this->fetchTable('DdoVacantMaster')
            ->find()
            ->select([
                'DdoVacantMaster.id',
                'DdoVacantMaster.post_id',
                'DdoVacantMaster.post_name',
                'DdoVacantMaster.prefix',
                'school_name' => 'Schools.school_name',
                'udise_code' => 'Schools.udise_code',
            ])
            ->innerJoin(
                ['Schools' => 'schools'],
                'CAST(Schools.udise_code AS VARCHAR) = DdoVacantMaster.school_udise_code'
            )
            ->innerJoin(
                ['Sansthas' => 'sansthas'],
                'Schools.sanstha_code = Sansthas.code'
            )
            ->where([
                'DdoVacantMaster.id IN' => $mappedPostIds,
                //'Sansthas.district_code' => (int)$this->dcode,
            ])
            ->order([
                'Schools.school_name' => 'ASC',
                'DdoVacantMaster.post_name' => 'ASC',
            ])
            ->all();
        //not-available-vacant-posts
        $this->set('vacancies', $vacancies);
    }

    public function unqualifiedAdvertisements()
    {
        $this->Authorization->skipAuthorization();
        $this->viewBuilder()->setLayout('recruit-district-clerk');

        $districtSansthaCodes = $this->fetchTable('Sansthas')->find()
            ->select(['code'])
            ->where(['district_code' => (int)$this->dcode]);
        $advertisementsTable = $this->fetchTable('PostAdvertisement');
        $advertisements = $advertisementsTable->find()
            ->select([
                'PostAdvertisement.id',
                'PostAdvertisement.institution_name',
                'PostAdvertisement.institution_code',
                'PostAdvertisement.created_at',
                'PostAdvertisement.status',
                'PostAdvertisement.is_primary',
                'PostAdvertisement.secondary',
                'PostAdvertisement.higher_secondary',
            ])
            ->contain(['PostAdvertisementVacancies'])
            ->where([
                'PostAdvertisement.is_direct_approved' => 1,
                'PostAdvertisement.is_primary' => 0,
                'PostAdvertisement.secondary' => 1,
                'PostAdvertisement.higher_secondary' => 0,
                //'PostAdvertisement.institution_code' => '271411SC060',
            ])
            ->order(['PostAdvertisement.created_at' => 'DESC'])
            ->all();

        $this->set('advertisements', $advertisements);
        $this->set('educationLevelOptions', [
            'is_primary' => 'प्राथमिक',
            'secondary' => 'माध्यमिक',
            'higher_secondary' => 'उच्च माध्यमिक',
        ]);
    }

    public function updateAdvertisementEducationLevel()
    {
        $this->Authorization->skipAuthorization();
        $this->request->allowMethod(['post']);

        $idInput = $this->request->getData('id');
        $advertisementId = is_scalar($idInput)
            ? filter_var((string)$idInput, FILTER_VALIDATE_INT)
            : false;
        $educationLevel = $this->request->getData('education_level');
        $educationLevelFields = [
            'is_primary',
            'secondary',
            'higher_secondary',
        ];

        if (
            $advertisementId === false ||
            $advertisementId < 1 ||
            !is_string($educationLevel) ||
            !in_array($educationLevel, $educationLevelFields, true)
        ) {
            $this->Flash->error('कृपया वैध शैक्षणिक स्तर निवडा.');
            return $this->redirect([
                'action' => 'unqualifiedAdvertisements',
            ]);
        }

        $districtSansthaCodes = $this->fetchTable('Sansthas')->find()
            ->select(['code'])
            ->where(['district_code' => (int)$this->dcode]);
        $postAdvertisementTable = $this->fetchTable('PostAdvertisement');
        $advertisement = $postAdvertisementTable->find()
            ->where([
                'PostAdvertisement.id' => $advertisementId,
                'PostAdvertisement.is_direct_approved' => 1,
                'PostAdvertisement.is_primary' => 0,
                'PostAdvertisement.secondary' => 0,
                'PostAdvertisement.higher_secondary' => 0,
                //'PostAdvertisement.institution_code IN' => $districtSansthaCodes,
            ])
            ->first();

        if ($advertisement === null) {
            $this->Flash->error('जाहिरात उपलब्ध नाही किंवा ती अद्ययावत करता येत नाही.');
            return $this->redirect([
                'action' => 'unqualifiedAdvertisements',
            ]);
        }

        foreach ($educationLevelFields as $field) {
            $advertisement->{$field} = $field === $educationLevel ? 1 : 0;
        }

        if (!$postAdvertisementTable->save($advertisement)) {
            Log::error(sprintf(
                'Could not update education level for post advertisement %d: %s',
                $advertisementId,
                json_encode($advertisement->getErrors(), JSON_UNESCAPED_UNICODE)
            ));
            $this->Flash->error('शैक्षणिक स्तर अद्ययावत करता आला नाही.');
            return $this->redirect([
                'action' => 'unqualifiedAdvertisements',
            ]);
        }

        $this->Flash->success('शैक्षणिक स्तर यशस्वीरित्या अद्ययावत केला.');
        return $this->redirect([
            'action' => 'unqualifiedAdvertisements',
        ]);
    }

    public function deleteAdvertisement()
    {
        $this->Authorization->skipAuthorization();
        $this->request->allowMethod(['post']);

        $idInput = $this->request->getData('id');
        $advertisementId = is_scalar($idInput)
            ? filter_var((string)$idInput, FILTER_VALIDATE_INT)
            : false;

        if ($advertisementId === false || $advertisementId < 1) {
            $this->Flash->error('वैध जाहिरात निवडा.');
            return $this->redirect(['action' => 'unqualifiedAdvertisements']);
        }

        $districtSansthaCodes = $this->fetchTable('Sansthas')->find()
            ->select(['code'])
            ->where(['district_code' => (int)$this->dcode]);

        $advertisementsTable = $this->fetchTable('PostAdvertisement');
        $advertisement = $advertisementsTable->find()
            ->where([
                'PostAdvertisement.id' => $advertisementId,
                'PostAdvertisement.is_direct_approved' => 1,
                'PostAdvertisement.is_primary' => 0,
                'PostAdvertisement.secondary' => 1,
                'PostAdvertisement.higher_secondary' => 0,
                'PostAdvertisement.institution_code' => '271411SC060',
            ])
            ->contain(['PostAdvertisementVacancies'])
            ->first();

        if ($advertisement === null) {
            $this->Flash->error('जाहिरात उपलब्ध नाही किंवा ती हटवता येत नाही.');
            return $this->redirect(['action' => 'unqualifiedAdvertisements']);
        }

        $vacancyIds = [];
        foreach ($advertisement->post_advertisement_vacancies as $vacancy) {
            $vacancyIds[] = (string)$vacancy->id;
        }

        if (!empty($vacancyIds)) {
            $onboardingTable = $this->fetchTable('StaffOnboardingAppointments');
            $linkedOnboardingCount = $onboardingTable->find()
                ->where(['staff_id IN' => $vacancyIds])
                ->count();

            if ($linkedOnboardingCount > 0) {
                $this->Flash->error('अर्जदार किंवा ऑनबोर्डिंग नोंद असल्याने ही जाहिरात हटवता येणार नाही.');
                return $this->redirect(['action' => 'unqualifiedAdvertisements']);
            }
        }

        $connection = ConnectionManager::get('default');
        $connection->begin();

        try {
          /*
            $this->fetchTable('PostAdvertisementAuditLogs')->deleteAll([
                'post_advertisement_id' => $advertisementId,
            ]);
            $this->fetchTable('PostAdvertisementUploadTokens')->deleteAll([
                'post_advertisement_id' => (string)$advertisementId,
            ]);
            $this->fetchTable('PostAdvertisementVacancies')->deleteAll([
                'post_advertisement_id' => $advertisementId,
            ]);

            if (!$advertisementsTable->delete($advertisement)) {
                throw new \RuntimeException('Could not delete post advertisement.');
            }
         */

            $connection->commit();
            $this->Flash->success('जाहिरात आणि संबंधित डेटा यशस्वीरित्या हटवला.');
        } catch (\Throwable $exception) {
            $connection->rollback();
            Log::error(sprintf(
                'Could not delete post advertisement %d: %s',
                $advertisementId,
                $exception->getMessage()
            ));
            $this->Flash->error('जाहिरात आणि संबंधित डेटा हटवता आला नाही.');
        }

        return $this->redirect(['action' => 'unqualifiedAdvertisements']);
    }

    public function nonteachingDataCheck()
    {
        $this->Authorization->skipAuthorization();
        $this->viewBuilder()->setLayout('recruit-district-clerk');

        $udiseCodeInput = $this->request->getQuery('udise_code');
        $udiseCode = is_scalar($udiseCodeInput) ? trim((string)$udiseCodeInput) : '';
        $isSearchSubmitted = $this->request->getQuery('udise_code') !== null;
        $isValidUdiseCode = preg_match('/^\d{1,20}$/', $udiseCode) === 1;
        $isSchoolInDistrict = false;

        $dataSets = [
            'sanctionedPosts' => [],
            'workingPosts' => [],
            'ddoVacancies' => [],
        ];

        if ($isSearchSubmitted && $isValidUdiseCode) {
            $connection = ConnectionManager::get('default');
            $school = $connection->execute(
                'SELECT 1
                FROM schools s
                INNER JOIN clusters c ON c.code = s.cluster_code
                INNER JOIN blocks b ON b.code = c.block_code::int
                WHERE CAST(s.udise_code AS VARCHAR) = ?                   
                LIMIT 1',
                [$udiseCode]
            )->fetch('assoc');
            $isSchoolInDistrict = $school !== false;

            if ($isSchoolInDistrict) {
                $dataSets['sanctionedPosts'] = $connection->execute(
                    'SELECT * FROM nonteaching_sanch_post_master WHERE schcd = ? ORDER BY id',
                    [$udiseCode]
                )->fetchAll('assoc');
                $dataSets['workingPosts'] = $connection->execute(
                    'SELECT * FROM nonteaching_working_post_details WHERE school_udise_id = ? ORDER BY id',
                    [$udiseCode]
                )->fetchAll('assoc');
                $dataSets['ddoVacancies'] = $connection->execute(
                    'SELECT * FROM ddo_vacant_master WHERE school_udise_code = ? ORDER BY id',
                    [$udiseCode]
                )->fetchAll('assoc');
            }
        }

        $this->set('udiseCode', $udiseCode);
        $this->set('isSearchSubmitted', $isSearchSubmitted);
        $this->set('isValidUdiseCode', $isValidUdiseCode);
        $this->set('isSchoolInDistrict', $isSchoolInDistrict);
        $this->set('dataSets', $dataSets);
    }

    public function postAdvertisementAuditLogs()
    {
        $this->Authorization->skipAuthorization();
        $this->viewBuilder()->setLayout('recruit-district-clerk');

        $districtSansthaCodes = $this->fetchTable('Sansthas')->find()
            ->select(['code'])
            ->where(['district_code' => (int)$this->dcode]);

        $districtAdvertisementIds = $this->fetchTable('PostAdvertisement')->find()
            ->select(['id'])
            ->where(['institution_code IN' => $districtSansthaCodes]);

        $auditLogs = $this->fetchTable('PostAdvertisementAuditLogs')->find()
            ->where(['post_advertisement_id IN' => $districtAdvertisementIds])
            ->order([
                'created_at' => 'DESC',
                'id' => 'DESC',
            ])
            ->all();

        $this->set('auditLogs', $auditLogs);
    }

    public function staffOnboardApplicationLogs()
    {
        $this->Authorization->skipAuthorization();
        $this->viewBuilder()->setLayout('recruit-district-clerk');

        $districtSansthaCodes = $this->fetchTable('Sansthas')->find()
            ->select(['code'])
            ->where(['district_code' => (int)$this->dcode]);
        $appointmentsTable = $this->fetchTable('StaffOnboardingAppointments');

        $advertisementApplicationIds = $appointmentsTable->find()
            ->select(['StaffOnboardingAppointments.id'])
            ->innerJoin(
                ['PostAdvertisementVacancies' => 'post_advertisement_vacancies'],
                'CAST(StaffOnboardingAppointments.staff_id AS TEXT) = ' .
                    'CAST(PostAdvertisementVacancies.id AS TEXT)'
            )
            ->innerJoin(
                ['PostAdvertisement' => 'post_advertisement'],
                'PostAdvertisement.id = PostAdvertisementVacancies.post_advertisement_id'
            )
            ->where([
                'PostAdvertisement.institution_code IN' => $districtSansthaCodes,
            ]);

        $directApplicationIds = $appointmentsTable->find()
            ->select(['StaffOnboardingAppointments.id'])
            ->innerJoin(
                ['DdoVacantMaster' => 'ddo_vacant_master'],
                'CAST(StaffOnboardingAppointments.staff_id AS TEXT) = ' .
                    'CAST(DdoVacantMaster.id AS TEXT)'
            )
            ->innerJoin(
                ['Schools' => 'schools'],
                'CAST(Schools.udise_code AS VARCHAR) = DdoVacantMaster.school_udise_code'
            )
            ->where([
                //'Schools.sanstha_code IN' => $districtSansthaCodes,
            ]);

        $applicationLogs = $this->fetchTable('StaffOnboardApplicationLogs')->find()
            ->where([
                'OR' => [
                    ['app_id IN' => $advertisementApplicationIds],
                    ['app_id IN' => $directApplicationIds],
                ],
            ])
            ->order([
                'created_at' => 'DESC',
                'id' => 'DESC',
            ])
            ->all();

        $this->set('applicationLogs', $applicationLogs);
    }


     public function sansthaSchoolApplicationsAll()
    {
        $this->Authorization->skipAuthorization();
        $this->viewBuilder()->setLayout('recruit-district-clerk');
        $this->viewBuilder()->setTemplate('sanstha_school_applications');

        $appointmentsTable = $this->fetchTable('StaffOnboardingAppointments');
        $appointmentColumns = $appointmentsTable->getSchema()->columns();
        $select = [];
        foreach ($appointmentColumns as $column) {
            $select[$column] = 'StaffOnboardingAppointments.' . $column;
        }
        $select += [
            'sanstha_code' => 'Sansthas.code',
            'sanstha_name' => 'Sansthas.name',
            'school_name' => 'PostAdvertisementVacancies.school_name',
            'udise_code' => 'PostAdvertisementVacancies.school_udise_code',
            'post_name' => 'PostAdvertisementVacancies.post_name',
            'post_advertisement_id' => 'PostAdvertisement.id',
            'post_advertisement_status' => 'PostAdvertisement.status',
        ];

        $applications = $appointmentsTable->find()
            ->select($select)
            ->leftJoin(
                ['PostAdvertisementVacancies' => 'post_advertisement_vacancies'],
                'CAST(StaffOnboardingAppointments.staff_id AS TEXT) = CAST(PostAdvertisementVacancies.id AS TEXT)'
            )
            ->leftJoin(
                ['PostAdvertisement' => 'post_advertisement'],
                'PostAdvertisement.id = PostAdvertisementVacancies.post_advertisement_id'
            )
            ->leftJoin(
                ['Sansthas' => 'sansthas'],
                'PostAdvertisement.institution_code = Sansthas.code'
            )
            ->order(['StaffOnboardingAppointments.id' => 'DESC'])
            ->all();

        $this->set([
            'applications' => $applications,
            'appointmentColumns' => array_merge($appointmentColumns, [
                'sanstha_code',
                'sanstha_name',
                'school_name',
                'udise_code',
                'post_name',
                'post_advertisement_id',
                'post_advertisement_status',
            ]),
        ]);
    }

    public function sansthaSchoolApplications()
    {
        $this->Authorization->skipAuthorization();
        $this->viewBuilder()->setLayout('recruit-district-clerk');

        $appointmentsTable = $this->fetchTable('StaffOnboardingAppointments');
        $advertisementApplications = $appointmentsTable
            ->find()
            ->select([
                'id' => 'StaffOnboardingAppointments.id',
                'staff_id' => 'StaffOnboardingAppointments.staff_id',
                'candidate_name' => 'StaffOnboardingAppointments.candidate_name',
                'status' => 'StaffOnboardingAppointments.status',
                'created_at' => 'StaffOnboardingAppointments.created_at',
                'sanstha_code' => 'Sansthas.code',
                'sanstha_name' => 'Sansthas.name',
                'school_name' => 'PostAdvertisementVacancies.school_name',
                'udise_code' => 'PostAdvertisementVacancies.school_udise_code',
                'post_name' => 'PostAdvertisementVacancies.post_name',
                'post_advertisement_id' => 'PostAdvertisement.id',
                'post_advertisement_status' => 'PostAdvertisement.status',
            ])
            ->innerJoin(
                ['PostAdvertisementVacancies' => 'post_advertisement_vacancies'],
                'CAST(StaffOnboardingAppointments.staff_id AS TEXT) = CAST(PostAdvertisementVacancies.id AS TEXT)'
            )
            ->innerJoin(
                ['PostAdvertisement' => 'post_advertisement'],
                'PostAdvertisement.id = PostAdvertisementVacancies.post_advertisement_id'
            )
            ->innerJoin(
                ['Sansthas' => 'sansthas'],
                'PostAdvertisement.institution_code = Sansthas.code'
            )
            ->where([
               // 'Sansthas.district_code' => (int)$this->dcode,
            ])
            ->all();

        $directApplications = $this->fetchTable('DdoVacantMaster')
            ->find()
            ->select([
                'id' => 'SOA.id',
                'staff_id' => 'SOA.staff_id',
                'candidate_name' => 'SOA.candidate_name',
                'status' => 'SOA.status',
                'created_at' => 'SOA.created_at',
                'sanstha_code' => 'Sansthas.code',
                'sanstha_name' => 'Sansthas.name',
                'school_name' => 'Schools.school_name',
                'udise_code' => 'Schools.udise_code',
                'post_name' => 'DdoVacantMaster.post_name',
            ])
            ->innerJoin(
                ['Schools' => 'schools'],
                'CAST(Schools.udise_code AS VARCHAR) = DdoVacantMaster.school_udise_code'
            )
            ->innerJoin(
                ['Sansthas' => 'sansthas'],
                'Schools.sanstha_code = Sansthas.code'
            )
            ->innerJoin(
                ['SOA' => 'staff_onboarding_appointments'],
                'CAST(SOA.staff_id AS TEXT) = CAST(DdoVacantMaster.id AS TEXT)'
            )
     /*       ->where([
                'Sansthas.district_code' => (int)$this->dcode,
            ])*/
            ->all();

        $applicationsById = [];
        foreach (array_merge($directApplications->toArray(), $advertisementApplications->toArray()) as $application) {
            $applicationsById[(string)$application->id] = $application;
        }

        $applications = array_values($applicationsById);
        usort($applications, static function ($left, $right): int {
            foreach (['sanstha_name', 'sanstha_code', 'school_name', 'udise_code'] as $field) {
                $comparison = strcasecmp((string)$left->{$field}, (string)$right->{$field});
                if ($comparison !== 0) {
                    return $comparison;
                }
            }

            return (int)$right->id <=> (int)$left->id;
        });
        //sanstha-school-applications
        $this->set('applications', $applications);
    }

    public function sansthaData()
    {
        $this->Authorization->skipAuthorization();
        $this->viewBuilder()->setLayout('recruit-district-clerk');

        $sansthasTable = $this->fetchTable('Sansthas');
        $sansthas = $sansthasTable->find()
           // ->where(['Sansthas.district_code' => (int)$this->dcode])
            ->where(['Sansthas.code' => '272301SC264'])
            //->where(['Sansthas.district_code IS' => null])
            ->order(['Sansthas.name' => 'ASC'])
            ->all();

        $this->set([
            'columns' => $sansthasTable->getSchema()->columns(),
            'sansthas' => $sansthas,
        ]);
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


    public function advertisementPostforword(){

         $this->request->allowMethod(['post', 'ajax']);
        $data = $this->request->getData();
        $postAdvertisementId = $data['post_id'];
        $action = strtolower(trim($data['action'] ?? ''));
        $rejectReason = trim($data['reject_reason'] ?? '');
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

        // Convert action to database status
        $statusMap = [
            'approve'       => 'approved',
            'forward'       => 'forwarded',
            'reject'        => 'rejected',
            'correction'    => 'send_back_correction',
            'clarification' => 'request_clarification'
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

         // Reject reason is mandatory
        if ($action === 'reject' && empty($rejectReason)) {
            return $this->response
                ->withType('application/json')
                ->withStatus(400)
                ->withStringBody(json_encode([
                    'success' => false,
                    'message' => 'Reject reason is required'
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

        $previousStatus = $postAdvertisement->status;    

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

        // Update status
        $postAdvertisement->status = $newStatus;

         // Save reject reason
        if ($action === 'reject') {
            $postAdvertisement->reject_reason = $rejectReason;
        }
        if ($action === 'forward' || $action === 'approve') {
            $postAdvertisement->remark  = $forwardReason;
        }
        
         $identity = $this->request->getAttribute('identity');

        $userId = $identity
            ? $identity->getIdentifier()
            : null;

       // Save
        if ($postAdvertisementTable->save($postAdvertisement)) {

            $messages = [
                'approved' => 'Application Approved successfully',
                'forwarded' => 'Application Forwarded successfully',
                'rejected' => 'Application Rejected successfully',
                'send_back_correction' => 'Application sent back for correction successfully',
                'request_clarification' => 'Clarification requested successfully'
            ];

            $this->createAdvertisementAudit(
                    $postAdvertisementId,
                    $userId,
                    $action,
                    $previousStatus,
                    $newStatus,
                    $forwardReason,
                    1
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


     private function createAdvertisementAudit(
                        int $postAdvertisementId,
                        ?int $userId,
                        string $action,
                        ?string $previousStatus,
                        ?string $newStatus,
                        ?string $remarks = null,
                        ?int $version = null)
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
            'metadata' => null
        ]);

        return $auditTable->save($audit);
    }



    public function staffSeniorityList()
    {
      
        $mnp_npTable = TableRegistry::getTableLocator()->get('MnpNps');
        $mnp_nps = $mnp_npTable->find()->all();
        $districtTable = TableRegistry::getTableLocator()->get('Districts');
        $districts = $districtTable->find()->all();
        $regionTable = TableRegistry::getTableLocator()->get('Regions');
        $regions = $regionTable->find()->all();
        /*echo "<pre>";
        print_r($regions);
        exit;*/
        $this->Authorization->skipAuthorization();
        $this->viewBuilder()->setLayout('recruit-district-clerk');

        $schoolsTable = TableRegistry::getTableLocator()->get('Schools');

        $schools = $schoolsTable->find()->where(['sanstha_code' => $this->username])
            ->all();

        $casteCategoriesTable = TableRegistry::getTableLocator()->get('CasteCategories');
        $casteCategoriesDetails = $casteCategoriesTable->find()->all();

       
        $horizontalCategoriesTable = TableRegistry::getTableLocator()->get('HorizontalCategories');
        $horizontalCategoriesDetails = $horizontalCategoriesTable->find()->all();
 
              
        $postAdvertisementVacanciesTable = $this->fetchTable('PostAdvertisementVacancies');

       /* $districtSansthaCodes = $this->fetchTable('Sansthas')->find()
            ->select(['code'])
            ->where(['district_code' => (int)$this->dcode]);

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
                'SOA.id IS NOT' => null,
                'PostAdvertisement.institution_code IN' => $districtSansthaCodes  
            ])
            
            ->order([
                'PostAdvertisement.created_at' => 'DESC',
                'PostAdvertisementVacancies.id' => 'ASC'
            ])
            ->all();*/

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
    'District.code' => (int)$this->dcode,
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



       //echo "<pre>"; print_r($ng2g);  exit;
                    
        $this->set('ng2g', $ng2g);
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
            
          
            
            //'pending'::staff_update_statuses_enum
            $staffData = [               
                'status'            => 'Approved'        

            ];
            $config = Configure::read('ESDL');
            
            $bucketPath = $config['mode'].'/staff/onboarding/'.$onboard->id;        

            if (!empty($data['app_doc']) && $data['app_doc']->getError() === UPLOAD_ERR_OK) {

                $file = $data['app_doc'];
                
                if ($file->getClientMediaType() !== 'application/pdf') {
                    $connection->rollback();
                    return $this->response
                        ->withType('application/json')
                        ->withStringBody(json_encode([
                            'success' => false,
                            'message' => 'Must be a PDF File'
                        ]));
                }

                if ($file->getSize() > (2 * 1024 * 1024)) {
                    $connection->rollback();
                    return $this->response
                        ->withType('application/json')
                        ->withStringBody(json_encode([
                            'success' => false,
                            'message' => 'Exceeds 2MB limit File'
                        ]));
                }

                if (!$file || $file->getError() !== UPLOAD_ERR_OK) {
                    $connection->rollback();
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
                $newFileName = 'eo_clk_replied_file.' . $extension;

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

                //$staffData['eo_clk_replied_file'] = $fileName;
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
                        'message' => 'Unable to reject Staff Onboarding application'
                    ]));
            }

       
            
            $connection->commit();
            return $this->response
                ->withType('application/json')
                ->withStringBody(json_encode([
                    'success' => true,
                    'id' => $onboard->id,
                    'message' => 'Staff Onboarding application rejected successfully'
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
 
    public function staffOnboardReject()
    {
        $this->Authorization->skipAuthorization();
        $this->request->allowMethod(['post', 'ajax']);
        $data = $this->request->getData();
        $files = $this->request->getUploadedFiles();

        $connection = ConnectionManager::get('default');
        $connection->begin();

        try {
           
           
            $StaffOnboardingAppointmentsTable = TableRegistry::getTableLocator()->get('StaffOnboardingAppointments');
            
            if (!empty($data['reject_id'])) {
                $onboard = $StaffOnboardingAppointmentsTable->get($data['reject_id']);
            }else{
                return $this->response
                            ->withType('application/json')
                            ->withStringBody(json_encode([
                                'success' => false,
                                'message' => 'Invalid Application'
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
                'status'            => 'Rejected', 
                
            ];
            $config = Configure::read('ESDL');
            //staff/<staff_id>/transfers
            //staff/<staff_id>/docs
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
                $newFileName = 'eo_clk_replied_file.' . $extension;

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

            return $this->response
                ->withStatus(422)
                ->withType('application/json')
                ->withStringBody(json_encode([
                    'status' => false,
                    'error' => $e->getMessage()
                ]));
        }
    }
 

    
    public function staffOnboardForward()
    {
        $this->Authorization->skipAuthorization();
        $this->request->allowMethod(['post', 'ajax']);
        $data = $this->request->getData();
        $files = $this->request->getUploadedFiles();
        $connection = ConnectionManager::get('default');
        $connection->begin();
        $identity = $this->request->getAttribute('identity');
        $userId = $identity ? $identity->getIdentifier() : null;  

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

          $this->addApplicationLog(
                                    $onboard->id,
                                    'forword',
                                    $userId,
                                    $data['remark'] ?? null,
                                    $fileName ?? null,
                                );
            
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

    
  }
