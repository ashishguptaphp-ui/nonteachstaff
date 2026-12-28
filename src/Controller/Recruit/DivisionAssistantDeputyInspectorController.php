<?php
namespace App\Controller\Recruit;

use App\Controller\AppController;
use Cake\Datasource\ConnectionManager;
use Cake\ORM\TableRegistry;
use Cake\Http\Client;
use Cake\Http\Exception\BadRequestException;
use Cake\Http\Exception\NotFoundException;
use Cake\Http\Response;
use Cake\I18n\FrozenTime;
use DateTime;
use stdClass;
use Cake\Routing\Router;
use Cake\Core\Configure;
use Laminas\Diactoros\UploadedFile;
use App\Service\EsdlStorageService;
use Cake\Log\Log;

class DivisionAssistantDeputyInspectorController extends AppController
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
            'ng2gApproveTransfer','ng2gRejectTransfer',
            'staffSeniorityList','advertisementVacancyAjax',
            'advertisementList',
            'staffOnboardForward',
            'advertisementPostforword',
             'shalarthStaffList',
            'staffOnboardShalarthForward',
            'secondaryStaffList'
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
        $user = $this->request->getSession()->read('Auth.User');
        $division = $this->request->getSession()->read('Auth.Division');
        $this->did =  $division->id;
        $this->dcode =  $division->code;
        $this->Jurisdiction =  $division->Jurisdiction;
        
        $this->statuses = ['dyd_assistant_deputy_inspector_higher_secondary_desk_pending'];   
        $this->set('user', $user);
        $this->set('division', $division);       
        $event->setResult(false); // Correct way to set a result or stop the flow
    	return; // Do not return a value
    }

    public function dashboard()
    {                
        $this->Authorization->skipAuthorization();
        
        $this->viewBuilder()->setLayout('recruit/division-assistant-deputy-inspector');

        /*$schoolsTable = TableRegistry::getTableLocator()->get('Schools');

       // $schools = $schoolsTable->find()->all();
       
        $totalSchools = $schoolsTable
                            ->find()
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
                                ],
                                'Districts' => [
                                    'table' => 'districts',
                                    'type' => 'INNER',
                                    'conditions' => 'Districts.code = Blocks.district_code::int'
                                ]
                            ])
                            ->where([
                                'Districts.region_id' => (int) $this->did
                            ])
                            ->count();
        // Schools with school_close = 'NO'
        $openSchools = $schoolsTable->find()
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
                                ],
                                'Districts' => [
                                    'table' => 'districts',
                                    'type' => 'INNER',
                                    'conditions' => 'Districts.code = Blocks.district_code::int'
                                ]
                            ])
                            ->where([
                                'Districts.region_id' => (int) $this->did,
                                'school_close' => 'NO'
                            ])
                            ->count();
       
        $closeSchools = $totalSchools - $openSchools;

        $staffTransfersTable = TableRegistry::getTableLocator()->get('StaffTransfers');
        $ng2gCount = $staffTransfersTable->find() 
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
                                'Districts.region_id' => (int) $this->did,
                                'status IN' => $this->statuses
                            ])
                            ->count();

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
                    'conditions' => 'Staffs.udise_code = Schools.udise_code'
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
                'Districts.region_id' => (int) $this->did
            ])
            ->group(['current_post_aid_type', 'emp_type']);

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
           // ->where(['udise_code' => $this->username])            
            ->group(['staff_update_status','emp_type']);

            

        
        foreach ($onboard as $row) {
            $updateStatus[$row->staff_update_status][$row->emp_type] =  $row->count;           
        }
        $districtsTable = TableRegistry::getTableLocator()->get('Districts');
        $districts = $districtsTable->find()->where([
                            'region_id' => (int) $this->did
                        ])
                        ->count();

        $blocksTable = TableRegistry::getTableLocator()->get('Blocks');

        $blocks = $blocksTable->find()->join([                
                'Districts' => [
                    'table' => 'districts',
                    'type' => 'INNER',
                    'conditions' => 'Districts.code = Blocks.district_code::int'
                ]
            ])
            ->where([
                'Districts.region_id' => (int) $this->did
            ])->count();

        $clustersTable = TableRegistry::getTableLocator()->get('Clusters');
        $clusters = $clustersTable->find()->join([
              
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
                'Districts.region_id' => (int) $this->did
            ])->count();
        
       // pending
       //  $sanchPostSanctionWorkingTable = TableRegistry::getTableLocator()->get('SanchPostSanctionWorking');
*/

$districtTable = $this->fetchTable('Districts');

        // Get all district codes under the logged-in region
        $regiondistricts = $districtTable->find()
            ->select(['code'])
            ->where([
                'region_id' => $this->did
            ]);

 $postAdvertisementTable = $this->fetchTable('PostAdvertisement');
        $advertisementStatusCounts = [
            'total' => 0,
            'pending' => 0,
            'approved' => 0,
            'rejected' => 0,
            'resubmission' => 0
        ];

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
                'Sansthas.district_code IN' => $regiondistricts,
                'PostAdvertisement.is_direct_approved' => 0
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

       /* echo "<pre>";
        print_r($updateStatus);
        exit;*/
        //$this->set('schools', $schools);
        /*$this->set('totalSchools', $totalSchools);
        $this->set('openSchools', $openSchools);
        $this->set('closeSchools', $closeSchools);
        $this->set('ng2gCount', $ng2gCount);
        $this->set('udise', $this->username);
        $this->set('updateStatus', $updateStatus);
        $this->set('staffsType', $result);
        $this->set('districtCount', $districts);
        $this->set('blockCount', $blocks);
        $this->set('clusterCount', $clusters);*/
        $this->set('advertisementStatusCounts', $advertisementStatusCounts);
        
    }

     

    public function ng2gReturnedTransfer()
    {
        $this->Authorization->skipAuthorization();
        $this->viewBuilder()->setLayout('division-assistant-deputy-inspector');    
        $staffTransfersTable = TableRegistry::getTableLocator()->get('StaffTransfers');       
        $status= ['dyd_assistant_deputy_inspector_higher_secondary_desk_returned','dyd_assistant_deputy_inspector_higher_secondary_desk_forwarded'];                   
      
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
                    'StaffTransfers.status IN' => $status,
                    'StaffTransfers.stage1_fwd_to' =>  $this->Jurisdiction,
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
        $this->viewBuilder()->setLayout('division-assistant-deputy-inspector');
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
                    'StaffTransfers.stage1_fwd_to' => $this->Jurisdiction,
                    //'StaffTransfers.stage1_fwd_to_target' => (int) $this->dcode
                ])
                ->orderBy([
                    'StaffTransfers.id' => 'ASC'
                ])
                
            ->all();
        /*echo "<pre>";
        echo "<hr>". $this->Jurisdiction;
        echo count($ng2g);
        print_r($this->statuses);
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
           
            
            $app_stage = 'dyd_assistant_deputy_inspector_higher_secondary_approved';
            $status= 'dyd_assistant_director_higher_secondary_desk_pending';
            


            //'pending'::staff_update_statuses_enum
            $staffData = [               
                'status'            => $status, 
                //'dyd_clk_remark'        => $data['app_remark'] ?? null,
                //'dyd_clk_replied_by' => $this->user_id,
                //'dyd_replied_at'  =>  time()           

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
                $newFileName = 'dyd_adih_replied_file.' . $extension;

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

                //$staffData['dyd_clk_replied_file'] = $fileName;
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
                        'message' => 'Unable to approve staff transfer'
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
                'stage_doc' => $fileName,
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
                    'message' => 'Transfer application approved successfully'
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
                'status'            => 'dyd_assistant_deputy_inspector_rejected', 
                //'dyd_clk_remark'        => $data['reject_remark'] ?? null,
                //'dyd_clk_replied_by' => $this->user_id,
                //'dyd_clk_replied_at'  =>  time()           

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
                $newFileName = 'dyd_adih_replied_file.' . $extension;
                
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

                //$staffData['dyd_clk_replied_file'] = $fileName;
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

            $app_stage = 'dyd_assistant_deputy_inspector_higher_secondary_rejected';           
            
            $ng2g_id = $transfer->id;            
            $stTime = time();
            $ng2gApplicationLogsTable = $this->fetchTable('Ng2gApplicationLogs');
            $logData = [
                'ng2g_id'      => $ng2g_id,
                'transaction_id' => $stTime,
                'app_stage'    => $app_stage,
                'stage_remark' => $data['reject_remark'] ?? null,
                'stage_doc' => $fileName,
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
        
        $regiondistricts = $districtTable->find()
                    ->select(['code'])
                    ->where(['region_id' => $this->did])
                    ->all()
                    ->extract('code')
                    ->toList();
                    
        $this->Authorization->skipAuthorization();
        $this->viewBuilder()->setLayout('recruit/division-assistant-deputy-inspector');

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
        /*echo "<pre>";
        print_r($regions);
        exit;*/
        $this->Authorization->skipAuthorization();
        $this->viewBuilder()->setLayout('recruit/division-assistant-deputy-inspector');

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
        $applicationIds = array_map(static function ($post): int {
            return (int)$post->soa_id;
        }, $ng2g->toArray());

        if ($applicationIds !== []) {
            $logsTable = $this->fetchTable('StaffOnboardApplicationLogs');
            $approvedLogs = $logsTable->find()
                ->select(['app_id', 'stage_doc', 'created_at'])
                ->where([
                    'app_id IN' => $applicationIds,
                    'app_stage' => 'Approved',
                    'stage_doc IS NOT' => null,
                ])
                ->order(['created_at' => 'DESC'])
                ->all();

            foreach ($approvedLogs as $approvedLog) {
                $approvedLogDocuments[(int)$approvedLog->app_id] ??= $approvedLog->stage_doc;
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
        $this->set('approvedLogDocuments', $approvedLogDocuments);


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
                'status'            => 'Forwarded_dyd_dadi',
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
                                    'Forwarded_dyd_dadi',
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
            'forward'       => 'forwarded_dyd_dadi',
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
                'request_clarification' => 'Clarification requested successfully',
                'forwarded_dyd_dadi' => 'Application forwarded to DYD/DADI successfully'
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


    public function shalarthStaffList()
    {
      
        $mnp_npTable = TableRegistry::getTableLocator()->get('MnpNps');
        $mnp_nps = $mnp_npTable->find()->all();
        $districtTable = TableRegistry::getTableLocator()->get('Districts');
        $districts = $districtTable->find()->all();
        $regionTable = TableRegistry::getTableLocator()->get('Regions');
        $regions = $regionTable->find()->all();
        
        $this->Authorization->skipAuthorization();
        $this->viewBuilder()->setLayout('recruit/division-assistant-deputy-inspector');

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



       //echo "<pre>"; print_r($ng2g);  exit;
                    
        $this->set('ng2g', $ng2g);
        $this->set('schools', $schools);
        $this->set('casteCategories', $casteCategoriesDetails); 
        $this->set('horizontalCategories', $horizontalCategoriesDetails);  
        $this->set('mnp_nps', $mnp_nps);
        $this->set('districts', $districts);
        $this->set('regions', $regions);


    }


    public function staffOnboardShalarthForward()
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
                'status'            => 'Forwarded_dyd_adi',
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
                                    'forward_to_dyd_adi',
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

   public function secondaryStaffList()
    {
      
        $mnp_npTable = TableRegistry::getTableLocator()->get('MnpNps');
        $mnp_nps = $mnp_npTable->find()->all();
        $districtTable = TableRegistry::getTableLocator()->get('Districts');
        $districts = $districtTable->find()->all();
        $regionTable = TableRegistry::getTableLocator()->get('Regions');
        $regions = $regionTable->find()->all();
       
        $this->Authorization->skipAuthorization();
        $this->viewBuilder()->setLayout('recruit/division-assistant-deputy-inspector');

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

  }
