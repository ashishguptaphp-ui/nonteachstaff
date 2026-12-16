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

class DivisionClerkController extends AppController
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
            'vacantPostOptions',
            'saveVacantPostApplication'
        ]);

        $user = $this->request->getAttribute('identity');
        if (!$user) {
            $this->Flash->error('Please log in with your authorized credentials to continue.');
            return $this->redirect(['controller' => 'Users', 'action' => 'login']);
        }
        
        $sessionUser = $this->request->getSession()->read('Auth.User');
        if (!$sessionUser) {
            $this->Flash->error('Please log in with your authorized credentials to continue.');
            return $this->redirect(['controller' => 'Users', 'action' => 'login']);
        }

        $role = $user->getOriginalData()->role ?? null;
        if ($role !== 'division') {
            $this->Flash->error('Access denied.');
            return $this->redirect(['controller' => 'Users', 'action' => 'login']);
        }

        $this->user_id = $this->request->getSession()->read('Auth.User.id');
        $this->username = $this->request->getSession()->read('Auth.User.username');
        $user = $this->request->getSession()->read('Auth.User');
        $division = $this->request->getSession()->read('Auth.Division');
        $this->did =  $division->id;
        $this->dcode =  $division->code;
        $this->Jurisdiction =  $division->Jurisdiction;
        
        $this->statuses = [
                        'dyd_clerk_primary_desk_pending','dyd_clerk_secondary_desk_pending','dyd_clerk_higher_secondary_desk_pending'
                        ];   
        $this->set('user', $user);
        $this->set('division', $division);       
        $event->setResult(false); // Correct way to set a result or stop the flow
    	return; // Do not return a value
    }

    public function dashboard()
    {                
        $this->Authorization->skipAuthorization();
        $this->viewBuilder()->setLayout('recruit/division-clerk');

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
       /* echo "<pre>";
        print_r($updateStatus);
        exit;*/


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
                //'Sansthas.district_code' => (int)$this->dcode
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


        //$this->set('schools', $schools);
       /* $this->set('totalSchools', $totalSchools);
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
        $this->viewBuilder()->setLayout('district-clerk');
    
        $staffTransfersTable = TableRegistry::getTableLocator()->get('StaffTransfers');
        if($this->Jurisdiction == 1){
            $status= ['dyd_clerk_primary_desk_returned','dyd_clerk_primary_desk_forwarded'];
        }elseif($this->Jurisdiction == 2){
            $status= ['dyd_clerk_secondary_desk_returned','dyd_clerk_secondary_desk_forwarded'];
        }else{
            $status= ['dyd_clerk_higher_secondary_desk_returned','dyd_clerk_higher_secondary_desk_forwarded'];                   
        }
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
        $this->viewBuilder()->setLayout('division-clerk');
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
        echo "<hr>". $this->dcode;
        echo count($ng2g);
        print_r($ng2g);
        exit;*/
        $this->set('ng2g', $ng2g);

        

    }

    public function ng2gTransferPriSec()
    {
        $this->Authorization->skipAuthorization();
        $this->viewBuilder()->setLayout('division-clerk');    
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
                    'StaffTransfers.status' => 'dyd_clerk_desk_pending',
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
           
            $app_stage = 'dyd_clerk_primary_approved';
            $status= 'dyd_deputy_education_inspector_primary_desk_pending';
            if($transfer->stage1_fwd_to == 1){
                $app_stage = 'dyd_clerk_primary_approved';
            $status= 'dyd_deputy_education_inspector_primary_desk_pending';
            }else if($transfer->stage1_fwd_to == 2){
                $app_stage = 'dyd_clerk_secondary_approved';
                $status= 'dyd_deputy_education_inspector_secondary_desk_pending';
            }else if($transfer->stage1_fwd_to == 4){
                $app_stage = 'dyd_clerk_higher_secondary_approved';
                $status= 'dyd_assistant_deputy_inspector_higher_secondary_desk_pending';
            }


            //'pending'::staff_update_statuses_enum
            $staffData = [               
                'status'            => $status, 
                'dyd_clk_remark'        => $data['app_remark'] ?? null,
                'dyd_clk_replied_by' => $this->user_id,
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
                $newFileName = 'dyd_clk_replied_file.' . $extension;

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

                $staffData['dyd_clk_replied_file'] = $fileName;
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
                'status'            => 'dyd_clerk_rejected', 
                'dyd_clk_remark'        => $data['reject_remark'] ?? null,
                'dyd_clk_replied_by' => $this->user_id,
                'dyd_clk_replied_at'  =>  time()           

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
                $newFileName = 'dyd_clk_replied_file.' . $extension;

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

                $staffData['dyd_clk_replied_file'] = $fileName;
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


            $app_stage = 'dyd_clerk_primary_rejected';           
            if($transfer->stage1_fwd_to == 1){
                $app_stage = 'dyd_clerk_primary_rejected';            
            }else if($transfer->stage1_fwd_to == 2){
                $app_stage = 'dyd_clerk_secondary_rejected';              
            }else if($transfer->stage1_fwd_to == 4){
                $app_stage = 'dyd_clerk_secondary_rejected';             
            }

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
        $this->viewBuilder()->setLayout('recruit/division-clerk');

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

    public function vacantPosts()
    {
        $this->Authorization->skipAuthorization();
        $this->viewBuilder()->setLayout('recruit/division-clerk');

        $districts = $this->fetchTable('Districts')->find()
            ->select(['id', 'code', 'name'])
            ->where(['region_id' => (int)$this->did])
            ->distinct(['code'])
            ->order([
                    'code' => 'ASC',
                    'name' => 'ASC'
                ])
            ->all();

        $this->set(compact('districts'));
    }

    public function vacantPostForm()
    {
        $this->request->allowMethod(['get']);
        $this->Authorization->skipAuthorization();
        $this->viewBuilder()->setLayout('recruit/division-clerk');

        $vacancyId = filter_var(
            $this->request->getQuery('vacancy_id'),
            FILTER_VALIDATE_INT
        );
        if ($vacancyId === false || $vacancyId < 1) {
            throw new BadRequestException('Select a valid vacant post.');
        }

        $staffId = $vacancyId;
        $existingApplication = $this->fetchTable('StaffOnboardingAppointments')->find()
            ->select(['id'])
            ->where(['staff_id' => $staffId])
            ->first();
        if ($existingApplication) {
            throw new NotFoundException('An application already exists for this vacant post.');
        }

        $usedPostIds = $this->fetchTable('PostAdvertisementVacancies')->find()
            ->select(['post_id'])
            ->where(['post_id IS NOT' => null]);
        $vacancy = $this->fetchTable('DdoVacantMaster')->find()
            ->select([
                'id' => 'DdoVacantMaster.id',
                'post_id' => 'DdoVacantMaster.post_id',
                'post_name' => 'DdoVacantMaster.post_name',
                'pay_scale' => 'DdoVacantMaster.pay_scale',
                'appointment_category' => 'DdoVacantMaster.appointment_category',
                'school_name' => 'Schools.school_name',
                'udise_code' => 'Schools.udise_code',
            ])
            ->innerJoin(
                ['Schools' => 'schools'],
                'CAST(Schools.udise_code AS VARCHAR) = DdoVacantMaster.school_udise_code'
            )
            ->where([
                'DdoVacantMaster.id' => $vacancyId,
                'DdoVacantMaster.id NOT IN' => $usedPostIds,
                'Schools.school_close' => 'NO',
            ])
            ->first();

        if (!$vacancy) {
            throw new NotFoundException('The vacant post is no longer available.');
        }

        $casteCategories = $this->fetchTable('CasteCategories')->find()
            ->all();
        $horizontalCategories = $this->fetchTable('HorizontalCategories')->find()
            ->all();
        $this->set(compact('vacancy', 'casteCategories', 'horizontalCategories'));
    }

    public function saveVacantPostApplication()
    {
        $this->request->allowMethod(['post', 'ajax']);
        $this->Authorization->skipAuthorization();
        $this->disableAutoRender();

        $respond = function (array $payload, int $status = 200) {
            return $this->response
                ->withType('application/json')
                ->withStatus($status)
                ->withStringBody(json_encode($payload));
        };
        $data = $this->request->getData();
        $vacancyId = filter_var($data['vacancy_id'] ?? null, FILTER_VALIDATE_INT);
        if ($vacancyId === false || $vacancyId < 1) {
            return $respond(['success' => false, 'message' => '????? ????? ???? ??? ????.'], 400);
        }

        $staffId = $vacancyId;
        $appointmentsTable = $this->fetchTable('StaffOnboardingAppointments');
        $existingApplication = $appointmentsTable->find()
            ->select(['id'])
            ->where(['staff_id' => $staffId])
            ->first();
        if ($existingApplication) {
            return $respond(['success' => false, 'message' => '?? ????? ??????? ???? ???? ??? ???? ???.'], 409);
        }

        $usedPostIds = $this->fetchTable('PostAdvertisementVacancies')->find()
            ->select(['post_id'])
            ->where(['post_id IS NOT' => null]);
        $vacancy = $this->fetchTable('DdoVacantMaster')->find()
            ->select([
                'id' => 'DdoVacantMaster.id',
                'pay_scale' => 'DdoVacantMaster.pay_scale',
                'post_id' => 'DdoVacantMaster.post_id',
                'post_name' => 'DdoVacantMaster.post_name',
                'school_udise_code' => 'DdoVacantMaster.school_udise_code',
                'school_name' => 'Schools.school_name',
                'highest_class' => 'Schools.highest_class',
                'institution_code' => 'Sansthas.code',
                'institution_name' => 'Sansthas.name',
            ])
            ->innerJoin(
                ['Schools' => 'schools'],
                'CAST(Schools.udise_code AS VARCHAR) = DdoVacantMaster.school_udise_code'
            )
            ->innerJoin(
                ['Sansthas' => 'sansthas'],
                'Sansthas.code = Schools.sanstha_code'
            )
            ->where([
                'DdoVacantMaster.id' => $vacancyId,
                'DdoVacantMaster.id NOT IN' => $usedPostIds,
                'Schools.school_close' => 'NO',
            ])
            ->first();
        if (!$vacancy) {
            return $respond(['success' => false, 'message' => '?? ????? ?? ??? ?????? ????.'], 409);
        }

        $requiredFields = [
            'headmastername',
            'heademail',
            'headmobilenumber',
            'candidate_firstname',
            'candidate_middlename',
            'candidate_lastname',
            'gender',
            'dob_date',
            'matrimonial_status',
            'candidateemail',
            'candidatemobile',
            'panNumber',
            'aadharNumber',
            'nominee_name_1',
            'nominee_dob_1',
            'nominee_address_1',
            'relationship_1',
            'originalCategory',
            'horizontalCategory',
            'appointmentCategory',
            'sansthaDate',
            'aadeshDate',
            'appointmentOrderDate',
            'declaration',
        ];
        foreach ($requiredFields as $field) {
            if (!isset($data[$field]) || !is_scalar($data[$field]) || trim((string)$data[$field]) === '') {
                return $respond(['success' => false, 'message' => '????? ???? ?????? ?????? ???.'], 400);
            }
            $data[$field] = (string)$data[$field];
        }
        foreach ([
            'appointmentDate',
            'courtRoster',
            'courtOrder',
            'courtOrderPetitionNumber',
            'courtOrderDate',
            'degree',
            'post_graduate_degree',
            'sansthaNo',
            'aadeshNo',
        ] as $field) {
            if (isset($data[$field]) && !is_scalar($data[$field])) {
                return $respond(['success' => false, 'message' => '????? ???????? ?????? ?????? ?????? ??????? ???.'], 400);
            }
            if (isset($data[$field])) {
                $data[$field] = (string)$data[$field];
            }
        }
        if ($data['declaration'] !== '1') {
            return $respond(['success' => false, 'message' => '???? ????? ???????????? ?????? ????? ????.'], 400);
        }
        foreach (['courtRoster', 'courtOrder'] as $choiceField) {
            if (
                isset($data[$choiceField]) &&
                !in_array((string)$data[$choiceField], ['1', '2'], true)
            ) {
                return $respond(['success' => false, 'message' => '????? ?????? ? ?????????? ??????? ?????? ?????.'], 400);
            }
        }

        $isValidDate = static function ($value): bool {
            return is_string($value) &&
                preg_match('/^\d{4}-\d{2}-\d{2}$/D', $value) === 1 &&
                checkdate(
                    (int)substr($value, 5, 2),
                    (int)substr($value, 8, 2),
                    (int)substr($value, 0, 4)
                );
        };
        foreach (['dob_date', 'nominee_dob_1', 'sansthaDate', 'aadeshDate', 'appointmentOrderDate'] as $dateField) {
            if (!$isValidDate($data[$dateField])) {
                return $respond(['success' => false, 'message' => '????? ??? ????? ?????.'], 400);
            }
        }
        if (!empty($data['appointmentDate']) && !$isValidDate($data['appointmentDate'])) {
            return $respond(['success' => false, 'message' => '????? ?????????? ??? ????? ?????.'], 400);
        }
        if ($data['appointmentOrderDate'] < $data['sansthaDate']) {
            return $respond(['success' => false, 'message' => '?????????? ????? ?????????? ????????? ????????? ?????.'], 400);
        }

        if (
            !filter_var($data['heademail'], FILTER_VALIDATE_EMAIL) ||
            !filter_var($data['candidateemail'], FILTER_VALIDATE_EMAIL) ||
            !preg_match('/^[6-9][0-9]{9}$/', (string)$data['headmobilenumber']) ||
            !preg_match('/^[6-9][0-9]{9}$/', (string)$data['candidatemobile']) ||
            !preg_match('/^[A-Za-z]{5}[0-9]{4}[A-Za-z]$/', (string)$data['panNumber']) ||
            !preg_match('/^[0-9]{12}$/', (string)$data['aadharNumber']) ||
            !in_array($data['gender'], ['male', 'female', 'third_gender'], true) ||
            !in_array($data['matrimonial_status'], ['Single', 'Married', 'Divorced'], true)
        ) {
            return $respond(['success' => false, 'message' => '????? ?-???, ??????, PAN, ???? ??? ???????? ?????? ?????.'], 400);
        }

        $originalCategory = filter_var($data['originalCategory'], FILTER_VALIDATE_INT);
        $appointmentCategory = filter_var($data['appointmentCategory'], FILTER_VALIDATE_INT);
        $horizontalCategory = filter_var($data['horizontalCategory'], FILTER_VALIDATE_INT);
        if (
            $originalCategory === false || $appointmentCategory === false || $horizontalCategory === false ||
            !$this->fetchTable('CasteCategories')->find()->where(['code' => $originalCategory])->first() ||
            !$this->fetchTable('CasteCategories')->find()->where(['code' => $appointmentCategory])->first() ||
            !$this->fetchTable('HorizontalCategories')->find()->where(['id' => $horizontalCategory])->first()
        ) {
            return $respond(['success' => false, 'message' => '????? ??? ?????? ??????? ?????.'], 400);
        }

        if (
            ($data['courtOrder'] ?? '') === '1' &&
            !empty($data['courtOrderDate']) &&
            !$isValidDate($data['courtOrderDate'])
        ) {
            return $respond(['success' => false, 'message' => '????? ?????????? ??????? ??? ????? ?????.'], 400);
        }

        $documentFields = [
            'sscFile' => 'ssc',
            'hscFile' => 'hsc',
            'graduateFile' => 'graduate',
            'postGraduateFile' => 'post_graduate',
            'advertisementFile' => 'advertisement',
            'signatureFile' => 'signature',
            'markingFile' => 'marking',
            'resolutionFile' => 'resolution',
            'orderFile' => 'order',
            'courtRosterFile' => 'court_roster',
            'courtOrderFile' => 'court_order',
            'governmentFile' => 'government',
            'horizontalcertificateFile' => 'horizontalcertificate',
            'casteCertificate' => 'castecertificate',
            'casteValidity' => 'castevalidity',
        ];
        $requiredDocuments = [
            'sscFile',
            'hscFile',
            'advertisementFile',
            'signatureFile',
            'markingFile',
            'resolutionFile',
            'orderFile',
        ];
        if ($originalCategory !== 1) {
            $requiredDocuments[] = 'casteCertificate';
            $requiredDocuments[] = 'casteValidity';
        }

        $uploads = [];
        foreach ($documentFields as $formField => $documentType) {
            $file = $data[$formField] ?? null;
            if (!$file instanceof \Psr\Http\Message\UploadedFileInterface) {
                if (in_array($formField, $requiredDocuments, true)) {
                    return $respond(['success' => false, 'message' => '????? ?????? PDF ????????? ????? ???.'], 400);
                }
                if ($file !== null && $file !== '') {
                    return $respond(['success' => false, 'message' => '????? ??? PDF ????????? ????? ???.'], 400);
                }
                continue;
            }
            if ($file->getError() === UPLOAD_ERR_NO_FILE) {
                if (in_array($formField, $requiredDocuments, true)) {
                    return $respond(['success' => false, 'message' => '????? ?????? PDF ????????? ????? ???.'], 400);
                }
                continue;
            }
            if ($file->getError() !== UPLOAD_ERR_OK || (int)$file->getSize() < 1) {
                return $respond(['success' => false, 'message' => '???????? ????? ?????? ?????? ???.'], 400);
            }

            $originalName = basename(str_replace('\\', '/', (string)$file->getClientFilename()));
            if (strtolower(pathinfo($originalName, PATHINFO_EXTENSION)) !== 'pdf') {
                return $respond(['success' => false, 'message' => '???? PDF ????????? ????? ???.'], 400);
            }
            $stream = $file->getStream();
            $signature = $stream->read(5);
            if ($stream->isSeekable()) {
                $stream->rewind();
            }
            if ($signature !== '%PDF-') {
                return $respond(['success' => false, 'message' => '????? ?????? ???? ??? PDF ????.'], 400);
            }

            $uploads[] = [
                'field' => $formField,
                'type' => $documentType,
                'file' => $file,
                'original_name' => $originalName,
                'file_size' => (int)$file->getSize(),
            ];
        }

        $approvalLetterFile = $data['approvalLetterFile'] ?? null;
        if (
            !$approvalLetterFile instanceof \Psr\Http\Message\UploadedFileInterface ||
            $approvalLetterFile->getError() !== UPLOAD_ERR_OK ||
            (int)$approvalLetterFile->getSize() < 1
        ) {
            return $respond(['success' => false, 'message' => '??????? ?????? ??????? PDF ????? ???.'], 400);
        }
        $approvalLetterName = basename(
            str_replace('\\', '/', (string)$approvalLetterFile->getClientFilename())
        );
        if (strtolower(pathinfo($approvalLetterName, PATHINFO_EXTENSION)) !== 'pdf') {
            return $respond(['success' => false, 'message' => '??????? ?????? ???? PDF ???????? ????? ???.'], 400);
        }
        $approvalLetterStream = $approvalLetterFile->getStream();
        $approvalLetterSignature = $approvalLetterStream->read(5);
        if ($approvalLetterStream->isSeekable()) {
            $approvalLetterStream->rewind();
        }
        if ($approvalLetterSignature !== '%PDF-') {
            return $respond(['success' => false, 'message' => '????? ?????? ??????? ?????? ???? ??? PDF ????.'], 400);
        }

        if (($data['courtOrder'] ?? '') !== '1') {
            $data['courtOrderPetitionNumber'] = null;
            $data['courtOrderDate'] = null;
        }
        if (($data['courtRoster'] ?? '') !== '1') {
            $uploads = array_values(array_filter(
                $uploads,
                static fn(array $upload): bool => $upload['field'] !== 'courtRosterFile'
            ));
        }
        if (($data['courtOrder'] ?? '') !== '1') {
            $uploads = array_values(array_filter(
                $uploads,
                static fn(array $upload): bool => $upload['field'] !== 'courtOrderFile'
            ));
        }

        $candidateName = trim(
            (string)$data['candidate_firstname'] . ' ' .
            (string)$data['candidate_middlename'] . ' ' .
            (string)$data['candidate_lastname']
        );
        $appointment = $appointmentsTable->newEntity([
            'staff_id' => $staffId,
            'candidate_firstname' => trim((string)$data['candidate_firstname']),
            'candidate_middlename' => trim((string)$data['candidate_middlename']),
            'candidate_lastname' => trim((string)$data['candidate_lastname']),
            'candidate_name' => $candidateName,
            'nominee_name_1' => trim((string)$data['nominee_name_1']),
            'nominee_address_1' => trim((string)$data['nominee_address_1']),
            'nominee_dob_1' => $data['nominee_dob_1'],
            'relationship_1' => trim((string)$data['relationship_1']),
            'percentage_1' => 100,
            'appointment_date' => !empty($data['appointmentDate']) ? $data['appointmentDate'] : null,
            'pan_number' => strtoupper(trim((string)$data['panNumber'])),
            'aadhar_number' => trim((string)$data['aadharNumber']),
            'headmastername' => trim((string)$data['headmastername']),
            'heademail' => trim((string)$data['heademail']),
            'headmobilenumber' => trim((string)$data['headmobilenumber']),
            'gender' => $data['gender'],
            'dob_date' => $data['dob_date'],
            'matrimonial_status' => $data['matrimonial_status'],
            'candidateemail' => trim((string)$data['candidateemail']),
            'candidatemobile' => trim((string)$data['candidatemobile']),
            'pay_scale' => $vacancy->pay_scale,
            'graduate_degree' => $data['degree'] ?? null,
            'post_graduate_degree' => $data['post_graduate_degree'] ?? null,
            'original_category' => $originalCategory,
            'appointment_category' => $appointmentCategory,
            'horizontal_category' => $horizontalCategory,
            'status' => 'submitted',
            'roster' => ($data['courtRoster'] ?? '') === '1',
            'court_order' => ($data['courtOrder'] ?? '') === '1',
            'court_order_petition_number' => $data['courtOrderPetitionNumber'] ?? null,
            'court_order_date' => $data['courtOrderDate'] ?? null,
            'sanstha_date' => $data['sansthaDate'],
            'appointment_order_date' => $data['appointmentOrderDate'],
            'sanstha_no' => trim((string)($data['sansthaNo'] ?? '')),
            'aadesh_date' => $data['aadeshDate'],
            'aadesh_no' => trim((string)($data['aadeshNo'] ?? '')),
        ]);
        if ($appointment->hasErrors()) {
            return $respond(['success' => false, 'message' => '???????? ?????? ?????? ?????? ??????? ???.'], 400);
        }

        $createdFiles = [];
        $approvalLetterStorage = null;
        $approvalLetterKey = null;
        $uploadDirectory = WWW_ROOT . 'uploads' . DS . 'staff' . DS . $staffId;
        try {
            $storageConfig = Configure::read('ESDL');
            if (!is_array($storageConfig) || empty($storageConfig['mode'])) {
                throw new \RuntimeException('ESDL storage configuration is missing.');
            }
            $approvalLetterStorage = new EsdlStorageService();
            $approvalLetterUpload = new UploadedFile(
                $approvalLetterFile->getStream()->getMetadata('uri'),
                (int)$approvalLetterFile->getSize(),
                UPLOAD_ERR_OK,
                'approval_letter_' . bin2hex(random_bytes(8)) . '.pdf',
                'application/pdf'
            );
            $approvalLetterKey = $approvalLetterStorage->upload(
                $approvalLetterUpload,
                $storageConfig['mode'] . '/staff/post_advertisement'
            );

            if ($uploads !== [] && !is_dir($uploadDirectory) &&
                !mkdir($uploadDirectory, 0775, true) && !is_dir($uploadDirectory)
            ) {
                throw new \RuntimeException('Unable to create the document directory.');
            }

            $documentsTable = $appointmentsTable
                ->getAssociation('StaffOnboardingDocuments')
                ->getTarget();
            $documents = [];
            foreach ($uploads as $upload) {
                $fileName = $upload['type'] . '_' . bin2hex(random_bytes(12)) . '.pdf';
                $filePath = $uploadDirectory . DS . $fileName;
                $upload['file']->moveTo($filePath);
                $createdFiles[] = $filePath;
                $documents[] = $documentsTable->newEntity([
                    'document_type' => $upload['type'],
                    'file_name' => $fileName,
                    'original_name' => $upload['original_name'],
                    'file_path' => 'uploads/staff/' . $staffId . '/' . $fileName,
                    'file_size' => $upload['file_size'],
                    'mime_type' => 'application/pdf',
                ]);
            }
            $appointment->set('staff_onboarding_documents', $documents);

            $postAdvertisementTable = $this->fetchTable('PostAdvertisement');
            $postAdvertisementVacanciesTable = $this->fetchTable('PostAdvertisementVacancies');
            $userId = $this->user_id;
            $savedAppointment = $appointmentsTable->getConnection()->transactional(
                function () use (
                    $appointmentsTable,
                    $postAdvertisementTable,
                    $postAdvertisementVacanciesTable,
                    $appointment,
                    $vacancy,
                    $vacancyId,
                    $userId,
                    $approvalLetterKey
                ) {
                    $usedVacancy = $postAdvertisementVacanciesTable->find()
                        ->select(['id'])
                        ->where(['post_id' => $vacancyId])
                        ->first();
                    if ($usedVacancy) {
                        throw new \RuntimeException('An application already exists for this vacant post.');
                    }

                    $existing = $appointmentsTable->find()
                        ->select(['id'])
                        ->where(['staff_id' => $appointment->staff_id])
                        ->first();
                    if ($existing) {
                        throw new \RuntimeException('An application already exists for this vacant post.');
                    }

                    $highestClass = (int)($vacancy->highest_class ?? 0);
                    $postAdvertisement = $postAdvertisementTable->newEntity([
                        'institution_code' => $vacancy->institution_code,
                        'institution_name' => $vacancy->institution_name,
                        'status' => 'approved',
                        'created_by' => $userId,
                        'created_at' => time(),
                        'is_direct_approved' => 1,
                        'approval_letter' => $approvalLetterKey,
                        'is_primary' => 0,
                        'secondary' => $highestClass <= 10 ? 1 : 0,
                        'higher_secondary' => $highestClass > 10 ? 1 : 0,
                    ]);
                    if (!$postAdvertisementTable->save($postAdvertisement)) {
                        throw new \RuntimeException(
                            'Direct advertisement could not be saved: ' .
                            json_encode($postAdvertisement->getErrors())
                        );
                    }

                    $postAdvertisementVacancy = $postAdvertisementVacanciesTable->newEntity([
                        'post_advertisement_id' => $postAdvertisement->id,
                        'school_udise_code' => $vacancy->school_udise_code,
                        'school_name' => $vacancy->school_name,
                        'post_id' => $vacancyId,
                        'post_code' => $vacancy->post_id,
                        'post_name' => $vacancy->post_name,
                        'highest_class' => $vacancy->highest_class,
                        'pay_scale' => $vacancy->pay_scale,
                        'category' => $appointment->appointment_category,
                    ]);
                    if (!$postAdvertisementVacanciesTable->save($postAdvertisementVacancy)) {
                        throw new \RuntimeException(
                            'Direct advertisement vacancy could not be saved: ' .
                            json_encode($postAdvertisementVacancy->getErrors())
                        );
                    }

                    $appointment->set('staff_id', $postAdvertisementVacancy->id);
                    $existing = $appointmentsTable->find()
                        ->select(['id'])
                        ->where(['staff_id' => $appointment->staff_id])
                        ->first();
                    if ($existing) {
                        throw new \RuntimeException('An application already exists for this vacant post.');
                    }

                    if (!$appointmentsTable->save($appointment, [
                        'associated' => ['StaffOnboardingDocuments'],
                    ])) {
                        throw new \RuntimeException('The appointment record could not be saved.');
                    }
                    return $appointment;
                }
            );
        } catch (\Throwable $exception) {
            foreach ($createdFiles as $createdFile) {
                if (is_file($createdFile)) {
                    unlink($createdFile);
                }
            }
            if ($approvalLetterStorage && $approvalLetterKey !== null) {
                try {
                    $approvalLetterStorage->delete($approvalLetterKey);
                } catch (\Throwable $cleanupException) {
                    Log::error(
                        'Unable to clean up direct advertisement approval letter: ' .
                        $cleanupException->getMessage()
                    );
                }
            }
            \Cake\Log\Log::error(
                'Division Clerk vacant-post application save failed: ' . $exception->getMessage()
            );
            $alreadyExists = str_contains($exception->getMessage(), 'already exists');
            $message = $alreadyExists
                ? '?? ????? ??????? ???? ???? ??? ???? ???.'
                : '???? ??? ???? ??? ????. ????? ?????? ??????? ???.';
            return $respond(['success' => false, 'message' => $message], $alreadyExists ? 409 : 500);
        }

        return $respond([
            'success' => true,
            'message' => '???? ???????????? ??? ????.',
            'id' => $savedAppointment->id,
        ], 201);
    }

    public function vacantPostOptions()
    {
        $this->request->allowMethod(['post', 'ajax']);
        $this->Authorization->skipAuthorization();

        $data = $this->request->getData();
        $respond = function (array $payload, int $status = 200) {
            return $this->response
                ->withType('application/json')
                ->withStatus($status)
                ->withStringBody(json_encode($payload));
        };
        $parseId = static function ($value): ?int {
            $id = filter_var($value, FILTER_VALIDATE_INT);
            return $id !== false && $id > 0 ? $id : null;
        };

        $level = (string)($data['level'] ?? '');
        $districtId = $parseId($data['district_id'] ?? null);
        if (!in_array($level, ['blocks', 'clusters', 'schools', 'vacancies'], true) || !$districtId) {
            return $respond(['success' => false, 'message' => 'Invalid filter selection.'], 400);
        }

        $district = $this->fetchTable('Districts')->find()
            ->select(['id', 'code'])
            ->where([
                'id' => $districtId,
                'region_id' => (int)$this->did,
            ])
            ->first();
        if (!$district) {
            return $respond(['success' => false, 'message' => 'District is outside your division.'], 403);
        }

        $blocksTable = $this->fetchTable('Blocks');
        if ($level === 'blocks') {
            $items = $blocksTable->find()
                ->select(['id', 'code', 'name'])
                ->where(['district_code' => (string)$district->code])
                ->distinct(['code'])
                ->order([
                    'code' => 'ASC',
                    'name' => 'ASC'
                ])
                ->all()
                ->toArray();
            return $respond(['success' => true, 'items' => $items]);
        }

        $blockId = $parseId($data['block_id'] ?? null);
        if (!$blockId) {
            return $respond(['success' => false, 'message' => 'Select a valid block.'], 400);
        }
        $block = $blocksTable->find()
            ->select(['id', 'code'])
            ->where([
                'id' => $blockId,
                'district_code' => (string)$district->code,
            ])
            ->first();
        if (!$block) {
            return $respond(['success' => false, 'message' => 'Block is outside the selected district.'], 403);
        }

        $clustersTable = $this->fetchTable('Clusters');
        if ($level === 'clusters') {
            $items = $clustersTable->find()
                ->select(['id', 'code', 'name'])
                ->where(['block_code' => (string)$block->code])
                ->distinct(['code'])
                ->order([
                    'code' => 'ASC',
                    'name' => 'ASC'
                ])
                ->all()
                ->toArray();
            return $respond(['success' => true, 'items' => $items]);
        }

        $clusterId = $parseId($data['cluster_id'] ?? null);
        if (!$clusterId) {
            return $respond(['success' => false, 'message' => 'Select a valid cluster.'], 400);
        }
        $cluster = $clustersTable->find()
            ->select(['id', 'code'])
            ->where([
                'id' => $clusterId,
                'block_code' => (string)$block->code,
            ])
            ->first();
        if (!$cluster) {
            return $respond(['success' => false, 'message' => 'Cluster is outside the selected block.'], 403);
        }

        $schoolsTable = $this->fetchTable('Schools');
        $schoolConditions = [
            //'Schools.district_code' => (string)$district->code,
            //'Schools.block_code' => (string)$block->code,//27230200119 -> CLU3604958 (NAVBHARAT VIDYALAYA)-> 272302->369(MUMBAI_DYD_URC2 ( SION ))->2723->20
            'Schools.cluster_code' => (string)$cluster->code,
            'Schools.school_close' => 'NO',
        ];

        if ($level === 'schools') {
            $items = $schoolsTable->find()
                 ->select([
                        'id' => 'MIN(Schools.id)',
                        'udise_code',
                        'school_name'
                    ])
                ->where($schoolConditions)
                ->group([
                        'Schools.udise_code',
                        'Schools.school_name'
                    ])
                ->order(['school_name' => 'ASC'])
                ->all()
                ->toArray();
            return $respond(['success' => true, 'items' => $items]);
        }

        $schoolId = $parseId($data['school_id'] ?? null);
        if (!$schoolId) {
            return $respond(['success' => false, 'message' => 'Select a valid school.'], 400);
        }
        $school = $schoolsTable->find()
            ->select(['id', 'udise_code', 'school_name'])
            ->where($schoolConditions + ['Schools.id' => $schoolId])
            ->first();
        if (!$school) {
            return $respond(['success' => false, 'message' => 'School is outside the selected cluster.'], 403);
        }

        $usedPostIds = $this->fetchTable('PostAdvertisementVacancies')->find()
            ->select(['post_id'])
            ->where(['post_id IS NOT' => null]);
        Log::debug('Used Post IDs: ' . print_r($usedPostIds->toArray(), true));
        $vacanciesQuery = $this->fetchTable('DdoVacantMaster')->find();
        $vacancies = $vacanciesQuery
            ->select([
                'id' => $vacanciesQuery->func()->min('DdoVacantMaster.id'),
                'post_id' => 'DdoVacantMaster.post_id',
                'post_name' => 'DdoVacantMaster.post_name',
                'pay_scale' => 'DdoVacantMaster.pay_scale',
                'appointment_category' => 'DdoVacantMaster.appointment_category',
                'school_name' => 'Schools.school_name',
                'udise_code' => 'Schools.udise_code',
            ])
            ->innerJoin(
                ['Schools' => 'schools'],
                'CAST(Schools.udise_code AS VARCHAR) = DdoVacantMaster.school_udise_code'
            )
            ->leftJoin(
                ['ExistingApplications' => 'staff_onboarding_appointments'],
                "ExistingApplications.staff_id = CONCAT('', DdoVacantMaster.id)"
            )
            ->where([
                'Schools.id' => $schoolId,
                'DdoVacantMaster.id NOT IN' => $usedPostIds,
                'ExistingApplications.id IS' => null,
            ])
            ->group([
                'DdoVacantMaster.post_id',
                'DdoVacantMaster.post_name',
                'DdoVacantMaster.pay_scale',
                'DdoVacantMaster.appointment_category',
                'Schools.school_name',
                'Schools.udise_code',
            ])
            ->order(['DdoVacantMaster.post_name' => 'ASC']);

            $query = $vacancies->sql();

            Log::debug('SQL Query: ' . $query);

            $results = $vacancies->all() ->toArray();

            Log::debug('Executed SQL: ' . $query);

           Log::debug('Vacancies: ' . print_r($vacancies, true));
        return $respond(['success' => true, 'items' => $vacancies]);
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
        $this->viewBuilder()->setLayout('recruit/division-clerk');

        $schoolsTable = TableRegistry::getTableLocator()->get('Schools');

        $schools = $schoolsTable->find()->where(['sanstha_code' => $this->username])
            ->all();

        $casteCategoriesTable = TableRegistry::getTableLocator()->get('CasteCategories');
        $casteCategoriesDetails = $casteCategoriesTable->find()->all();

       
        $horizontalCategoriesTable = TableRegistry::getTableLocator()->get('HorizontalCategories');
        $horizontalCategoriesDetails = $horizontalCategoriesTable->find()->all();
 
              
        $postAdvertisementVacanciesTable = $this->fetchTable('PostAdvertisementVacancies');

             // Get all district codes under the logged-in region
        $regiondistricts = $districtTable->find()
            ->select(['code'])
            ->where(['region_id' => $this->did]);

             // Get all Sanstha codes belonging to those districts
        $districtSansthaCodes = $this->fetchTable('Sansthas')->find()
            ->select(['code'])
            ->where([
                'district_code IN' => $regiondistricts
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
                ['SOA' => 'staff_onboarding_appointments'],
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
            ->all();

        $regionDistrictCodes = $districtTable->find()
            ->select(['code'])
            ->where(['region_id' => $this->did]);
        $directApplications = $this->fetchTable('DdoVacantMaster')->find()
            ->select([
                'id' => 'DdoVacantMaster.id',
                'post_name' => 'DdoVacantMaster.post_name',
                'school_name' => 'Schools.school_name',
                'udise_code' => 'Schools.udise_code',
                'post_id' => 'DdoVacantMaster.post_id',
                'category' => 'DdoVacantMaster.appointment_category',
                'status' => 'SOA.status',
                'soa_id' => 'SOA.id',
                'is_onboarding_submitted' => 'CASE
                    WHEN SOA.id IS NOT NULL THEN 1
                    ELSE 0
                END',
            ])
            ->innerJoin(
                ['Schools' => 'schools'],
                'CAST(Schools.udise_code AS VARCHAR) = DdoVacantMaster.school_udise_code'
            )
            ->innerJoin(
                ['Sansthas' => 'sansthas'],
                'Sansthas.code = Schools.sanstha_code'
            )
            ->innerJoin(
                ['SOA' => 'staff_onboarding_appointments'],
                'CAST(SOA.staff_id AS TEXT) = CAST(DdoVacantMaster.id AS TEXT)'
            )
            ->where([
                'Sansthas.district_code IN' => $regionDistrictCodes,
                'Schools.school_close' => 'NO',
            ])
            ->order([
                'SOA.created_at' => 'DESC',
                'DdoVacantMaster.id' => 'ASC',
            ])
            ->all();

        $applicationsById = [];
        foreach (array_merge($directApplications->toArray(), $ng2g->toArray()) as $application) {
            $applicationsById[(int)$application->soa_id] = $application;
        }
        $ng2g = array_values($applicationsById);

        $approvedLogDocuments = [];
        $applicationIds = array_map(static function ($post): int {
            return (int)$post->soa_id;
        }, $ng2g);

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
                'status'            => 'Forwarded_dyd_clerk',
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
                                    'Forwarded_dyd_clerk',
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
            'forward'       => 'forwarded_dyd_clerk',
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
                'forwarded_dyd_clerk' => 'Application forwarded to DYD Clerk successfully'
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

  }
