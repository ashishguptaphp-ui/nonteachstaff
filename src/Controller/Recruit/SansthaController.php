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
use App\Service\SmsService;
use Cake\Log\Log;
//App\Controller\stdClass


class SansthaController extends AppController
{
    private $user_id;
    private $username;
    private $UD;
    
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
            'updateUdiseDataByEmpId',
            'updateShalarthData',
            'updateUdiseData',
            'updateSanchData',
            'fetchSanchDetails',
            'sanctionedWorkingStrength',
            'unifiedDataIntegration',
            'processIndividualApprovalOrder',
            'updateSanchWorkingData',
            'processVacacyRequest',
            'uploadAdvertisementDocument',
            'advertisementVacancyAjax',
            'saveStaffOnboarding',
            'getStaffOnboardingDetails',
            'processVacacyPublish',
            'getStaffadvertisementDetails',
            'processVacacySinglePublish',
            'createMissingNonteachingVacantPosts',
            'postSummary',
            'unifiedDataIntegrationSync',
            'saveShalarthStaffOnboarding',
            'createDummyData',
        ]);

        $user = $this->request->getAttribute('identity');
        if (!$user) {
            $this->Flash->error('Please log in with your authorized credentials to continue.');
            return $this->redirect(['controller' => 'Recruit', 'action' => 'login']);
        }
        
        $sessionUser = $this->request->getSession()->read('Auth.User');

       // echo '<pre/>';print_r($user->Sanstha->name);exit;
       
        if (!$sessionUser) {
            $this->Flash->error('Please log in with your authorized credentials to continue.');
            return $this->redirect(['controller' => 'Users', 'action' => 'login']);
        }

        $role = $user->getOriginalData()->role ?? null;

       
        if ($role !== 'sanstha') {
            $this->Flash->error('Access denied.');
            return $this->redirect(['controller' => 'Recruit', 'action' => 'login']);
        }

        $this->user_id = $this->request->getSession()->read('Auth.User.id');
        $this->username = $this->request->getSession()->read('Auth.User.username');
     

        $user = $this->request->getSession()->read('Auth.User');
        $sanstha = $this->request->getSession()->read('Auth.Sanstha');
        /*echo "<pre>";
        print_r( $user);
        exit;*/
        $this->set('user', $user);
        $this->set('sanstha', $sanstha);
       
        $event->setResult(false); // Correct way to set a result or stop the flow
    	return; // Do not return a value
    }

    public function dashboard()
    {                
        $this->Authorization->skipAuthorization();
        $this->viewBuilder()->setLayout('recruit-sanstha');

        $schoolsTable = TableRegistry::getTableLocator()->get('Schools');

        //$schools = $schoolsTable->find()->where(['cluster_code' => $this->username])->all();

        $schools = $schoolsTable->find()->where(['sanstha_code' => $this->username])
            ->distinct(['udise_code'])->all();
       
        $totalSchools = $schools->count();
        // Schools with school_close = 'NO'
        $openSchools = $schools->filter(function ($school) {
            return $school->school_close === 'NO';
        })->count();
        $closeSchools = $totalSchools - $openSchools;

        $staffTransfersTable = TableRegistry::getTableLocator()->get('StaffTransfers');


          $blockCode = $this->username;
            

            $ng2gCount = $staffTransfersTable->find()//->where(['sanstha_code' => $this->username])
             ->join([
                'Schools' => [
                    'table' => 'schools',
                    'type' => 'INNER',
                    'conditions' => 'Schools.udise_code = StaffTransfers.udise_number'
                ],
                'Sansthas' => [
                    'table' => 'Sansthas',
                    'type' => 'INNER',
                    'conditions' => 'Sansthas.code = Schools.sanstha_code'
                ]
            ])
            ->where(['schools.sanstha_code' => $this->username])
                ->count();

        
       

        $this->set('cluster_code', $this->username);
        $this->set('schools', $schools);
        $this->set('totalSchools', $totalSchools);
        $this->set('openSchools', $openSchools);
        $this->set('closeSchools', $closeSchools);
         $this->set('ng2gCount', $ng2gCount);

    }
    public function staffSeniorityList()
    {
      
        $mnp_npTable = TableRegistry::getTableLocator()->get('MnpNps');
        $mnp_nps = $mnp_npTable->find()->all();
        $districtTable = TableRegistry::getTableLocator()->get('Districts');
        $districts = $districtTable->find()->all();
        $regionTable = TableRegistry::getTableLocator()->get('Regions');
        $regions = $regionTable->find()->all();
       

        $user = $this->request->getAttribute('identity');
        $fullName = $this->request->getAttribute('identity')?->get('full_name');
        $mobileNumber = $this->request->getAttribute('identity')?->get('mobile');
        $minority_sanstha = $user->Sanstha->minority_sanstha;
        $sanstha_minority_name = $user->Sanstha->sanstha_minority_name;

          $vacancyReasons = [
                1 => 'सेवानिवृत्ती (Retirement)',
                2 => 'बदली (Transfer)',
                3 => 'सेवासमाप्ती / बडतर्फी',
                4 => 'नवीन पदनिर्मिती',
                5 => 'मृत्यू (Death)',
                6 => 'पदोन्नती (Promotion)',
            ];

        $this->Authorization->skipAuthorization();
        $this->viewBuilder()->setLayout('recruit-sanstha');

        $schoolsTable = TableRegistry::getTableLocator()->get('Schools');

        $schools = $schoolsTable->find()->where(['sanstha_code' => $this->username])
            ->all();

        $casteCategoriesTable = TableRegistry::getTableLocator()->get('CasteCategories');
        $casteCategoriesDetails = $casteCategoriesTable->find()->all();

       
        $horizontalCategoriesTable = TableRegistry::getTableLocator()->get('HorizontalCategories');
        $horizontalCategoriesDetails = $horizontalCategoriesTable->find()->all();
 
              
        $postAdvertisementVacanciesTable = $this->fetchTable('PostAdvertisementVacancies');

        $ng2g = $postAdvertisementVacanciesTable->find()
            ->select([
                'id' => 'PostAdvertisementVacancies.id',
                'post_name' => 'PostAdvertisementVacancies.post_name',
                'school_name' => 'PostAdvertisementVacancies.school_name',
                'udise_code' => 'PostAdvertisementVacancies.school_udise_code',
                'post_id' => 'PostAdvertisementVacancies.post_id',
                'category' => 'PostAdvertisementVacancies.category',
                'pay_scale' => 'PostAdvertisementVacancies.pay_scale',
                'post_advertisement_id' => 'PostAdvertisementVacancies.post_advertisement_id',
                'status' => 'SOA.status',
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
                'PostAdvertisement.institution_code' => $this->username
            ])    
            ->order([
                'PostAdvertisement.created_at' => 'DESC',
                'PostAdvertisementVacancies.id' => 'ASC'
            ])
            ->all();

        //$payScalesTable = TableRegistry::getTableLocator()->get('PayScales');                   
        //$payScalesDetails = $payScalesTable->find()->all();
        $payScalesDetails = [
                            'librarian'=>14000,
                            'laboratory_assistant'=>12000,
                            'junior_clerk'=>10000];
        $matrimonial = [
            'Single',
            'Married',
            'Divorced',
        ] ;                   

    
        $postKey = 'junior_clerk';

        $this->set('ng2g', $ng2g);
        $this->set('schools', $schools);
        $this->set('casteCategories', $casteCategoriesDetails); 
        $this->set('horizontalCategories', $horizontalCategoriesDetails);  
        $this->set('mnp_nps', $mnp_nps);
        $this->set('districts', $districts);
        $this->set('regions', $regions);
        $this->set('postKey', $postKey);
        $this->set('payScales', $payScalesDetails);
        $this->set('matrimonial', $matrimonial);
        $this->set('minority_sanstha', $minority_sanstha);
        $this->set('vacancyReasons', $vacancyReasons);

    }
    public function sanctionedWorkingStrength()
    {
        $this->Authorization->skipAuthorization();
        $this->viewBuilder()->setLayout('recruit-sanstha');

        $acYear = "2025-26";

      

        $postSanctionedTable = $this->fetchTable('PostSanctioned');
        $query = $postSanctionedTable->find();   
        $query->select([
                'post_type',
                'post_id',
                'post_name' => 'p.name',
                'aid_id',
                'aid_name' => 'am.name',
                'total_posts' => $query->func()->sum('PostSanctioned.num_posts')
            ])
            ->leftJoin(
                ['am' => 'aid_master'],
                ['am.id = PostSanctioned.aid_id']
            )
            ->leftJoin(
                ['p' => 'posts'],
                [
                    'p.code = PostSanctioned.post_id',
                    'p.staff_type = PostSanctioned.post_type'
                ]
            )
            ->leftJoin(
                ['s' => 'schools'],
                ['s.udise_code = PostSanctioned.udise_code']
            )
            ->where([
                's.sanstha_code' => $this->username,
                'PostSanctioned.ac_year' => $acYear
            ])
            ->group([
                'post_type',
                'post_id',
                'p.name',
                'aid_id',
                'am.name'
            ]);

        $postSanctioned = $query->all();

        $posts = [];

        foreach ($postSanctioned as $row) {

            $postType = $row->post_type;
            $postName = $row->post_name;

            // Initialize post_name bucket if not exists
            if (!isset($posts[$postType][$postName])) {
                $posts[$postType][$postName] = [
                    'post_name' => $postName,
                    'allow' => []
                ];
            }

            // Push aid data
            $posts[$postType][$postName]['allow'][] = [
                'aid_id' => $row->aid_id,
                'posts'  => $row->total_posts
            ];
        }

        /*
        * Optional: Re-index post_name level numerically
        */
        foreach ($posts as $type => $data) {
            $posts[$type] = array_values($data);
        }



        $postWorkingTable = $this->fetchTable('PostWorking');
        $query = $postWorkingTable->find();   
        $query->select([
                'post_type',
                'post_id',
                'post_name' => 'p.name',
                'aid_id',
                'aid_name' => 'am.name',
                'total_posts' => $query->func()->count('PostWorking.id')
            ])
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
                ['s' => 'schools'],
                ['s.udise_code = PostWorking.udise_code']
            )
            ->where([
                's.sanstha_code' => $this->username,
                'PostWorking.ac_year' => $acYear
            ])
            ->group([
                'post_type',
                'post_id',
                'p.name',
                'aid_id',
                'am.name'
            ]);

        $postWorking = $query->all();

        $working = [];

        foreach ($postWorking as $row) {

            $postType = $row->post_type;
            $postName = $row->post_name;

            // Initialize post_name bucket if not exists
            if (!isset($working[$postType][$postName])) {
                $working[$postType][$postName] = [
                    'post_name' => $postName,
                    'work' => []
                ];
            }

            // Push aid data
            $working[$postType][$postName]['work'][] = [
                'aid_id' => $row->aid_id,
                'working'  => $row->total_posts
            ];
        }

        /*
        * Optional: Re-index post_name level numerically
        */
        foreach ($working as $type => $data) {
            $working[$type] = array_values($data);
        }



        /*

        foreach ($postSanctioned as $row) {

            $postType  = $row->post_type;
            $postName  = $row->post_name;
            $aidId     = $row->aid_id;
            $total     = $row->total_posts;

            $posts[$postType][$postName][$aidId] = $total;
        }*/


        /*echo "<pre>";
        print_r($posts);
        exit;*/
        /*$connection = ConnectionManager::get('default');

        $sql = "
        WITH sanctioned AS (
            SELECT distinct post_type,  post_id, p.name as post_name, aid_id,am.name as aid_name, num_posts
            FROM post_sanctioned
            LEFT JOIN public.aid_master AS am ON (am.id = post_sanctioned.aid_id)
            LEFT JOIN public.posts AS p ON (p.code = post_sanctioned.post_id AND p.staff_type = post_sanctioned.post_type)
            LEFT JOIN public.schools AS s ON (s.udise_code = post_sanctioned.udise_code)
            WHERE s.sanstha_code = :sanstha_code
            AND ac_year = :ac_year
        ),
        working AS (
            SELECT distinct post_type,  post_id, p.name as post_name, aid_id, am.name as aid_name,
                COUNT(post_working.id) AS working_posts
            FROM post_working
            LEFT JOIN public.aid_master AS am ON (am.id = post_working.aid_id)
            LEFT JOIN public.posts AS p ON (p.code = post_working.post_id AND p.staff_type = post_working.post_type)
            LEFT JOIN public.schools AS s ON (s.udise_code = post_working.udise_code)
            WHERE s.sanstha_code = :sanstha_code
            AND ac_year = :ac_year
            GROUP BY post_type, post_id, post_name, aid_id, aid_name, post_working.udise_code, ac_year
        )
        SELECT 
            COALESCE(s.post_type, w.post_type) AS post_type,
           
            COALESCE(s.post_id, w.post_id)     AS post_id,
            COALESCE(s.post_name, w.post_name)     AS post_name,
            COALESCE(s.aid_id, w.aid_id)       AS aid_id,
            COALESCE(s.aid_name, w.aid_name)       AS aid_name,    
            COALESCE(s.num_posts, 0)           AS sanctioned_posts,
            COALESCE(w.working_posts, 0)       AS working_posts,
            (COALESCE(s.num_posts, 0) - COALESCE(w.working_posts, 0)) AS vacancy,
            CASE 
                WHEN COALESCE(s.num_posts, 0) = 0 
                    AND COALESCE(w.working_posts, 0) > 0 THEN 'Excess'
                WHEN COALESCE(s.num_posts, 0) > COALESCE(w.working_posts, 0) THEN 'Vacant'
                WHEN COALESCE(s.num_posts, 0) = COALESCE(w.working_posts, 0) THEN 'Filled'
                WHEN COALESCE(s.num_posts, 0) < COALESCE(w.working_posts, 0) THEN 'Excess'
                ELSE 'Unknown'
            END AS status
        FROM sanctioned s
        FULL OUTER JOIN working w
            ON  s.post_type = w.post_type          
            AND s.post_id   = w.post_id
            AND s.aid_id    = w.aid_id
        ORDER BY post_type, post_id, aid_id
        ";

        $stmt = $connection->execute($sql, [
            'sanstha_code' => $this->username,
            'ac_year'    => $acYear
        ]);

        $sanch = $stmt->fetchAll('assoc');*/

        $merged = [];

        foreach ($posts as $cat => $sposts) {
            foreach ($sposts as $p) {
                $postName = $p['post_name'];

                foreach ($p['allow'] as $a) {
                    $aid = $a['aid_id'];

                    $merged[$cat][$postName][$aid]['post_name'] = $postName;
                    $merged[$cat][$postName][$aid]['aid_id'] = $aid;
                    $merged[$cat][$postName][$aid]['allow'] = $a['posts'];
                    $merged[$cat][$postName][$aid]['work'] = 0;
                }
            }
        }

        foreach ($working as $cat => $wposts) {
            foreach ($wposts as $p) {
                $postName = $p['post_name'];

                foreach ($p['work'] as $w) {
                    $aid = $w['aid_id'];

                    if (!isset($merged[$cat][$postName][$aid])) {
                        $merged[$cat][$postName][$aid] = [
                            'post_name' => $postName,
                            'aid_id' => $aid,
                            'allow' => 0,
                            'work' => 0
                        ];
                    }

                    $merged[$cat][$postName][$aid]['work'] = $w['working'];
                }
            }
        }


       

        /*echo "<pre>";
         print_r($merged);
        print_r($posts);
        print_r($working);
        exit;*/
        $this->set('posts', $merged);
       // $this->set('working', $working);

    }
    public function unifiedDataIntegration()
    {                
        $this->Authorization->skipAuthorization();
        $this->viewBuilder()->setLayout('recruit-sanstha');

        $schoolsTable = TableRegistry::getTableLocator()->get('Schools');

        $schools = $schoolsTable->find()->where(['sanstha_code' => $this->username])
            ->distinct(['udise_code'])
            ->all();

        $this->set('schools', $schools);
    }

    public function unifiedDataIntegrationSync()
    {                
        $this->Authorization->skipAuthorization();
        $this->viewBuilder()->setLayout('recruit-sanstha');

        $schoolsTable = TableRegistry::getTableLocator()->get('Schools');

        $schools = $schoolsTable->find()->where(['sanstha_code' => $this->username])
            ->distinct(['udise_code'])
            ->all();

        $this->set('schools', $schools);
    }

    public function nonteachingWorkingPosts()
    {
        $this->Authorization->skipAuthorization();
        $this->viewBuilder()->setLayout('recruit-sanstha');

        $summaryTable = TableRegistry::getTableLocator()
            ->get('NonteachingWorkingPostSummaries');

        $workingPostSummary = $summaryTable->find()
            ->where(['sanstha_code' => $this->username])
            ->contain([
                'NonteachingWorkingPostUdises' => [
                    'NonteachingWorkingPostSchools' => [
                        'NonteachingWorkingPostDetails'
                    ]
                ]
            ])
            ->first();

        $workingPostSchools = [];
        if ($workingPostSummary) {
            foreach ($workingPostSummary->nonteaching_working_post_udises as $udise) {
                foreach ($udise->nonteaching_working_post_schools as $school) {
                    $workingPostSchools[] = [
                        'udise' => $udise->udise,
                        'school' => $school,
                        'posts' => $school->nonteaching_working_post_details
                    ];
                }
            }
        }

        $this->set('workingPostSummary', $workingPostSummary);
        $this->set('workingPostSchools', $workingPostSchools);
    }

    public function nonteachingSanctionedPosts()
    {
        $this->Authorization->skipAuthorization();
        $this->viewBuilder()->setLayout('recruit-sanstha');

        $connection = ConnectionManager::get('default');
        $sanctionedPostRows = $connection->execute(
            '
                SELECT
                    n.schcd,
                    n.school_name,
                    n.ac_year,
                    n.postid,
                    COALESCE(pm.post_desc, n.postid::text) AS post_name,
                    n.sanctioned_aided,
                    n.sanch_manyata_date_sec,
                    n.non_teaching_sm_date
                FROM nonteaching_sanch_post_master n
                LEFT JOIN nonteaching_post_master pm
                    ON pm.post_type = n.posttype
                    AND pm.post_id = n.postid
                WHERE EXISTS (
                    SELECT 1
                    FROM schools s
                    WHERE s.udise_code::text = n.schcd
                        AND s.sanstha_code = :sanstha_code
                )
                ORDER BY n.school_name, n.schcd, n.ac_year, post_name
            ',
            ['sanstha_code' => $this->username]
        )->fetchAll('assoc');

        $sanctionedPostsBySchool = [];
        foreach ($sanctionedPostRows as $post) {
            $schoolCode = (string)$post['schcd'];
            if (!isset($sanctionedPostsBySchool[$schoolCode])) {
                $sanctionedPostsBySchool[$schoolCode] = [
                    'schcd' => $schoolCode,
                    'school_name' => $post['school_name'],
                    'posts' => []
                ];
            }

            $sanctionedPostsBySchool[$schoolCode]['posts'][] = $post;
        }

        $this->set('sanctionedPostsBySchool', $sanctionedPostsBySchool);
    }

    public function schoolPostStrength()
    {
        $this->Authorization->skipAuthorization();
        $this->viewBuilder()->setLayout('recruit-sanstha');

        $schoolsTable = TableRegistry::getTableLocator()->get('Schools');
        $schools = $schoolsTable->find()
            ->select(['udise_code', 'school_name'])
            ->where(['sanstha_code' => $this->username])
            ->distinct()
            ->orderBy(['school_name' => 'ASC'])
            ->all();

        $selectedSchoolCode = trim((string)$this->request->getQuery('school_code', ''));
        $selectedSchool = null;
        $postStrength = [];
        $totals = [
            'sanctioned_posts' => 0,
            'working_posts' => 0,
            'vacant_posts' => 0
        ];
        $selectionError = null;

        if ($selectedSchoolCode !== '') {
            if (!ctype_digit($selectedSchoolCode)) {
                $selectionError = 'Select a valid school.';
            } else {
                $selectedSchool = $schoolsTable->find()
                    ->select(['udise_code', 'school_name'])
                    ->where([
                        'udise_code' => $selectedSchoolCode,
                        'sanstha_code' => $this->username
                    ])
                    ->first();

                if (!$selectedSchool) {
                    $selectionError = 'The selected school does not belong to this Sanstha.';
                } else {
                    $postStrength = $this->getSchoolPostStrength(
                        (string)$selectedSchool->udise_code
                    );
                    $vacantMasterTable = TableRegistry::getTableLocator()->get('DdoVacantMaster');
                    $createdPosts = $vacantMasterTable->find()
                        ->select(['post_id', 'sanch_post_id'])
                        ->where([
                            'school_udise_code' => (string)$selectedSchool->udise_code,
                        ])
                        ->all()
                        ->toArray();
                    $createdPostCounts = [];
                    foreach ($createdPosts as $createdPost) {
                        $createdPostId = $createdPost->sanch_post_id ?? $createdPost->post_id;
                        if ($createdPostId !== null) {
                            $key = (string)$createdPostId;
                            $createdPostCounts[$key] = ($createdPostCounts[$key] ?? 0) + 1;
                        }
                    }

                    foreach ($postStrength as &$post) {
                        $post['sanctioned_posts'] = (int)$post['sanctioned_posts'];
                        $post['working_posts'] = (int)$post['working_posts'];
                        $post['vacant_posts'] = max(
                            0,
                            $post['sanctioned_posts'] - $post['working_posts']
                        );
                        $post['created_post_count'] =
                            $createdPostCounts[(string)$post['post_id']] ?? 0;

                        $totals['sanctioned_posts'] += $post['sanctioned_posts'];
                        $totals['working_posts'] += $post['working_posts'];
                        $totals['vacant_posts'] += $post['vacant_posts'];
                    }

                    unset($post);

                    Log::info('School Post Strength for ' . $selectedSchool->udise_code . ': ' . json_encode($postStrength));
                    // echo "<pre>";
                    // print_r($postStrength);
                    // exit;
                }
            }
        }

        $this->set(compact(
            'schools',
            'selectedSchool',
            'selectedSchoolCode',
            'postStrength',
            'totals',
            'selectionError'
        ));
    }

    public function sanchApiResponse()
    {
        $this->Authorization->skipAuthorization();
        $this->viewBuilder()->setLayout('recruit-sanstha');

        $schools = $this->fetchTable('Schools')->find()
            ->select(['udise_code', 'school_name'])
            ->where(['sanstha_code' => $this->username])
            ->distinct()
            ->orderBy(['school_name' => 'ASC'])
            ->all();

        $this->set('schools', $schools);
    }

    public function createSchoolVacantPost()
    {
        $this->Authorization->skipAuthorization();
        $this->request->allowMethod(['post']);

        $schoolCode = trim((string)$this->request->getData('school_code', ''));
        $postId = trim((string)$this->request->getData('post_id', ''));
        $redirectUrl = [
            'prefix' => 'Recruit',
            'controller' => 'Sanstha',
            'action' => 'schoolPostStrength',
            '?' => ['school_code' => $schoolCode],
        ];

        $schoolsTable = TableRegistry::getTableLocator()->get('Schools');
        $school = ctype_digit($schoolCode)
            ? $schoolsTable->find()
                ->select(['udise_code'])
                ->where([
                    'udise_code' => $schoolCode,
                    'sanstha_code' => $this->username,
                ])
                ->first()
            : null;

        if (!$school || !ctype_digit($postId) || (int)$postId < 1) {
            $this->Flash->error('Select a valid school and post.');
            return $this->redirect($redirectUrl);
        }

        $vacantPost = null;
        foreach ($this->getSchoolPostStrength((string)$school->udise_code) as $post) {
            if ((string)$post['post_id'] === $postId) {
                $vacantPost = $post;
                break;
            }
        }

        $vacantCount = $vacantPost
            ? max(
                0,
                (int)$vacantPost['sanctioned_posts'] - (int)$vacantPost['working_posts']
            )
            : 0;
        if ($vacantCount < 1) {
            $this->Flash->error('This post has no current vacancies.');
            return $this->redirect($redirectUrl);
        }

        $vacantMasterTable = TableRegistry::getTableLocator()->get('DdoVacantMaster');
        $existingPostCount = $vacantMasterTable->find()
            ->where([
                'school_udise_code' => (string)$school->udise_code,
                'OR' => [
                    'sanch_post_id' => (int)$postId,
                    'post_id' => (int)$postId,
                ],
            ])
            ->count();

        $postsToCreate = $vacantCount - $existingPostCount;
        if ($postsToCreate < 1) {
            $this->Flash->error('All vacant posts already exist for the selected school.');
            return $this->redirect($redirectUrl);
        }

        $workingPostDetailsTable = TableRegistry::getTableLocator()->get('NonteachingWorkingPostDetails');
        $workingPostDdo = $workingPostDetailsTable->find()
            ->select(['ddo_code'])
            ->where([
                'school_udise_id' => (string)$school->udise_code,
                'ddo_code IS NOT' => null,
            ])
            ->orderBy(['ddo_code' => 'ASC'])
            ->first();
        $ddoCode = trim((string)($workingPostDdo->ddo_code ?? ''));

        if ($ddoCode === '') {
            $ddoMasterTable = TableRegistry::getTableLocator()->get('DdoMaster', [
                'table' => 'ddo_master',
                'className' => \Cake\ORM\Table::class,
            ]);
            $ddo = $ddoMasterTable->find()
                ->select(['ddo_code'])
                ->where(['school_udise_code' => (string)$school->udise_code])
                ->first();
            $ddoCode = trim((string)($ddo->ddo_code ?? ''));
        }

        $postName = trim((string)$vacantPost['post_name']);
        $createdCount = 0;
        for ($index = 0; $index < $postsToCreate; $index++) {

            try {

                // Generate unique 12-digit post ID
                do {
                    $generatedPostId = random_int(100000000000, 999999999999);

                    $postIdExists = $vacantMasterTable->find()
                        ->where(['post_id' => $generatedPostId])
                        ->first();

                } while ($postIdExists);

                Log::debug('========== VACANT POST INSERT START ==========');
                Log::debug('School UDISE: ' . $school->udise_code);
                Log::debug('Sanctioned Post ID: ' . $postId);
                Log::debug('Generated Post ID: ' . $generatedPostId);
                Log::debug('Post Name: ' . $postName);
                Log::debug('DDO Code: ' . $ddoCode);

                // Create entity
                $entity = $vacantMasterTable->newEntity([
                    'school_udise_code' => (string)$school->udise_code,
                    'post_id' => $generatedPostId,
                    'sanch_post_id' => (int)$postId,
                    'post_name' => $postName,
                    'ddo_code' => $ddoCode !== '' ? $ddoCode : null,
                    'pay_scale' => $vacantPost['salary'] ?? null,
                ]);

                // Log entity data
                Log::debug('Entity Data: ' . json_encode(
                    $entity->toArray(),
                    JSON_UNESCAPED_UNICODE
                ));

                // Save record
                $savedEntity = $vacantMasterTable->save(
                    $entity,
                    ['checkRules' => false]
                );

                if (!$savedEntity) {

                    Log::error('========== VACANT POST SAVE FAILED ==========');

                    Log::error('Entity Errors: ' . json_encode(
                        $entity->getErrors(),
                        JSON_UNESCAPED_UNICODE
                    ));

                    Log::error('Entity Data: ' . json_encode(
                        $entity->toArray(),
                        JSON_UNESCAPED_UNICODE
                    ));

                    Log::error('Generated Post ID: ' . $generatedPostId);

                    $this->Flash->error(
                        'Failed to save vacant post. Please check error logs.'
                    );

                    return $this->redirect($redirectUrl);
                }

                Log::info('========== VACANT POST SAVE SUCCESS ==========');
                Log::info('Database Record ID: ' . $savedEntity->id);
                Log::info('Generated Post ID: ' . $savedEntity->post_id);

                $createdCount++;

            } catch (\Throwable $e) {

                Log::error('========== DATABASE INSERT EXCEPTION ==========');
                Log::error('Error Message: ' . $e->getMessage());
                Log::error('Error File: ' . $e->getFile());
                Log::error('Error Line: ' . $e->getLine());
                Log::error('Stack Trace: ' . $e->getTraceAsString());

                if ($e instanceof \PDOException) {
                    Log::error('PDO Error Information: ' . json_encode(
                        $e->errorInfo ?? []
                    ));
                }

                $this->Flash->error(
                    'Database error occurred. Please check logs/error.log.'
                );

                return $this->redirect($redirectUrl);
            }
        }

        $this->Flash->success('Vacant posts created successfully.');
        return $this->redirect($redirectUrl);
    }

    public function createMissingNonteachingVacantPosts(): Response
    {
        $this->Authorization->skipAuthorization();
        $this->request->allowMethod(['post']);

        $schoolCodeInput = $this->request->getData('school_code');
        $schoolCode = is_scalar($schoolCodeInput)
            ? trim((string)$schoolCodeInput)
            : '';
        $academicYearInput = $this->request->getData('ac_year');
        $academicYear = is_scalar($academicYearInput)
            ? trim((string)$academicYearInput)
            : '';
        $prefixInput = $this->request->getData('prefix');
        $prefix = is_scalar($prefixInput)
            ? trim((string)$prefixInput)
            : 'S';

        if ($schoolCode === '' || !ctype_digit($schoolCode)) {
            return $this->advertisementJsonResponse([
                'success' => false,
                'message' => 'A valid school code is required.'
            ], 400);
        }

        if ($academicYear !== '2025-26') {
            return $this->advertisementJsonResponse([
                'success' => false,
                'message' => 'Vacant posts can currently be created for academic year 2025-26 only.'
            ], 400);
        }

        if (!in_array($prefix, ['S', 'HS'], true)) {
            return $this->advertisementJsonResponse([
                'success' => false,
                'message' => 'A valid school level is required.'
            ], 400);
        }

        $school = $this->fetchTable('Schools')->find()
            ->select(['udise_code', 'school_name', 'highest_class'])
            ->where([
                'udise_code' => $schoolCode,
                'sanstha_code' => $this->username,
            ])
            ->first();

        if (!$school) {
            return $this->advertisementJsonResponse([
                'success' => false,
                'message' => 'The selected school does not belong to this Sanstha.'
            ], 404);
        }

        if ($prefix === 'HS' && (int)($school->highest_class ?? 0) !== 12) {
            return $this->advertisementJsonResponse([
                'success' => false,
                'message' => 'Higher-secondary vacant posts can only be created for higher-secondary schools.'
            ], 400);
        }

        $postStrength = $this->getSchoolPostStrength(
            (string)$school->udise_code,
            $academicYear,
            $prefix
        );
        $workingPostDetailsTable = $this->fetchTable('NonteachingWorkingPostDetails');
        $workingPostDdo = $workingPostDetailsTable->find()
            ->select(['ddo_code'])
            ->where([
                'school_udise_id' => (string)$school->udise_code,
                'prefix' => $prefix,
                'ddo_code IS NOT' => null,
            ])
            ->orderBy(['ddo_code' => 'ASC'])
            ->first();
        $ddoCode = trim((string)($workingPostDdo->ddo_code ?? ''));

        if ($ddoCode === '') {
            $ddoMasterTable = TableRegistry::getTableLocator()->get('DdoMaster', [
                'table' => 'ddo_master',
                'className' => \Cake\ORM\Table::class,
            ]);
            $ddo = $ddoMasterTable->find()
                ->select(['ddo_code'])
                ->where(['school_udise_code' => (string)$school->udise_code])
                ->first();
            $ddoCode = trim((string)($ddo->ddo_code ?? ''));
        }

        $vacantMasterTable = $this->fetchTable('DdoVacantMaster');
        $connection = $vacantMasterTable->getConnection();
        try {
            $createdCount = $connection->transactional(function () use (
                $postStrength,
                $vacantMasterTable,
                $school,
                $ddoCode,
                $prefix
            ): int {
                $createdCount = 0;

                foreach ($postStrength as $post) {
                    $sanctionedCount = (int)($post['sanctioned_posts'] ?? 0);
                    $workingCount = (int)($post['working_posts'] ?? 0);
                    $vacantCount = max(0, $sanctionedCount - $workingCount);
                    $sanctionedPostId = filter_var(
                        $post['post_id'] ?? null,
                        FILTER_VALIDATE_INT
                    );

                    if ($sanctionedPostId === false || $sanctionedPostId < 1) {
                        throw new \UnexpectedValueException(
                            'A synchronized post has an invalid post ID.'
                        );
                    }

                    $existingPostCount = $vacantMasterTable->find()
                        ->where([
                            'school_udise_code' => (string)$school->udise_code,
                            'prefix' => $prefix,
                            'OR' => [
                                'sanch_post_id' => $sanctionedPostId,
                                'post_id' => $sanctionedPostId,
                            ],
                        ])
                        ->count();
                    $postsToCreate = max(0, $vacantCount - $existingPostCount);

                    for ($index = 0; $index < $postsToCreate; $index++) {
                        do {
                            $generatedPostId = random_int(100000000000, 999999999999);
                            $postIdExists = $vacantMasterTable->find()
                                ->select(['id'])
                                ->where(['post_id' => $generatedPostId])
                                ->first();
                        } while ($postIdExists);

                        $vacancy = $vacantMasterTable->newEntity([
                            'school_udise_code' => (string)$school->udise_code,
                            'post_id' => $generatedPostId,
                            'sanch_post_id' => $sanctionedPostId,
                            'post_name' => trim((string)($post['post_name'] ?? '')),
                            'ddo_code' => $ddoCode !== '' ? $ddoCode : null,
                            'pay_scale' => $post['salary'] ?? null,
                            'prefix' => $prefix,
                        ]);
                        $vacantMasterTable->saveOrFail(
                            $vacancy,
                            ['checkRules' => false]
                        );
                        $createdCount++;
                    }
                }

                return $createdCount;
            });
        } catch (\Throwable $exception) {
            $this->log(
                'Failed to create automated non-teaching vacant posts: ' . $exception->getMessage(),
                'error'
            );

            return $this->advertisementJsonResponse([
                'success' => false,
                'message' => 'Unable to create vacant posts. Please check the application logs.'
            ], 500);
        }

        return $this->advertisementJsonResponse([
            'success' => true,
            'message' => 'Vacant posts were calculated and missing posts were created.',
            'data' => [
                'school_code' => (string)$school->udise_code,
                'ac_year' => $academicYear,
                'prefix' => $prefix,
                'created_post_count' => $createdCount,
            ],
        ]);
    }

    private function getSchoolPostStrength(
        string $schoolCode,
        string $academicYear = '2025-26',
        ?string $prefix = null
    ): array
    {
        Log::debug(sprintf(
            'getSchoolPostStrength called for school %s, year %s, prefix %s.',
            $schoolCode,
            $academicYear,
            $prefix ?? 'all'
        ));

        $connection = ConnectionManager::get('default');

        $workingPrefixFilter = '';
        $sanctionedPrefixFilter = '';
        $parameters = [
            'school_code' => $schoolCode,
            'ac_year' => $academicYear,
        ];
        if ($prefix !== null) {
            $workingPrefixFilter = 'AND d.prefix = :working_prefix';
            $sanctionedPrefixFilter = 'AND n.prefix = :sanctioned_prefix';
            $parameters['working_prefix'] = $prefix;
            $parameters['sanctioned_prefix'] = $prefix;
        }

        $sql = '
                WITH active_posts AS (
                    SELECT
                        post_type,
                        post_id,
                        MAX(post_desc) AS post_name,
                        MAX(salary) AS salary
                    FROM nonteaching_post_master
                    WHERE status = 1
                    GROUP BY post_type, post_id
                ),
                active_post_ids AS (
                    SELECT
                        post_id,
                        MAX(salary) AS salary
                    FROM active_posts
                    GROUP BY post_id
                ),
                working AS (
                    SELECT
                        d.post_id,
                        MAX(d.post_name) AS post_name,
                        MAX(api.salary) AS salary,
                        SUM(COALESCE(d.total_staff, 0)) AS working_posts
                    FROM nonteaching_working_post_details d
                    INNER JOIN active_post_ids api ON api.post_id = d.post_id
                    WHERE d.school_udise_id = :school_code
                    ' . $workingPrefixFilter . '
                    GROUP BY d.post_id
                ),
                sanctioned AS (
                    SELECT
                        n.postid AS post_id,
                        COALESCE(MAX(pm.post_name), MAX(n.postid::text)) AS post_name,
                        MAX(pm.salary) AS salary,
                        SUM(COALESCE(n.sanctioned_aided, 0)) AS sanctioned_posts
                    FROM nonteaching_sanch_post_master n
                    INNER JOIN active_posts pm
                        ON pm.post_type = n.posttype
                        AND pm.post_id = n.postid
                    WHERE n.schcd = :school_code
                        AND n.ac_year = :ac_year
                        ' . $sanctionedPrefixFilter . '
                    GROUP BY n.postid
                )
                SELECT
                    COALESCE(s.post_id, w.post_id) AS post_id,
                    COALESCE(s.post_name, w.post_name) AS post_name,
                    COALESCE(s.salary, w.salary) AS salary,
                    COALESCE(s.sanctioned_posts, 0) AS sanctioned_posts,
                    COALESCE(w.working_posts, 0) AS working_posts
                FROM sanctioned s
                FULL OUTER JOIN working w ON w.post_id = s.post_id
                ORDER BY post_name, post_id
            ';

            Log::debug('===== getSchoolPostStrength SQL QUERY =====');
            Log::debug($sql);

            // Log SQL parameters
            Log::debug('SQL Parameters: ' . json_encode($parameters));

            // Execute query
            $result = $connection->execute($sql, $parameters)->fetchAll('assoc');

            // Log query result
            Log::debug('SQL Result: ' . json_encode($result, JSON_UNESCAPED_UNICODE));

            return $result;
    }

    

    

    public function processIndividualApprovalOrder()
    {
       
        $this->request->allowMethod(['post', 'ajax']);
        $data = $this->request->getData();
       
        /*echo "<pre>";
        print_r( $data);
        exit;*/
        $files = $this->request->getUploadedFiles();

        $connection = ConnectionManager::get('default');
        $connection->begin();

        try {
            /* ===============================
            * 1. SAVE STAFF TRANSFER (TEXT)
            * =============================== */
           
            $staffTransferTable = TableRegistry::getTableLocator()->get('StaffTransfers');
            if (!empty($data['id'])) {
                $transfer = $staffTransferTable->get($data['id']);
            } else {
                $transfer = $staffTransferTable->newEmptyEntity();
            }

             //'pending'::staff id temp
            $data['staffId'] = $data['app_id'];
           
            $staffData = [
                'employee_name'=> $data['im_empName'] ?? null,              
                'staff_id' => $data['staffId'] ?? null,
                'status' => 'individual_order_eo_pending',
                'personal_recognition_number'  => $data['im_outwardNumber'] ?? null,
                'personal_recognition_date'  => $data['im_date'] ?? null,
                'fwd_to'  => (int) $data['forward_to'] ?? null,
                'fwd_to_target'  => (int) $data['forward_to_target'] ?? null,
                'post_working_id'   => $data['app_id'] ?? null
            ];

            /*echo "<pre>"; //staff_id, personal_recognition_number, personal_recognition_date, status, post_working_id
            print_r($staffData);
            exit;*/
           
            $config = Configure::read('ESDL');
            //staff/<staff_id>/transfers
            //staff/<staff_id>/docs
            $bucketPath = $config['mode'].'/staff/transfer_orders/'.$data['staffId'];

           

                
            if (!empty($data['im_doc']) && $data['im_doc']->getError() === UPLOAD_ERR_OK) {

                $file = $data['im_doc'];
                   
                if ($file->getClientMediaType() !== 'application/pdf') {
                    return $this->response
                        ->withType('application/json')
                        ->withStringBody(json_encode([
                            'success' => false,
                            'message' => 'Must be a PDF File - Personal Recognition Document'
                        ]));
                }

                if ($file->getSize() > (2 * 1024 * 1024)) {
                    return $this->response
                        ->withType('application/json')
                        ->withStringBody(json_encode([
                            'success' => false,
                            'message' => 'Exceeds 2MB limit File - Personal Recognition Document'
                        ]));
                }

                if (!$file || $file->getError() !== UPLOAD_ERR_OK) {
                    return $this->response
                        ->withType('application/json')
                        ->withStringBody(json_encode([
                            'success' => false,
                            'message' => 'Invalid File - Personal Recognition Document'
                        ]));
                }


                // Get temp path safely
                $tmpPath = $file->getStream()->getMetadata('uri');

                // Extract extension (safe)
                $extension = pathinfo($file->getClientFilename(), PATHINFO_EXTENSION);

                // New filename
                $newFileName = 'ipro.' . $extension;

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

                $staffData['personal_recognition_file'] = $fileName;
            }
        
            
            $transfer = $staffTransferTable->patchEntity($transfer, $staffData);
           

            if ($transfer->hasErrors()) {
                return $this->response
                    ->withType('application/json')
                    ->withStringBody(json_encode([
                        'success' => false,
                        'message' => 'Unable to upload file - Personal Recognition Document'
                    ]));
                    //throw new BadRequestException(json_encode($transfer->getErrors()));
            }

            if (!$staffTransferTable->save($transfer)) {
                return $this->response
                    ->withType('application/json')
                    ->withStringBody(json_encode([
                        'success' => false,
                        'message' => 'Unable to save staff transfer'
                    ]));
               // throw new BadRequestException('Unable to save staff transfer');
            }

            $postWorkingTable = $this->fetchTable('PostWorking');
            $workingPost = $postWorkingTable->get($data['app_id']);
            
            $postData = ['unaided_vaiyaktik_manyata' => true];

            $workingPost = $postWorkingTable->patchEntity($workingPost, $postData);
            $postWorkingTable->save($workingPost);

            $connection->commit();

           
            return $this->response
                ->withType('application/json')
                ->withStringBody(json_encode([
                    'success' => true,
                    'id' => $transfer->id,
                    'ff' =>  $fileName ,
                    'message' => 'Transfer details saved successfully'.$fileName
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

    public function updateSanchWorkingData()
    {       
        $this->request->allowMethod(['post', 'ajax']);
        $data = $this->request->getData();
        $schoolId = $data['school_id'];
        $errorMsg = '';
        $syncResult = $this->fetchSanchWorkingDetails($schoolId);
        $vacancyCount = is_array($syncResult) ? ($syncResult['vacancyCount'] ?? 0) : 0;
        $syncSucceeded = is_array($syncResult)
            ? !empty($syncResult['status'])
            : $syncResult == 1;
        $sanchDataStatus = is_array($syncResult)
            ? ($syncSucceeded ? 1 : ($syncResult['statusCode'] ?? -1))
            : $syncResult;

        if ($syncSucceeded) {
            $response = [
                'status' => 'success',
                'statusCode' => $sanchDataStatus,
                'vacancyCount' => $vacancyCount,
                'message' => "The Sanch Manayata record has been successfully synchronized from the Saral Portal to the Staff Portal for UDISE '{$schoolId}'. Vacancies found: {$vacancyCount}."
            ];
           
        } else {
            $msg = 'There seems to be an issue. Please coordinate with the technical team for assistance.';
            if($sanchDataStatus == -101){
                if(empty($errorMsg)){
                    $msg = 'There was an issue while fetching data from Sanch Manayta. Please try again.';
                }else{
                    $msg = $errorMsg;
                }
                
            }else if($sanchDataStatus == -1){
                $msg = 'There was an issue while fetching data from Sanch Manayta. Please try again.';
            }else if($sanchDataStatus == -2){
                $msg = 'No record was found in the Sanch Manayta system for the provided School Code. Please verify the ID or contact the sanch technical team for further assistance.';
            }else if($sanchDataStatus == -3){
                $msg = 'There seems to be an issue. Please coordinate with the technical team for assistance.';
            }
            $response = [
                'status' => 'error',
                'statusCode' => $sanchDataStatus,
                'message' => $msg
            ];
        }

        /* $response = [
                'status' => 'success',
                'statusCode' => 200,
                'message' => "The Sanch Manayata record has been successfully synchronized from the Saral Portal to the Staff Portal for UDISE '{$schoolId}'."
            ];*/

        $this->set(compact('response'));
        $this->viewBuilder()->setOption('serialize', ['response']);
        $this->viewBuilder()->setClassName('Json');
    }


    public function fetchSanchWorkingDetails($schoolId)
    {
    
       
       $webUrl = Configure::read('WEB_SHALARTH_URL');
       $webKey = Configure::read('WEB_SHALARTH_KEY');

       $workingAPI = $webUrl . '/empinfo/brands/' . $schoolId;

        $http = new Client([
            'timeout' => 120,
            'connect_timeout' => 10.0,
        ]);

        $responseWorking = $http->get($workingAPI, [], [
                                            'headers' => [
                                                'X-API-KEY' => $webKey,
                                            ],
                                        ]);


        $bodyWorking = $responseWorking->getJson();

    
        $tableWorking = TableRegistry::getTableLocator()->get('DdoMaster', [
            'table' => 'ddo_master',
            'className' => \Cake\ORM\Table::class,
        ]);

        $connection = ConnectionManager::get('default');

    
        $dataWorking = $bodyWorking;

      
        return $connection->transactional(function () use ($tableWorking, $schoolId, $dataWorking) {
            $entities = [];

                $inserted = 0;
                $updated = 0;
                $failed = 0;
                $total = 0;
                $vacancyCount = 0;

                if (!is_array($dataWorking) || empty($dataWorking)) {
                    return [
                        'status'   => false,
                        'message'  => 'No DDO data found',
                        'total'    => 0,
                        'inserted' => 0,
                        'updated'  => 0,
                        'failed'   => 0,
                        'vacancyCount' => 0,
                    ];
                }
        
            foreach ($dataWorking as $row1) {  
                  $total++;
            $locId = $row1[0] ?? null;

                if (!$locId) {
                    $failed++;
                    continue;
                }

                // Check if the DDO record already exists in ddo_master
                $existingEntity = $tableWorking->find()
                    ->where(['loc_id' => $locId])
                    ->first();

                   /*
                    * If loc_id is unique per school, use:
                    *
                    * ->where([
                    *     'loc_id' => $locId,
                    *     'school_udise_code' => $schoolId
                    * ])
                    */
    
                   $data = [
                            'school_udise_code' => $schoolId,
                            'loc_id'            => $locId,
                            'ddo_code'          => $row1[1] ?? '',
                            'off_name'          => $row1[2] ?? '',
                            'state_code'        => $row1[3] ?? '',
                            'district_code'     => $row1[4] ?? '',
                            'taluka_code'       => $row1[5] ?? '',
                            'dice_code'         => $row1[6] ?? '',
                            'dise_prefix'       => $row1[7] ?? '',
                            'ddo_type'          => $row1[8] ?? '',
                            'created_date'      => $row1[9] ?? null,
                        ];
                if ($existingEntity) {

                // UPDATE
                $entity = $tableWorking->patchEntity(
                    $existingEntity,
                    $data
                );

                if ($tableWorking->save($entity, [
                    'checkRules' => false
                ])) {

                    $updated++;

                    // Fetch vacancy details
                   $vacancyCount += max(0, $this->fetchDDOVacancyWorkingDetails(
                        $schoolId,
                        $row1[1] ?? null
                    ));

                } else {

                    $failed++;

                    Log::error(
                        'Failed to update DDO: ' . ($row1[1] ?? 'Unknown')
                    );
                }

            } else {

                // INSERT
                $entity = $tableWorking->newEntity($data);

                if ($tableWorking->save($entity, [
                    'checkRules' => false
                ])) {

                    $inserted++;

                    // Fetch vacancy details
                    $vacancyCount += max(0, $this->fetchDDOVacancyWorkingDetails(
                        $schoolId,
                        $row1[1] ?? null
                    ));

                } else {

                    $failed++;

                    Log::error(
                        'Failed to insert DDO: ' . ($row1[1] ?? 'Unknown')
                    );
                }
            }
                    
            }

        
            return [
                'status'   => true,
                'message'  => 'DDO data processed successfully',
                'total'    => $total,
                'inserted' => $inserted,
                'updated'  => $updated,
                'failed'   => $failed,
                'vacancyCount' => $vacancyCount,
            ];
            

        });
    }


    public function fetchDDOVacancyWorkingDetails($schoolId,$ddo_code){

       
       $webUrl1 = Configure::read('WEB_SHALARTH_URL');
       $webKey1 = Configure::read('WEB_SHALARTH_KEY');

       $workingAPI = $webUrl1 . '/empinfo/getdata/app/non-teaching/' . $ddo_code;

        $http = new Client([
            'timeout' => 60.0,
            'connect_timeout' => 10.0,
        ]);

        $responseWorking = $http->get($workingAPI, [], [
                                            'headers' => [
                                                'X-API-KEY' => $webKey1,
                                            ],
                                        ]);
       
        $bodyWorking = $responseWorking->getJson();

        Log::debug('Request API Data: ' . print_r($bodyWorking, true));

        $tableWorking = TableRegistry::getTableLocator()->get('DdoVacantMaster', [
            'table' => 'ddo_vacant_master',
            'className' => \Cake\ORM\Table::class,
        ]);

        $connection = ConnectionManager::get('default');

        $dataWorking = is_array($bodyWorking) && array_key_exists('vacantPosts', $bodyWorking)
            ? $bodyWorking['vacantPosts']
            : $bodyWorking;

        $payScalesDetails = [
                        'librarian'             => 14000,
                        'Lab Attendant'         => 12000,
                        'junior clerk'          => 10000,
                        'Jr. Clerk'             => 10000,
                        'Sr. Clerk'             => 10000,
                        'Peon'                  => 8000,
                        'Liberian'              => 14000,
                    ];


        

        if (!is_array($dataWorking)) {
            Log::error('Invalid vacancy response for DDO: ' . $ddo_code);
            return -1;
        }

        foreach ($dataWorking as $rowIndex => $row) {
            if (!is_array($row)) {
                Log::error('Invalid vacancy row in response for DDO: ' . $ddo_code);
                unset($dataWorking[$rowIndex]);
                continue;
            }

            if (isset($row[0]) && is_array($row[0])) {
                $row = $row[0];
            }

            $postId = $row['POST_ID'] ?? $row['post_id'] ?? $row[0] ?? null;
            $postName = $row['POST_NAME'] ?? $row['post_name'] ?? $row[1] ?? '';
            if (is_array($postName)) {
                $postName = $postName['POST_NAME']
                    ?? $postName['post_name']
                    ?? $postName['postName']
                    ?? $postName['name']
                    ?? reset($postName);
            }

            if (!is_scalar($postId) || !is_string($postName)) {
                Log::error('Invalid vacancy post data in response for DDO: ' . $ddo_code);
                unset($dataWorking[$rowIndex]);
                continue;
            }

            $postId = filter_var($postId, FILTER_VALIDATE_INT);
            if ($postId === false || $postId < 1) {
                Log::error('Invalid integer vacancy post ID in response for DDO: ' . $ddo_code);
                unset($dataWorking[$rowIndex]);
                continue;
            }

            $normalizedPostName = strtolower($postName);
            if (
                str_starts_with($normalizedPostName, 'peon')
                || str_starts_with($normalizedPostName, 'sr. clerk')
            ) {
                unset($dataWorking[$rowIndex]);
                continue;
            }

            $payScale = null;
            foreach ($payScalesDetails as $postNamePrefix => $scale) {
                if (str_starts_with($postName, $postNamePrefix)) {
                    $payScale = $scale;
                    break;
                }
            }

            if ($payScale === null) {
                unset($dataWorking[$rowIndex]);
                continue;
            }

            $dataWorking[$rowIndex] = [$postId, $postName, $payScale];
        }

        $dataWorking = array_values($dataWorking);
        // debug removed — was halting execution before the save

        return $connection->transactional(function () use ($tableWorking, $schoolId, $ddo_code, $dataWorking) {
            $entities = [];
            $vacancyCount = 0;

            if (!isset($dataWorking[0])) {
                return -1;
            }
        
            foreach ($dataWorking as $row1) {   
                
                $postId = $row1[0] ?? null;

                if (!$postId) {
                    continue;
                }

                preg_match('/^(.*?)(\d+)$/', $row1[1], $matches);

                $designation = $matches[1] ?? '';
                $number = $matches[2] ?? '';

                // Check if the post_id already exists in ddo_vacant_master
                $existingEntity = $tableWorking->find()
                    ->where(['post_id' => $postId])
                    ->first();

                if ($existingEntity) {
                    // Update existing record
                    $entity = $tableWorking->patchEntity($existingEntity, [
                        'school_udise_code' => $schoolId,
                        'post_name'         => $designation,
                        'post_name_code'    => $number,
                        'ddo_code'          => $ddo_code,
                        'pay_scale'         => $row1[2] ?? null,
                    ]);
                } else {
                    // Create new record
                    $entity = $tableWorking->newEntity([
                        'school_udise_code' => $schoolId,
                        'post_id'           => $postId,
                        'post_name'         => $designation,
                        'post_name_code'    => $number,
                        'ddo_code'          => $ddo_code,
                        'pay_scale'         => $row1[2] ?? null,
                    ]);
                }

                 
                    
                if (!$tableWorking->save($entity, ['checkRules' => false])) {
                    Log::error('Failed to save vacant post entity for Post ID: ' . $postId);
                } else {
                    $vacancyCount++;
                }
                    
            }

        
            return $vacancyCount;
        });

    }


    public function schoolDdoPostData()
    {                
        $this->Authorization->skipAuthorization();
        $this->viewBuilder()->setLayout('recruit-sanstha');

        $schoolsTable = TableRegistry::getTableLocator()->get('Schools');

       
        $schools = $schoolsTable->find()->where(['sanstha_code' => $this->username])
            ->all();
       
        $totalSchools = $schools->count();
        // Schools with school_close = 'NO'
        $openSchools = $schools->filter(function ($school) {
            return $school->school_close === 'NO';
        })->count();
        $closeSchools = $totalSchools - $openSchools;

        $DDoVacantTable = TableRegistry::getTableLocator()->get('DdoVacantMaster', ['table' => 'ddo_vacant_master']);
        $blockCode = $this->username;
            
        $ddoVacantData = $ddoVacantTable->find()
        ->join([
            'Schools' => [
                'table' => 'schools',
                'type' => 'INNER',
                'conditions' => 'Schools.udise_code = DdoVacantMaster.school_udise_code'
            ]
        ])
        ->where(['Schools.sanstha_code' => $this->username])
        ->all(); // Changed from ->get() to ->all() to fetch full result set

        //echo "<pre>"; print_r($ddoVacantData); exit;


        $this->set('cluster_code', $this->username);
        $this->set('schools', $schools);
        
    }
     
    public function advertisementVacantPostList()
    {
        $this->Authorization->skipAuthorization();
        $this->viewBuilder()->setLayout('recruit-sanstha');

        $user = $this->request->getAttribute('identity');
       
        $sanstha_code = $user->Sanstha->code;
        $sanstha_name = $user->Sanstha->name;

        $postAdvertisementTable = TableRegistry::getTableLocator()->get('PostAdvertisement');

        $ng2g = $postAdvertisementTable->getAdvertisementListWithSansthaCode($sanstha_code);
        
        $PostAdvertisementVacanciesTable = TableRegistry::getTableLocator()->get('PostAdvertisementVacancies');
        $usedPostIds = $PostAdvertisementVacanciesTable->find()
                        ->select(['post_id'])
                        ->where(['post_id IS NOT' => null]);

        $ddovacantTable = TableRegistry::getTableLocator()->get('DdoVacantMaster');                   
        $ddovacant = $ddovacantTable->getAvailableVacancies($usedPostIds, $sanstha_code);

//echo "<pre/>";print_r($ddovacant);exit;

        $vacanciesBySchoolLevel = [
                    'secondary' => [],
                    'higher_secondary' => [],
                ];

                foreach ($ddovacant as $vacant) {
                    $prefix = strtoupper(trim((string)($vacant->prefix ?? '')));
                    $schoolLevel = [
                        'S' => 'secondary',
                        'HS' => 'higher_secondary',
                    ][$prefix] ?? null;

                    if ($schoolLevel === null) {
                        continue;
                    }

                    $vacanciesBySchoolLevel[$schoolLevel][] = $vacant;
                }

                $schoolLevelLabels = [
                    'secondary' => 'माध्यमिक शाळा',
                    'higher_secondary' => 'उच्च माध्यमिक शाळा',
                ];

//echo "<pre/>";print_r($vacanciesBySchoolLevel);exit;
        $this->set('ng2g', $ng2g);
        $this->set('ddovacant', $ddovacant); 
        $this->set('vacanciesBySchoolLevel', $vacanciesBySchoolLevel); 
        $this->set('schoolLevelLabels', $schoolLevelLabels); 

    }
    public function advertisementList()
    {
      
        $mnp_npTable = TableRegistry::getTableLocator()->get('MnpNps');
        $mnp_nps = $mnp_npTable->find()->all();
        $districtTable = TableRegistry::getTableLocator()->get('Districts');
        $districts = $districtTable->find()->all();
        $regionTable = TableRegistry::getTableLocator()->get('Regions');
        $regions = $regionTable->find()->all();
       
        $this->Authorization->skipAuthorization();
        $this->viewBuilder()->setLayout('recruit-sanstha');

        $user = $this->request->getAttribute('identity');
        $fullName = $this->request->getAttribute('identity')?->get('full_name');
        $mobileNumber = $this->request->getAttribute('identity')?->get('mobile');
        $minority_sanstha = $user->Sanstha->minority_sanstha;
        $sanstha_minority_name = $user->Sanstha->sanstha_minority_name;
        $sanstha_code = $user->Sanstha->code;
        $sanstha_name = $user->Sanstha->name;

        $schoolsTable = TableRegistry::getTableLocator()->get('Schools');

        $schools = $schoolsTable->find()->where(['sanstha_code' => $this->username])
            ->all();

        $casteCategoriesTable = TableRegistry::getTableLocator()->get('CasteCategories');
        $casteCategoriesDetails = $casteCategoriesTable->find()->all();
        $casteCategoriesArray = $casteCategoriesTable
            ->find()
            ->select([
                'code' => 'MIN(code)',
                'category_name',
            ])
            ->groupBy(['category_name'])
            ->orderBy(['code' => 'ASC'])
            ->all()
            ->toArray();

        
        $horizontalCategoriesTable = TableRegistry::getTableLocator()->get('HorizontalCategories');
        $horizontalCategoriesDetails = $horizontalCategoriesTable->find()->all();
 
        $acYear = ["2025-26","2026-27"];
        $postWorkingTable = $this->fetchTable('PostWorking');

        $postAdvertisementTable = TableRegistry::getTableLocator()->get('PostAdvertisement');

        $ng2g = $postAdvertisementTable->getAdvertisementListWithSansthaCode($sanstha_code);
                
        $PostAdvertisementVacanciesTable = TableRegistry::getTableLocator()->get('PostAdvertisementVacancies');
        $usedPostIds = $PostAdvertisementVacanciesTable->find()
                        ->select(['post_id'])
                        ->where(['post_id IS NOT' => null]);

        $ddovacantTable = TableRegistry::getTableLocator()->get('DdoVacantMaster');                   
        $ddovacant = $ddovacantTable->getAvailableVacancies($usedPostIds, $sanstha_code);

        $ddovacant = $ddovacant->toArray();
       
        $schoolLevelLabels = [
            'S' => 'माध्यमिक शाळा',
            'HS' => 'उच्च माध्यमिक शाळा',
        ];

        $allVacancies = [
            'S' => [],
            'HS' => [],
        ];

        foreach ($ddovacant as $vacant) {
            $prefix = strtoupper(trim((string)($vacant->prefix ?? '')));

            if (!isset($allVacancies[$prefix])) {
                continue;
            }

            $allVacancies[$prefix][] = $vacant;
        }

        $approvedLogDocuments = [];
         $rejectLogDocuments = [];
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
        }

        $staffData = [];
        $staffData['fullName'] = $fullName;
        $staffData['mobileNumber'] = $mobileNumber;

        $this->set('ddovacant', $ddovacant);               
        $this->set('ng2g', $ng2g);
        $this->set('schools', $schools);
        $this->set('casteCategories', $casteCategoriesDetails); 
        $this->set('horizontalCategories', $horizontalCategoriesDetails);  
        $this->set('mnp_nps', $mnp_nps);
        $this->set('districts', $districts);
        $this->set('regions', $regions);
        $this->set('minority_sanstha', $minority_sanstha);
        $this->set('sanstha_minority_name', $sanstha_minority_name);
        $this->set('sanstha_name', $sanstha_name);
        $this->set('sanstha_code', $sanstha_code);
        $this->set('staff', $staffData);
        $this->set('approvedLogDocuments', $approvedLogDocuments);
        $this->set('rejectLogDocuments', $rejectLogDocuments);
        $this->set(compact('casteCategoriesArray','allVacancies','schoolLevelLabels','acYear'));


    }


     public function advertisementVacancyAjax()
    {
        $this->request->allowMethod(['post', 'ajax']);
        $data = $this->request->getData();
        $identity = $this->request->getAttribute('identity');
        $isMinoritySanstha = in_array((string)$identity->Sanstha->minority_sanstha, ['2', '3'], true);
        $post_advertisement_id = $data['post_id'];
        $PostAdvertisementTable = $this->fetchTable('PostAdvertisement');


       $ng2g = $PostAdvertisementTable->find()
                    ->select([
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
                        'PostAdvertisement.court_order',
                        'PostAdvertisement.court_order_petition_number',
                        'PostAdvertisement.court_order_date',
                        'PostAdvertisement.court_order_file',
                     ])  
                   ->where(['id' => $post_advertisement_id])
                   ->first();

       $approvalLetterUrl = null;
       if ($ng2g && !empty($ng2g->approval_letter)) {
           $storage = new EsdlStorageService();
           $approvalLetterUrl = $storage->signedUrl($ng2g->approval_letter);
       }

       $resolutionfile = null;
         if ($ng2g && !empty($ng2g->resolutionfile)) {
              $storage = new EsdlStorageService();
              $resolutionfile = $storage->signedUrl($ng2g->resolutionfile);    
        }

        $courtOrderFile = null;
         if ($ng2g && !empty($ng2g->court_order_file)) {
              $storage = new EsdlStorageService();
              $courtOrderFile = $storage->signedUrl($ng2g->court_order_file);    
        }

        $sanctionsDate = $ng2g?->sanctions_date;
        $formattedSanctionsDate = '';
        if ($sanctionsDate) {
            $formattedSanctionsDate = $sanctionsDate->format('d-m-Y');
        } elseif (is_string($sanctionsDate)) {
            $parsedSanctionsDate = \DateTimeImmutable::createFromFormat('!Y-m-d', $sanctionsDate);
            if (
                $parsedSanctionsDate !== false &&
                $parsedSanctionsDate->format('Y-m-d') === $sanctionsDate
            ) {
                $formattedSanctionsDate = $parsedSanctionsDate->format('d-m-Y');
            }
        }

         $courtorderDate = $ng2g?->court_order_date;
$formattedCourtorderDate = '';

if ($courtorderDate) {
    $formattedCourtorderDate = $courtorderDate->format('d-m-Y');

} elseif (is_string($courtorderDate) && !empty($courtorderDate)) {

    try {
        $parsedCourtorderDate = new \DateTimeImmutable($courtorderDate);
        $formattedCourtorderDate = $parsedCourtorderDate->format('d-m-Y');
    } catch (\Exception $e) {
        $formattedCourtorderDate = '';
    }
}

          $resolutionDiv = '';
          if (!$isMinoritySanstha) {
              $resolutionDiv = ' <div class="pdf-field">
                        <h3 class="section-title">Roster</h3>
                        <div class="row mt-1">
                            <div class="col-md-3 mt-2">
                                <label for="advApprovelFile" class="form-label english-label">
                                    रोस्टर
                                </label>                                
                            </div>    
                            <div class="col-md-3" id="">
                                '.$this->getdocumentFileALink($resolutionfile).'
                            </div>      
                        </div>   
                        <div class="row mt-1">
                            <div class="col-md-3 mt-2">
                                <label for="advsanctions_date" class="form-label english-label">
                                      मंजुरीची तारीख
                                </label>                                
                            </div>    
                            <div class="col-md-3" id="">
                                '.$formattedSanctionsDate.'
                            </div>      
                        </div>   
                        <div class="row mt-1">
                            <div class="col-md-3 mt-2">
                                <label for="advoutward_number" class="form-label english-label">
                                    जावक क्रमांक
                                </label>                                
                            </div>    
                            <div class="col-md-3" id="">
                               '.$ng2g->outward_number.'
                            </div>      
                        </div>                    
                        <hr/>                        
                    </div> ';
          }

        $courtOrderDiv = '';
        if ($ng2g && !empty($ng2g->court_order)) {
            $courtOrderDiv = ' <div class="pdf-field">
                        <h3 class="section-title">अदालती आदेश</h3>
                        <div class="row mt-1">
                            <div class="col-md-3 mt-2">
                                <label for="advCourtOrderFile" class="form-label english-label">
                                    अदालती आदेश
                                </label>                                
                            </div>    
                            <div class="col-md-3" id="">
                                '.$this->getdocumentFileALink($courtOrderFile).'
                            </div>      
                        </div>   
                        <div class="row mt-1">
                            <div class="col-md-3 mt-2">
                                <label for="advCourtOrderPetitionNumber" class="form-label english-label">
                                    याचिका क्रमांक
                                </label>                                
                            </div>    
                            <div class="col-md-3" id="">
                               '.$ng2g->court_order_petition_number.'
                            </div>      
                        </div>   
                        <div class="row mt-1">
                            <div class="col-md-3 mt-2">
                                <label for="advCourtOrderDate" class="form-label english-label">
                                    आदेशाची तारीख
                                </label>                                
                            </div>    
                            <div class="col-md-3" id="">
                               '.$formattedCourtorderDate.'
                            </div>      
                        </div>                    
                        <hr/>                        
                    </div> ';
        }            

         $period2324file = null;
         if ($ng2g && !empty($ng2g->period2324_file)) {
              $storage = new EsdlStorageService();
              $period2324file = $storage->signedUrl($ng2g->period2324_file);    
        }
         $periodfile = null;
         if ($ng2g && !empty($ng2g->period_file)) {
              $storage = new EsdlStorageService();
              $periodfile = $storage->signedUrl($ng2g->period_file);    
        }

        $cadetailsfile = null;
         if ($ng2g && !empty($ng2g->cadetails_file)) {
              $storage = new EsdlStorageService();
              $cadetailsfile = $storage->signedUrl($ng2g->cadetails_file);    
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

       $smDetails = [];
       if ($ng2g && !empty($ng2g->sm_details)) {
           $storedSmDetails = json_decode($ng2g->sm_details, true);
           if (is_array($storedSmDetails)) {
               $storage = new EsdlStorageService();
               foreach ($storedSmDetails as $udiseCode => $details) {
                   if (!is_array($details)) {
                       continue;
                   }

                   $smDetails[(string)$udiseCode] = [
                       'smdetails' => (string)($details['smdetails'] ?? ''),
                       'fileUrl' => !empty($details['file'])
                           ? $storage->signedUrl($details['file'])
                           : null,
                   ];
               }
           }
       }
       
        $PostAdvertisementVacanciesTable = $this->fetchTable('PostAdvertisementVacancies');

       $vancancyData = $PostAdvertisementVacanciesTable->find()
                    ->select([
                        'PostAdvertisementVacancies.school_udise_code',
                        'PostAdvertisementVacancies.school_name',
                        'PostAdvertisementVacancies.post_code',
                        'PostAdvertisementVacancies.post_name',
                        'PostAdvertisementVacancies.category',
                        'PostAdvertisementVacancies.grand',
                        'PostAdvertisementVacancies.grand_text',
                        'PostAdvertisementVacancies.vacant_reason'
                     ])  
                     ->where([
                        'PostAdvertisementVacancies.post_advertisement_id' => $post_advertisement_id,
                    ]) 
                    ->all();

         $binduNamavali = $this->fetchTable('NtrBinduNamavali')->find()
            ->select(['category', 'sanctioned', 'working', 'vacant'])
            ->where(['application_id' => $post_advertisement_id])
            ->order(['id' => 'ASC'])
            ->all()
            ->toArray();

         $html = '';   
         $i = 1;
         foreach($vancancyData as $dataVal){
            $categoryCell = $isMinoritySanstha
                ? ''
                : '<td>'.$dataVal['category'].'</td>';
            $html .= ' <tr> <td>'.$i.'</td>
                                <td>'.$dataVal['school_name'].'</td>
                                <td>'.$dataVal['school_udise_code'].' </td>                                    
                                <td>'.$dataVal['post_name'].'</td>
                                '.$categoryCell.'
                                <td>'.$dataVal['vacant_reason'].'</td>
                                <td>'.$dataVal['grand_text'].'</td>                              
                            </tr>';
             $i++;               
         }    

         $periodDiv = '<h6>आपले सदस्य पद सन २०२३-२४ च्या संयमान्यतेनुसार आहे किंवा त्यापूर्वीचे पायाभूत आहे.</h6>';
         if ($ng2g && !empty($ng2g->period)) {
            $periodDiv .= '<div class="col-md-6"> ' . h($ng2g->period==1 ? 'पायाभूत' : '') . '</div>';
        }
        if ($ng2g && !empty($ng2g->period2324)) {
            $periodDiv .= '<div class="col-md-6"> ' . h($ng2g->period2324==1 ? 'आकृतिबंधाच्या मर्यादित २०२३-२४ च्या नंतरचे असल्यास, संचालित शासन मान्यता घेतली आहे का : होय' : 'नाही') . '</div>';
        }
        if ($ng2g && !empty($periodfile)) {
            $periodDiv .= '<div class="col-md-6"><strong>पायाभूत दस्तऐवज:</strong> <a href="' . h($periodfile) . '" target="_blank">View Document</a></div>';
        }
        if ($ng2g && !empty($period2324file)) {
            $periodDiv .= '<div class="col-md-6"><strong>सन २०२३-२४ च्या नंतरचे दस्तऐवज:</strong> <a href="' . h($period2324file) . '" target="_blank">View Document</a></div>';
        }

        $cadetailsDiv = '<br/><h6>अनुकंपा माहिती</h6>';
        if ($ng2g && !empty($cadetailsfile)) {  
            $cadetailsDiv .= '<div class="col-md-6"><strong>अनुकंपा माहिती: ' . h($ng2g->cadetails==1 ? 'होय' : 'नाही') . '</strong> <br/><a href="' . h($cadetailsfile) . '" target="_blank">View Document</a></div>';
        }

        return $this->response
                ->withType('application/json')
                ->withStringBody(json_encode([
                    'success' => true,
                    'data' => [
                        'ng2g' => $ng2g,
                        'vancancyData' => $vancancyData,
                        'binduNamavali' => $binduNamavali,
                        'approvalLetterUrl' => $approvalLetterUrl,
                        'resolutionfile' => $resolutionfile,
                        'sanchManyataUrls' => $sanchManyataUrls,
                        'smDetails' => $smDetails,
                        'periodDivShow' => $periodDiv,
                        'cadetailsDivShow' => $cadetailsDiv,
                        'resolutionDivShow' => $resolutionDiv,
                        'courtOrderDiv' => $courtOrderDiv,
                    ],
                    'html'=> $html,
                    'message' => 'Application forwarded successfully'
                ]));


    }


    public function uploadAdvertisementDocument()
    {
        $this->request->allowMethod(['post']);

        $data = $this->request->getData();
        $file = $data['file'] ?? null;
        $documentType = (string)($data['document_type'] ?? '');
        $udiseCode = trim((string)($data['udise_code'] ?? ''));
        $clientUploadId = strtolower(trim((string)($data['client_upload_id'] ?? '')));
        $allowedTypes = [
            'advApprovelFile',
            'resolutionFile',
            'CADetailsFile',
            'periodFile',
            'period2324File',
            'sanch_manyata',
            'smDetailsFile',
            'courtOrderFile',
        ];
        $isSchoolDocument = in_array($documentType, ['sanch_manyata', 'smDetailsFile'], true);

        if (!in_array($documentType, $allowedTypes, true)) {
            return $this->advertisementJsonResponse(['success' => false, 'message' => 'Invalid document type.'], 400);
        }

        if (!preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[1-8][0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/', $clientUploadId)) {
            return $this->advertisementJsonResponse(['success' => false, 'message' => 'Invalid upload request.'], 400);
        }

        if (($isSchoolDocument && $udiseCode === '') || (!$isSchoolDocument && $udiseCode !== '')) {
            return $this->advertisementJsonResponse(['success' => false, 'message' => 'Invalid school document reference.'], 400);
        }

        if (!$file instanceof \Psr\Http\Message\UploadedFileInterface || $file->getError() !== UPLOAD_ERR_OK) {
            return $this->advertisementJsonResponse(['success' => false, 'message' => 'Unable to receive the PDF.'], 400);
        }

        $fileSize = (int)$file->getSize();
        if ($fileSize < 1 || $fileSize > 2 * 1024 * 1024) {
            return $this->advertisementJsonResponse(['success' => false, 'message' => 'PDF must be between 1 byte and 2 MB.'], 400);
        }

        $tmpPath = (string)$file->getStream()->getMetadata('uri');
        $header = is_file($tmpPath) ? file_get_contents($tmpPath, false, null, 0, 1024) : false;
        $mimeType = is_file($tmpPath) ? (new \finfo(FILEINFO_MIME_TYPE))->file($tmpPath) : false;
        if ($header === false || strpos($header, '%PDF-') === false || $mimeType !== 'application/pdf') {
            return $this->advertisementJsonResponse(['success' => false, 'message' => 'The uploaded file is not a valid PDF.'], 400);
        }

        $contentSha256 = hash_file('sha256', $tmpPath);
        $identity = $this->request->getAttribute('identity');
        $sansthaCode = (string)$identity->Sanstha->code;

        if ($isSchoolDocument) {
            $school = $this->fetchTable('Schools')->find()
                ->select(['udise_code'])
                ->where([
                    'udise_code' => $udiseCode,
                    'sanstha_code' => $sansthaCode,
                ])
                ->first();

            if (!$school) {
                return $this->advertisementJsonResponse(['success' => false, 'message' => 'School does not belong to this Sanstha.'], 403);
            }
            $udiseCode = trim((string)$school->udise_code);
        } else {
            $udiseCode = null;
        }

        $uploadTokensTable = $this->fetchTable('PostAdvertisementUploadTokens');
        $existingUpload = $uploadTokensTable->find()
            ->where([
                'user_id' => (string)$this->user_id,
                'sanstha_code' => $sansthaCode,
                'client_upload_id' => $clientUploadId,
            ])
            ->first();

        if ($existingUpload) {
            if (
                $existingUpload->document_type !== $documentType ||
                $existingUpload->udise_code !== $udiseCode ||
                $existingUpload->file_size !== $fileSize ||
                !hash_equals((string)$existingUpload->content_sha256, $contentSha256)
            ) {
                return $this->advertisementJsonResponse(['success' => false, 'message' => 'This upload request ID was already used for a different file.'], 409);
            }

            if ($existingUpload->status === 'uploaded' && $existingUpload->expires_at > FrozenTime::now()) {
                return $this->advertisementJsonResponse([
                    'success' => true,
                    'upload_token' => $existingUpload->token,
                    'document_type' => $documentType,
                    'udise_code' => $udiseCode,
                ]);
            }

            return $this->advertisementJsonResponse(['success' => false, 'message' => 'This upload has expired or was already used. Please select the file again.'], 409);
        }

        $token = bin2hex(random_bytes(32));
        $renamedFile = new UploadedFile(
            $tmpPath,
            $fileSize,
            UPLOAD_ERR_OK,
            $token . '.pdf',
            'application/pdf'
        );
        $config = Configure::read('ESDL');
        $bucketPath = $config['mode'] . '/staff/post_advertisement';
        $this->request->getSession()->close();
        $storage = new EsdlStorageService();

        try {
            $storageKey = $storage->upload($renamedFile, $bucketPath);
            $uploadEntity = $uploadTokensTable->newEntity([
                'token' => $token,
                'client_upload_id' => $clientUploadId,
                'user_id' => (string)$this->user_id,
                'sanstha_code' => $sansthaCode,
                'document_type' => $documentType,
                'udise_code' => $udiseCode,
                'storage_key' => $storageKey,
                'file_size' => $fileSize,
                'content_sha256' => $contentSha256,
                'status' => 'uploaded',
                'created_at' => FrozenTime::now(),
                'expires_at' => FrozenTime::now()->addHours(24),
            ]);

            if (!$uploadTokensTable->save($uploadEntity)) {
                $storage->delete($storageKey);
                return $this->advertisementJsonResponse(['success' => false, 'message' => 'Unable to register uploaded PDF. Please retry.'], 500);
            }
        } catch (\Throwable $exception) {
            if (isset($storageKey)) {
                try {
                    $storage->delete($storageKey);
                } catch (\Throwable $cleanupException) {
                   Log::error('Unable to remove unregistered advertisement PDF: ' . $cleanupException->getMessage());
                }
            }

            $existingUpload = $uploadTokensTable->find()
                ->where([
                    'user_id' => (string)$this->user_id,
                    'sanstha_code' => $sansthaCode,
                    'client_upload_id' => $clientUploadId,
                ])
                ->first();

            if (
                $existingUpload &&
                $existingUpload->status === 'uploaded' &&
                $existingUpload->file_size === $fileSize &&
                hash_equals((string)$existingUpload->content_sha256, $contentSha256)
            ) {
                return $this->advertisementJsonResponse([
                    'success' => true,
                    'upload_token' => $existingUpload->token,
                    'document_type' => $documentType,
                    'udise_code' => $udiseCode,
                ]);
            }

            Log::error('Advertisement PDF upload failed: ' . $exception->getMessage());
            return $this->advertisementJsonResponse(['success' => false, 'message' => 'PDF upload failed. Please retry.'], 500);
        }

        return $this->advertisementJsonResponse([
            'success' => true,
            'upload_token' => $token,
            'document_type' => $documentType,
            'udise_code' => $udiseCode,
        ]);
    }

    public function processVacacyRequest()
    {
        return $this->submitAdvertisementApplication();
    }

    private function submitAdvertisementApplication()
    {
        $this->request->allowMethod(['post', 'ajax']);
        $data = $this->request->getData();

        Log::debug('Request Data: ' . print_r($data, true));
        $identity = $this->request->getAttribute('identity');
        $sansthaCode = (string)$identity->Sanstha->code;
        $sansthaName = (string)$identity->Sanstha->name;
        $isMinoritySanstha = in_array((int)$identity->Sanstha->minority_sanstha, [2, 3], true);
        $userId = (string)$this->user_id;
       
        $schoolLevelInput = $data['school_level'] ?? '';
        $schoolLevel = is_scalar($schoolLevelInput)
            ? $this->normalizeAdvertisementSchoolLevel((string)$schoolLevelInput)
            : null;
        Log::debug('School Level: ' . ($schoolLevel ?? 'invalid'));
        $submissionKey = strtolower(trim((string)($data['submission_key'] ?? '')));
        $postAdvertisementId = trim((string)($data['post_advertisement_id'] ?? ''));
        $binduNamavaliInput = $data['bindu_namavali'] ?? null;
        $vacancies = $data['vacancies'] ?? null;
        $uploadTokens = $data['upload_tokens'] ?? null;
        $sanctions_date = $data['sanctions_date'] ?? null;
        $outward_number = $data['outward_number'] ?? null;

        if (!$isMinoritySanstha) {
        if (
            !is_string($sanctions_date) ||
            !preg_match('/^\d{4}-\d{2}-\d{2}$/D', $sanctions_date) ||
            !checkdate(
                (int)substr($sanctions_date, 5, 2),
                (int)substr($sanctions_date, 8, 2),
                (int)substr($sanctions_date, 0, 4)
            ) ||
            !is_string($outward_number) ||
            trim($outward_number) === ''
        ) {
            return $this->advertisementJsonResponse(['success' => false, 'message' => 'Enter a valid sanctions date and outward number.'], 400);
        }
        }
         

        if ($postAdvertisementId === '') {
            return $this->advertisementJsonResponse(['success' => false, 'message' => 'Advertisement ID is required'], 400);
        }
        if ($schoolLevel === null) {
            return $this->advertisementJsonResponse(['success' => false, 'message' => 'Select a valid school level.'], 400);
        }
        if (!preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[1-8][0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/', $submissionKey)) {
            return $this->advertisementJsonResponse(['success' => false, 'message' => 'Invalid submission key. Refresh and try again.'], 400);
        }
        if (!is_array($vacancies) || !$vacancies) {
            return $this->advertisementJsonResponse(['success' => false, 'message' => 'Please select at least one vacancy'], 400);
        }
        if (!$isMinoritySanstha && (!is_array($binduNamavaliInput) || !$binduNamavaliInput)) {
            return $this->advertisementJsonResponse(['success' => false, 'message' => 'Enter the Bindu Namavali before submitting.'], 400);
        }
        if (!is_array($uploadTokens)) {
            return $this->advertisementJsonResponse(['success' => false, 'message' => 'Upload the required PDFs before submitting.'], 400);
        }

        $binduNamavaliPayload = [];
        if (!$isMinoritySanstha) {
            $categoryIds = [];
            foreach ($binduNamavaliInput as $row) {
                if (!is_array($row)) {
                    return $this->advertisementJsonResponse(['success' => false, 'message' => 'Invalid Bindu Namavali data.'], 400);
                }

                $categoryId = filter_var($row['category_code'] ?? null, FILTER_VALIDATE_INT);
                $sanctioned = filter_var($row['sanctioned'] ?? null, FILTER_VALIDATE_INT);
                $working = filter_var($row['working'] ?? null, FILTER_VALIDATE_INT);
                $vacant = filter_var($row['vacant'] ?? null, FILTER_VALIDATE_INT);
                if (
                    !$categoryId ||
                    $sanctioned === false || $sanctioned < 0 ||
                    $working === false || $working < 0 ||
                    $vacant === false || $vacant < 0 ||
                    $working > $sanctioned ||
                    $vacant !== $sanctioned - $working ||
                    isset($categoryIds[$categoryId])
                ) {
                    return $this->advertisementJsonResponse(['success' => false, 'message' => 'Invalid Bindu Namavali counts.'], 400);
                }

                $categoryIds[$categoryId] = true;
                $binduNamavaliPayload[] = [
                    'category_code' => $categoryId,
                    'sanctioned' => $sanctioned,
                    'working' => $working,
                    'vacant' => $vacant,
                ];
            }

            Log::debug('Bindu Namavali Payload: ' . print_r($binduNamavaliPayload, true));
            Log::debug('Bindu Namavali Category IDs: ' . print_r(array_keys($categoryIds), true));
            $categoryNames = $this->fetchTable('CasteCategories')->find()
                ->select(['code', 'category_name'])
                ->where(['code IN' => array_keys($categoryIds)])
                ->all()
                ->combine('code', 'category_name')
                ->toArray();
            if (count($categoryNames) !== count($categoryIds)) {
                return $this->advertisementJsonResponse(['success' => false, 'message' => 'Invalid Bindu Namavali category.'], 400);
            }

            $seenCategoryNames = [];
            foreach ($binduNamavaliPayload as $index => $row) {
                $categoryName = (string)$categoryNames[$row['category_code']];
                if (isset($seenCategoryNames[$categoryName])) {
                    return $this->advertisementJsonResponse(['success' => false, 'message' => 'Invalid Bindu Namavali category.'], 400);
                }
                $seenCategoryNames[$categoryName] = true;
                $binduNamavaliPayload[$index]['category'] = $categoryName;
            }
            usort($binduNamavaliPayload, static fn(array $left, array $right): int => $left['category_code'] <=> $right['category_code']);
        }

        $categories = ['SC', 'ST', 'OBC', 'VJNT', 'EWS', 'GENERAL','SEBC'];
        $grandOptions = \App\Model\Table\PostAdvertisementVacanciesTable::GRAND_OPTIONS;
        $vacantReasonOptions = \App\Model\Table\PostAdvertisementVacanciesTable::VACANT_REASON_OPTIONS;
        $vacancyPayload = [];
        $vacancyIds = [];
        foreach ($vacancies as $vacancy) {
            if (!is_array($vacancy)) {
                return $this->advertisementJsonResponse(['success' => false, 'message' => 'Invalid vacancy selection.'], 400);
            }

            $vacancyId = filter_var($vacancy['vacancy_id'] ?? null, FILTER_VALIDATE_INT);
            $category = $vacancy['category'] ?? null;
            $grandInput = $vacancy['grand'] ?? null;
            $vacantReasonInput = $vacancy['vacant_reason'] ?? null;
            $categoryIsValid = $isMinoritySanstha
                ? ($category === '' || $category === null)
                : (is_string($category) && in_array($category, $categories, true));
            if (
                !$vacancyId ||
                !$categoryIsValid ||
                !is_scalar($grandInput) ||
                !array_key_exists((string)$grandInput, $grandOptions) ||
                !is_scalar($vacantReasonInput) ||
                !array_key_exists((string)$vacantReasonInput, $vacantReasonOptions) ||
                isset($vacancyIds[$vacancyId])
            ) {
                return $this->advertisementJsonResponse(['success' => false, 'message' => 'Invalid or duplicate vacancy selection.'], 400);
            }

            $vacancyIds[$vacancyId] = true;
            $vacancyPayload[] = [
                'vacancy_id' => (int)$vacancyId,
                'category' => $isMinoritySanstha ? '' : $category,
                'grand' => (int)$grandInput,
                'grand_text' => $grandOptions[(string)$grandInput],
                'vacant_reason' => $vacantReasonOptions[(string)$vacantReasonInput],
            ];
        }
        usort($vacancyPayload, static fn(array $left, array $right): int => $left['vacancy_id'] <=> $right['vacancy_id']);
        $vacancyIds = array_keys($vacancyIds);

        $ddoVacantMasterTable = $this->fetchTable('DdoVacantMaster');
        $ddoVacancies = $ddoVacantMasterTable->find()
            ->where(['id IN' => $vacancyIds])
            ->all()
            ->toArray();
        
        if (count($ddoVacancies) !== count($vacancyIds)) {
            return $this->advertisementJsonResponse(['success' => false, 'message' => 'One or more selected vacancies are no longer available.'], 409);
        }

        $udiseCodes = [];
        $ddoById = [];
        foreach ($ddoVacancies as $vacancy) {
            $udise = trim((string)$vacancy->school_udise_code);
            $udiseCodes[$udise] = true;
            $ddoById[(int)$vacancy->id] = $vacancy;
        }

        $schools = $this->fetchTable('Schools')->find()
            ->where([
                'udise_code IN' => array_keys($udiseCodes),
                'sanstha_code' => $sansthaCode,
            ])
            ->all()
            ->toArray();
        $schoolByUdise = [];
        foreach ($schools as $school) {
            $schoolByUdise[trim((string)$school->udise_code)] = $school;
        }

        $selectedUdiseCodes = [];
        foreach ($ddoById as $vacancy) {
            $udise = trim((string)$vacancy->school_udise_code);
            if (!isset($schoolByUdise[$udise])) {
                return $this->advertisementJsonResponse(['success' => false, 'message' => 'A selected vacancy does not belong to this Sanstha.'], 403);
            }
            $selectedUdiseCodes[$udise] = true;
        }

        $smDetailsChoices = $data['smdetails'] ?? null;
        if (!is_array($smDetailsChoices)) {
            return $this->advertisementJsonResponse(['success' => false, 'message' => 'Please select an answer for every selected school.'], 400);
        }
        foreach ($selectedUdiseCodes as $udise => $unused) {
            if (!isset($smDetailsChoices[$udise]) || !in_array((string)$smDetailsChoices[$udise], ['1', '2'], true)) {
                return $this->advertisementJsonResponse(['success' => false, 'message' => 'Please select an answer for every selected school.'], 400);
            }
        }
        foreach ($smDetailsChoices as $udise => $choice) {
            if (!isset($selectedUdiseCodes[(string)$udise]) || !in_array((string)$choice, ['1', '2'], true)) {
                return $this->advertisementJsonResponse(['success' => false, 'message' => 'Invalid संस्थेमध्ये शिक्षकेतर अतिरिक्त कर्मचारी selection'], 400);
            }
        }

        $period = (string)($data['period'] ?? '');
        $period2324 = (string)($data['period2324'] ?? '');
        $caDetails = (string)($data['cadetails'] ?? '');
        $courtOrder = (string)($data['courtOrder'] ?? '0') === '1' ? 1 : 0;
        $courtOrderPetitionNumber = null;
        $courtOrderDate = null;
        if ($courtOrder === 1) {
            $petitionNumber = trim((string)($data['courtOrderPetitionNumber'] ?? ''));
            $courtOrderPetitionNumber = $petitionNumber !== '' ? $petitionNumber : null;
            $courtOrderDateValue = trim((string)($data['courtOrderDate'] ?? ''));
            $courtOrderDate = $courtOrderDateValue !== '' ? $courtOrderDateValue : null;
        }

        if (!in_array($period, ['1', '2'], true) || !in_array($caDetails, ['1', '2'], true)) {
            return $this->advertisementJsonResponse(['success' => false, 'message' => 'Please complete the required application choices.'], 400);
        }
        if ($period === '2' && !in_array($period2324, ['1', '2'], true)) {
            return $this->advertisementJsonResponse(['success' => false, 'message' => 'Please select the 2023-24 approval answer.'], 400);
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
        foreach (array_keys($selectedUdiseCodes) as $udise) {
            $udise = (string)$udise;
            $expectedUploads['sanch_manyata:' . $udise] = ['document_type' => 'sanch_manyata', 'udise_code' => $udise];
            if ((string)$smDetailsChoices[$udise] === '2') {
                $expectedUploads['smDetailsFile:' . $udise] = ['document_type' => 'smDetailsFile', 'udise_code' => $udise];
            }
        }

        
        $flatTokens = [];
        foreach ($uploadTokens as $documentType => $value) {
            if (in_array($documentType, ['sanch_manyata', 'smDetailsFile'], true)) {
                if (!is_array($value)) {
                    return $this->advertisementJsonResponse(['success' => false, 'message' => 'Invalid school document tokens.'], 400);
                }
                foreach ($value as $udise => $token) {
                    $flatTokens[$documentType . ':' . trim((string)$udise)] = $token;
                }
            } elseif (in_array($documentType, ['advApprovelFile', 'resolutionFile', 'CADetailsFile', 'periodFile', 'period2324File','courtOrderFile'], true)) {
                $flatTokens[$documentType . ':'] = $value;
            } else {
                return $this->advertisementJsonResponse(['success' => false, 'message' => 'Invalid document token type.'], 400);
            }
        }

        if (count($flatTokens) !== count($expectedUploads)) {
            return $this->advertisementJsonResponse(['success' => false, 'message' => 'Upload all required PDFs before submitting.'], 400);
        }
         
        $tokenValues = [];
        foreach ($expectedUploads as $key => $expected) {
            $token = $flatTokens[$key] ?? null;
            if (!is_string($token) || !preg_match('/^[0-9a-f]{64}$/', $token)) {
                return $this->advertisementJsonResponse(['success' => false, 'message' => 'A required PDF upload is missing.'], 400);
            }
            $expectedUploads[$key]['token'] = $token;
            $tokenValues[] = $token;
        }

        
        Log::debug('School Level xyz12: ');

        if (count(array_unique($tokenValues)) !== count($tokenValues)) {
            return $this->advertisementJsonResponse(['success' => false, 'message' => 'The same PDF token cannot be used for multiple documents.'], 400);
        }

        $normalizedChoices = [];
        foreach ($smDetailsChoices as $udise => $choice) {
            $normalizedChoices[(string)$udise] = (string)$choice;
        }
        ksort($normalizedChoices);
        ksort($flatTokens);
        $canonicalPayload = [
            'post_advertisement_id' => $postAdvertisementId,
            'school_level' => $schoolLevel,
            'vacancies' => $vacancyPayload,
            'period' => $period,
            'period2324' => $period2324,
            'cadetails' => $caDetails,
            'sanctions_date' => $sanctions_date,
            'outward_number' => $outward_number,
            'minority_sanstha' => (string)($data['minority_sanstha'] ?? ''),
            'smdetails' => $normalizedChoices,
            'bindu_namavali' => $binduNamavaliPayload,
            'court_order' => $courtOrder,
            'court_order_petition_number' => $courtOrderPetitionNumber,
            'court_order_date' => $courtOrderDate,
            'upload_tokens' => $flatTokens,
        ];
        $fingerprint = hash('sha256', json_encode($canonicalPayload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));

        $postAdvertisementTable = TableRegistry::getTableLocator()->get('PostAdvertisement');
        $existingApplication = $postAdvertisementTable->find()
            ->where(['submission_key' => $submissionKey])
            ->first();
        if ($existingApplication) {
            return $this->existingAdvertisementSubmissionResponse($existingApplication, $userId, $sansthaCode, $fingerprint);
        }

        $uploadTokensTable = TableRegistry::getTableLocator()->get('PostAdvertisementUploadTokens');
        $connection = ConnectionManager::get('default');
        $createdAt = time();

        Log::debug('School Level abcd: ');

        try {
            $postAdvertisementId = $connection->transactional(function () use (
                $uploadTokensTable,
                $postAdvertisementTable,
                $expectedUploads,
                $tokenValues,
                $userId,
                $sansthaCode,
                $submissionKey,
                $fingerprint,
                $sansthaName,
                $schoolLevel,
                $vacancyPayload,
                $ddoById,
                $schoolByUdise,
                $selectedUdiseCodes,
                $smDetailsChoices,
                $period,
                $period2324,
                $caDetails,
                $createdAt,
                $sanctions_date,
                $outward_number,
                $courtOrder,
                $courtOrderPetitionNumber,
                $courtOrderDate,
                $binduNamavaliPayload
            ) {
                $tokenRows = $uploadTokensTable->find()
                    ->where(['token IN' => $tokenValues])
                    ->epilog('FOR UPDATE')
                    ->all()
                    ->toArray();
                if (count($tokenRows) !== count($expectedUploads)) {
                    throw new \DomainException('One or more PDF upload tokens are invalid or expired.');
                }

                $rowsByToken = [];
                foreach ($tokenRows as $tokenRow) {
                    $rowsByToken[(string)$tokenRow->token] = $tokenRow;
                }
                $fileKeys = [];
                foreach ($expectedUploads as $key => $expected) {
                    $row = $rowsByToken[$expected['token']] ?? null;
                    if (!$row) {
                        throw new \DomainException('One or more PDF upload tokens are invalid or expired.');
                    }
                    if ((string)$row->user_id !== $userId || (string)$row->sanstha_code !== $sansthaCode) {
                        throw new \DomainException('A PDF token does not belong to the logged-in Sanstha.');
                    }
                    if ($row->status !== 'uploaded' || $row->expires_at <= FrozenTime::now()) {
                        throw new \DomainException('A PDF upload token has expired or was already used.');
                    }
                    if ($row->document_type !== $expected['document_type'] || $row->udise_code !== $expected['udise_code']) {
                        throw new \DomainException('A PDF token is for a different document or school.');
                    }
                    $fileKeys[$key] = (string)$row->storage_key;
                }

                $sanchManyataFiles = [];
                $smDetails = [];
                foreach (array_keys($selectedUdiseCodes) as $udise) {
                    $udise = (string)$udise;
                    $sanchManyataFiles[$udise] = $fileKeys['sanch_manyata:' . $udise];
                    $smDetails[$udise] = [
                        'smdetails' => (string)$smDetailsChoices[$udise],
                        'file' => (string)$smDetailsChoices[$udise] === '2'
                            ? $fileKeys['smDetailsFile:' . $udise]
                            : null,
                    ];
                }

                $postData = [
                    'institution_code' => $sansthaCode,
                    'institution_name' => $sansthaName,
                    'status' => 'pending',
                    'created_by' => $userId,
                    'created_at' => date('Y-m-d H:i:s', $createdAt),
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
                    'sanch_manyata' => json_encode($sanchManyataFiles, JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR),
                    'sm_details' => json_encode($smDetails, JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR),
                    'submission_key' => $submissionKey,
                    'submission_fingerprint' => $fingerprint,
                    'sanctions_date' => $sanctions_date,
                    'outward_number' => $outward_number,
                   
                ];

              
                Log::debug('Post Data: ' . print_r($postData, true));

                $application = $postAdvertisementTable->newEntity($postData);
              

                if (!$postAdvertisementTable->save($application)) {
                    throw new \RuntimeException(
                        'Unable to save the advertisement application: ' . json_encode($application->getErrors())
                    );
                }else{
                     $savedRecord = $postAdvertisementTable->get($application->id);
                     $schoolLevelData = [
                                'is_primary' => $schoolLevel === 'primary' ? 1 : 0,
                                'secondary' => $schoolLevel === 'secondary' ? 1 : 0,
                                'higher_secondary' => $schoolLevel === 'higher_secondary' ? 1 : 0,
                                'sanctions_date' => $sanctions_date,
                                'outward_number' => $outward_number,
                                'court_order' => $courtOrder,
                                'court_order_petition_number' => $courtOrderPetitionNumber,
                                'court_order_date' => $courtOrderDate,
                                'court_order_file' => $courtOrder === 1 ? $fileKeys['courtOrderFile:'] : null,
                            ];
                          $postAdvertisementTable->updateAll(
                            $schoolLevelData,
                            ['id' => $savedRecord->id]
                        );
                }

                Log::debug('Post Data demo1: ' . print_r($postData, true));
                if ($binduNamavaliPayload !== []) {
                      Log::debug('Post Data demo2: ');
                    $binduNamavaliTable = $this->fetchTable('NtrBinduNamavali');
                    $now = FrozenTime::now();
                    foreach ($binduNamavaliPayload as $binduRow) {
                        $binduEntity = $binduNamavaliTable->newEntity([
                            'application_id' => $application->id,
                            'category' => $binduRow['category'],
                            'sanctioned' => $binduRow['sanctioned'],
                            'working' => $binduRow['working'],
                            'vacant' => $binduRow['vacant'],
                            'created_by' => $userId,
                            'updated_by' => $userId,
                            'created' => $now,
                            'modified' => $now,
                        ]);
                          Log::debug('Post Data demo6: ');
                        if (!$binduNamavaliTable->save($binduEntity)) {
                            throw new \RuntimeException(
                                'Unable to save Bindu Namavali: ' . json_encode($binduEntity->getErrors())
                            );
                        }
                          Log::debug('Post Data demo5: ');
                    }
                }
Log::debug('Post Data demo4: ');
               Log::debug('Post vacany Data: ' . print_r($vacancyPayload, true));

                $postAdvertisementVacanciesTable = $this->fetchTable('PostAdvertisementVacancies');
                foreach ($vacancyPayload as $vacancyInput) {
                    $vacancy = $ddoById[$vacancyInput['vacancy_id']];
                    $udise = trim((string)$vacancy->school_udise_code);
                    $school = $schoolByUdise[$udise];
                    $vacancyEntity = $postAdvertisementVacanciesTable->newEntity([
                        'post_advertisement_id' => $application->id,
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
                    if (!$postAdvertisementVacanciesTable->save($vacancyEntity)) {
                        throw new \RuntimeException('Unable to save an advertisement vacancy: ' . json_encode($vacancyEntity->getErrors()));
                    }

                   /* $savedRecordV = $postAdvertisementVacanciesTable->get($vacancyEntity->id);
                     $VacanyLevelData = [
                                 'grand' => $vacancyInput['grand'],
                                 'grand_text' => $vacancyInput['grand_text'],
                                'vacant_reason' => $vacancyInput['vacant_reason'],
                            ];
                          $postAdvertisementVacanciesTable->updateAll(
                            $VacanyLevelData,
                            ['id' => $savedRecordV->id]
                        );*/
                }

                if (!$this->createAdvertisementAudit(
                    (int)$application->id,
                    $this->user_id ? (int)$this->user_id : null,
                    'submitted',
                    null,
                    'pending',
                    'Advertisement application submitted',
                    1
                )) {
                    throw new \RuntimeException('Unable to save the advertisement audit entry.');
                }

 Log::debug('data sms Log');

                $dataSMSLog = [
                        'sms_template_id' => 1,
                        'text' => 'Your application has been approved.',
                        'sender' => 'SYSTEM',
                        'status' => '0',
                        'created_by' => $this->request->getAttribute('identity')?->getIdentifier(),
                        'application_id' => $application->id,
                        'institution_name' => $sansthaName,
                        'institution_code' => $sansthaCode,
                        'module_name' => 'advertisement',
                        'application_date'=> FrozenTime::now(),
                    ]; 

                $smsService = new SmsNotificationService();
                $result = $smsService->logSms($dataSMSLog);
                 Log::debug('data sms Log entry');
                 
                $this->sendSmsNotificationSave($application->id,$result['id'],'advertisement');
                
 Log::debug('data sms Log success');
                if ($result['success']) {
                        $smsLogId = $result['id'];
                    } else {
                        $this->log('SMS log failed: ' . $result['message'],'error');
                    }    

                $consumedCount = $uploadTokensTable->updateAll(
                    [
                        'status' => 'consumed',
                        'consumed_at' => FrozenTime::now(),
                        'post_advertisement_id' => (string)$application->id,
                    ],
                    ['token IN' => $tokenValues, 'status' => 'uploaded']
                );
                if ($consumedCount !== count($tokenValues)) {
                    throw new \DomainException('A PDF token was consumed by another submission. Please retry.');
                }

                return (int)$application->id;
            });
        } catch (\Throwable $exception) {
            $existingApplication = $postAdvertisementTable->find()
                ->where(['submission_key' => $submissionKey])
                ->first();
            if ($existingApplication) {
                return $this->existingAdvertisementSubmissionResponse($existingApplication, $userId, $sansthaCode, $fingerprint);
            }
            if ($exception instanceof \DomainException) {
                $message = $exception->getMessage();
                $response = ['success' => false, 'message' => $message];
                if (in_array($message, [
                    'One or more PDF upload tokens are invalid or expired.',
                    'A PDF upload token has expired or was already used.',
                    'A PDF token does not belong to the logged-in Sanstha.',
                    'A PDF token is for a different document or school.',
                    'A PDF token was consumed by another submission. Please retry.',
                ], true)) {
                    $response['code'] = 'UPLOAD_TOKENS_STALE';
                }

                return $this->advertisementJsonResponse($response, 409);
            }

            Log::error('Advertisement application transaction failed: ' . $exception->getMessage());
            return $this->advertisementJsonResponse(['success' => false, 'message' => 'Unable to submit application. Please retry.'], 500);
        }

        return $this->advertisementJsonResponse([
            'success' => true,
            'message' => 'Application forwarded successfully',
        ]);
    }

    private function existingAdvertisementSubmissionResponse($application, string $userId, string $sansthaCode, string $fingerprint): Response
    {
        if (
            (string)$application->created_by !== $userId ||
            (string)$application->institution_code !== $sansthaCode ||
            !hash_equals(trim((string)$application->submission_fingerprint), $fingerprint)
        ) {
            return $this->advertisementJsonResponse(['success' => false, 'message' => 'This submission key was already used for a different application.'], 409);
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

    private function validateOriginalCategoryAge(array $data, string $appointmentDate): ?string
    {
        $dob = $data['dob_date'] ?? null;
        $categoryCode = (string)($data['originalCategory'] ?? '');

        if (!is_string($dob) || preg_match('/^\d{4}-\d{2}-\d{2}$/D', $dob) !== 1) {
            return 'Enter a valid date of birth.';
        }

        $categoryName = '';
        if ($categoryCode !== '') {
            $category = $this->fetchTable('CasteCategories')->find()
                ->select(['category_name'])
                ->where(['code' => (int)$categoryCode])
                ->first();
            $categoryName = $category ? (string)$category->category_name : '';
        }

        $categoryNameLower = mb_strtolower($categoryName, 'UTF-8');
        $isReservedSpecialCategory =
            str_contains($categoryNameLower, 'scheduled caste') ||
            str_contains($categoryNameLower, 'अनुसूचित जाती') ||
            str_contains($categoryNameLower, 'scheduled tribe') ||
            str_contains($categoryNameLower, 'अनुसूचित जमात') ||
            preg_match('/(^|[^a-z])(sc|st|nt)([^a-z]|$)/i', $categoryNameLower) === 1 ||
            str_contains($categoryNameLower, 'nomadic') ||
            str_contains($categoryNameLower, 'vimukta') ||
            str_contains($categoryNameLower, 'विमुक्त') ||
            str_contains($categoryNameLower, 'भटक्या');

        $maximumAge = $isReservedSpecialCategory ? 43 : 38;
        $referenceDate = new \DateTimeImmutable($appointmentDate);
        $birthDate = new \DateTimeImmutable($dob);
        $oldestAllowed = $referenceDate->modify("-{$maximumAge} years");
        $youngestAllowed = $referenceDate->modify('-18 years');

        if ($birthDate < $oldestAllowed || $birthDate > $youngestAllowed) {
            return "The age must be between 18 and {$maximumAge} years on the appointment date.";
        }

        return null;
    }

    private function getApprovedAdvertisementApprovalDocument(int $staffId): string
    {
        $approvalLog = $this->fetchTable('PostAdvertisementAuditLogs')->find()
            ->select(['PostAdvertisementAuditLogs.stage_doc'])
            ->innerJoin(
                ['PostAdvertisement' => 'post_advertisement'],
                '"PostAdvertisement"."id" = "PostAdvertisementAuditLogs"."post_advertisement_id"'
            )
            ->innerJoin(
                ['PostAdvertisementVacancies' => 'post_advertisement_vacancies'],
                '"PostAdvertisementVacancies"."post_advertisement_id" = "PostAdvertisement"."id"'
            )
            ->where([
                'PostAdvertisementVacancies.id' => $staffId,
                'PostAdvertisement.status' => 'approved',
                'PostAdvertisement.institution_code' => $this->username,
                'PostAdvertisementAuditLogs.new_status' => 'approved',
                'PostAdvertisementAuditLogs.stage_doc IS NOT' => null,
            ])
            ->order([
                'PostAdvertisementAuditLogs.created_at' => 'DESC',
                'PostAdvertisementAuditLogs.id' => 'DESC',
            ])
            ->first();

        $stageDoc = trim((string)($approvalLog->stage_doc ?? ''));
        if ($stageDoc !== '') {
            return $stageDoc;
        }

        $advertisement = $this->fetchTable('PostAdvertisementVacancies')->find()
            ->select(['approval_letter' => 'PostAdvertisement.approval_letter'])
            ->innerJoin(
                ['PostAdvertisement' => 'post_advertisement'],
                '"PostAdvertisement"."id" = "PostAdvertisementVacancies"."post_advertisement_id"'
            )
            ->where([
                'PostAdvertisementVacancies.id' => $staffId,
                'PostAdvertisement.status' => 'approved',
                'PostAdvertisement.institution_code' => $this->username,
            ])
            ->first();

        $approvalLetter = trim((string)($advertisement->approval_letter ?? ''));
        if ($approvalLetter === '') {
            throw new \RuntimeException('The approved advertisement approval document could not be found.');
        }

        return $approvalLetter;
    }

    public function import()
    {
        // Start execution timer
        $startTime = microtime(true);

        // 1. Disable the CakePHP template rendering engine
        /*
         "total_rows_processed": 17925,
        "records_inserted": 0,
        "records_updated": 3,
        "execution_time": "18.9613 seconds"

         "total_rows_processed": 17925,
         "records_inserted": 1699,
         "records_updated": 16226
         */
  
        $this->disableAutoRender();
        
        // 2. Set response type to JSON for API-style feedback
        $this->response = $this->response->withType('application/json');

        //$csvFilePath = WWW_ROOT . 'files' . DS . 'sanstha_data.csv';
         $csvFilePath = WWW_ROOT . 'files' . DS . 'VerifiedSansthaList21082026.csv'; 
 

        if (!file_exists($csvFilePath) || !($handle = fopen($csvFilePath, 'r'))) {
            $this->response = $this->response->withStatus(400);
            echo json_encode(['status' => 'error', 'message' => 'Cannot open CSV file at ' . $csvFilePath]);
            return;
        }
        
        // 4. Extract headers with quote enclosure support
        $headers = fgetcsv($handle, 1000, ",", '"');

        $connection = ConnectionManager::get('default');
        $sansthaTable = $this->fetchTable('Sansthas');
        
        // SAFETY CHECK: Ensure 'sanstha_code' column exists in the CSV header
        if (!in_array('sanstha_code', $headers)) {
            fclose($handle);
            $this->response = $this->response->withStatus(400);
            echo json_encode(['status' => 'error', 'message' => 'CSV file must contain a "sanstha_code" column header.']);
            return;
        }

        // Map CSV headers to Database fields
        $headerMap = [
            'sanstha_code'          => 'code',
            'sanstha_name'          => 'name',
            'minority_sanstha'      => 'minority_sanstha',
            'sanstha_minority_name' => 'sanstha_minority_name',
            'distcd'                => 'district_code',
            'distname'              => 'district_name',
            'mobile'                => 'mobile'
        ];

        // COUNTER TRACKING VARIABLES
        $insertedCount = 0;
        $updatedCount = 0;
        $processedRows = 0;

        $connection->begin();

        try {
            while (($row = fgetcsv($handle, 1000, ",", '"')) !== false) {
                // Skip trailing empty lines
                if (empty($row) || $row === [null]) {
                    continue;
                }

                $processedRows++;

                // Handle accidental column count mismatches safely
                $headerCount = count($headers);
                $rowCountElements = count($row);

                if ($rowCountElements < $headerCount) {
                    $row = array_pad($row, $headerCount, null);
                } elseif ($rowCountElements > $headerCount) {
                    $row = array_slice($row, 0, $headerCount);
                }

                $csvData = array_combine($headers, $row);
                
                // Map data
                $dbData = [];
                foreach ($csvData as $csvKey => $value) {
                    if (isset($headerMap[$csvKey])) {
                        $dbData[$headerMap[$csvKey]] = ($value !== null) ? trim($value) : null;
                    }
                }

                if (empty($dbData['code'])) {
                    continue;
                }

                // Check if record exists
                $existingRecord = $sansthaTable->find()
                    ->where(['code' => $dbData['code']])
                    ->first();

                if ($existingRecord) {
                    // UPDATE branch
                    $entity = $sansthaTable->patchEntity($existingRecord, $dbData);
                    $isNew = false;
                } else {
                    // INSERT branch
                    $entity = $sansthaTable->newEntity($dbData);
                    $isNew = true;
                }

                if ($entity->getErrors()) {
                    throw new \Exception("Row {$processedRows} validation failed: " . json_encode($entity->getErrors()));
                }

                // Track if fields actually modified during update tracking
                $isDirty = $entity->isDirty();

                // Attempt Database Save
                if ($sansthaTable->save($entity)) {
                    if ($isNew) {
                        $insertedCount++;
                    } elseif ($isDirty) {
                        // Only count as updated if values actually changed in the DB
                        $updatedCount++;
                    }
                }

                // Batch commits
                if ($processedRows % 1000 === 0) {
                    $connection->commit();
                    $connection->begin();
                }
            }

            $connection->commit();
            fclose($handle);

            // Calculate total execution time
            $endTime = microtime(true);
            $executionTime = round($endTime - $startTime, 4);

            // 5. Output response with specific counters and timing data
            $this->response = $this->response->withStatus(200);
            echo json_encode([
                'status' => 'success',
                'message' => 'Import completed successfully.',
                'summary' => [
                    'total_rows_processed' => $processedRows,
                    'records_inserted'     => $insertedCount,
                    'records_updated'      => $updatedCount,
                    'execution_time'       => $executionTime . ' seconds'
                ]
            ]);

        } catch (\Exception $e) {
            $connection->rollback();
            fclose($handle);

            $this->response = $this->response->withStatus(422);
            echo json_encode([
                'status' => 'error',
                'message' => 'Import halted and transaction rolled back.',
                'details' => $e->getMessage()
            ]);
        }
    }

public function saveStaffOnboarding()
    {
        $this->request->allowMethod(['post', 'ajax']);
        $this->disableAutoRender();

        $data = $this->request->getData();

        $sansthaDate = $data['sansthaDate'] ?? null;
        $appointmentOrderDate = $data['appointmentOrderDate'] ?? null;
        $isValidDate = static function ($date): bool {
            return is_string($date) &&
                preg_match('/^\d{4}-\d{2}-\d{2}$/D', $date) === 1 &&
                checkdate(
                    (int)substr($date, 5, 2),
                    (int)substr($date, 8, 2),
                    (int)substr($date, 0, 4)
                );
        };
        if (
            !$isValidDate($sansthaDate) ||
            !$isValidDate($appointmentOrderDate) ||
            $appointmentOrderDate < $sansthaDate
        ) {
            return $this->advertisementJsonResponse([
                'success' => false,
                'message' => 'Enter a valid appointment date on or after the Sanstha date.',
            ], 400);
        }

        $ageValidationError = $this->validateOriginalCategoryAge($data, $appointmentOrderDate);
        if ($ageValidationError !== null) {
            return $this->advertisementJsonResponse([
                'success' => false,
                'message' => $ageValidationError,
            ], 400);
        }

        $isRelaxedAppointmentPeriod =
            $appointmentOrderDate >= '2025-04-04' &&
            $appointmentOrderDate <= '2026-07-16';

        $sscFile = $data['sscFile'] ?? null;
        if (
            !($sscFile instanceof \Psr\Http\Message\UploadedFileInterface) ||
            $sscFile->getError() !== UPLOAD_ERR_OK
        ) {
            return $this->advertisementJsonResponse([
                'success' => false,
                'message' => 'SSC document is mandatory.',
            ], 400);
        }

        if (!$isRelaxedAppointmentPeriod) {
            $hscFile = $data['hscFile'] ?? null;
            if (
                !($hscFile instanceof \Psr\Http\Message\UploadedFileInterface) ||
                $hscFile->getError() !== UPLOAD_ERR_OK
            ) {
                return $this->advertisementJsonResponse([
                    'success' => false,
                    'message' => 'HSC document is mandatory for appointments outside 04/04/2025 to 16/07/2026.',
                ], 400);
            }
        }

        $staffId = filter_var($data['staffId'] ?? null, FILTER_VALIDATE_INT);
        if ($staffId === false || $staffId < 1) {
            return $this->advertisementJsonResponse([
                'success' => false,
                'message' => 'A valid vacant post is required.',
            ], 400);
        }
        $data['staffId'] = $staffId;

        // Skip caste certificate and validity for General category
        if ((string)($data['originalCategory'] ?? '') === '1') {
            unset(
                $data['casteCertificate'],
                $data['casteValidity']
            );
        }

        $appointmentsTable = $this->fetchTable('StaffOnboardingAppointments');
        $existingAppointment = $appointmentsTable->find()
            ->select(['id', 'staff_id'])
            ->where(['staff_id' => $staffId])
            ->order(['id' => 'DESC'])
            ->first();

        if ($existingAppointment !== null) {
            return $this->advertisementJsonResponse([
                'success' => true,
                'status' => true,
                'message' => 'Staff onboarding was already submitted.',
                'data' => [
                    'id' => $existingAppointment->id,
                    'staff_id' => $existingAppointment->staff_id,
                ],
            ]);
        }

        $connection = $appointmentsTable->getConnection();
        $wasAutoQuotingEnabled = $connection->getDriver()->isAutoQuotingEnabled();
        $connection->getDriver()->enableAutoQuoting();
        $createdApprovalFilePath = null;

        try {

            $appointment = $connection->transactional(function () use (
                $appointmentsTable,
                $data,
                $appointmentOrderDate,
                &$createdApprovalFilePath
            ) {

                /*
                * -----------------------------------------
                * 1. Main Appointment Data
                * -----------------------------------------
                */

                $rosterValue = $data['courtRoster'] ?? null;
                $courtOrderValue = $data['courtOrder'] ?? null;
                $candidateName = trim((string)($data['candidate_firstname'] ?? '') . ' ' . trim((string)($data['candidate_middlename'] ?? '')) . ' ' . trim((string)($data['candidate_lastname'] ?? '')));

                $roster = in_array((string)$rosterValue, ['1', 'true', 'yes', 'on'], true);
                $courtOrder = in_array((string)$courtOrderValue, ['1', 'true', 'yes', 'on'], true);
                

                $appointment = $appointmentsTable->newEntity([
                    'staff_id' => $data['staffId'] ?? null,
                    'candidate_firstname' => $data['candidate_firstname'] ?? null,
                    'candidate_lastname' => $data['candidate_lastname'] ?? null,
                    'candidate_middlename' => $data['candidate_middlename'] ?? null,   
                    'candidate_name' => $candidateName,
                    'nominee_name_1' => $data['nominee_name_1'] ?? null,
                    'nominee_address_1' => $data['nominee_address_1'] ?? null,    
                    'nominee_dob_1' => $data['nominee_dob_1'] ?? null,
                    'relationship_1' => $data['relationship_1'] ?? null,
                    'percentage_1' => 100,

                    'appointment_date' => !empty($data['appointmentDate'])
                        ? date(
                            'Y-m-d H:i:s',
                            strtotime($data['appointmentDate'])
                        )
                        : null,

                    'pan_number' => $data['panNumber'] ?? null,
                    'aadhar_number' => $data['aadharNumber'] ?? null,
                    'headmastername' => $data['headmastername'] ?? null,
                    'heademail' => $data['heademail'] ?? null,
                    'headmobilenumber' => $data['headmobilenumber'] ?? null,

                    'gender' => $data['gender'] ?? null,
                    'dob_date' => $data['dob_date'] ?? null,
                    'gender' => $data['gender'] ?? null,
                    'candidate_name' => $candidateName,
                    'candidateemail' => $data['candidateemail'] ?? null,
                    'candidatemobile' => $data['candidatemobile'] ?? null,
                    'pay_scale' => $data['pay_scale'] ?? null,
                    'graduate_degree' => $data['degree'] ?? null,
                    'matrimonial_status' => $data['matrimonial_status'] ?? null,
                    'post_graduate_degree' => $data['post_graduate_degree'] ?? null,
                    'original_category' => !empty($data['originalCategory'])
                        ? (int)$data['originalCategory']
                        : null,

                    'appointment_category' => !empty($data['appointmentCategory'])
                        ? (int)$data['appointmentCategory']
                        : null,

                    'horizontal_category' => isset($data['horizontalCategory'])
                                            && $data['horizontalCategory'] !== ''
                                                ? (int)$data['horizontalCategory']
                                                : null,
                    'period' => $data['period'] ?? null,
                    'period2324' => $data['period2324'] ?? null,
                    'status' => 'submitted',
                    'roster' => $roster,
                    'court_order' => $courtOrder,
                    'court_order_petition_number' => $data['courtOrderPetitionNumber'] ?? null,
                    'court_order_date' => $data['courtOrderDate']?? null,
                    'sanstha_date' => !empty($data['sansthaDate'])
                        ? $data['sansthaDate']
                        : null,
                    'appointment_order_date' => $appointmentOrderDate,
                    'sanstha_no' => $data['sansthaNo'] ?? null,
                    'aadesh_date' => !empty($data['aadeshDate'])
                        ? $data['aadeshDate']
                        : null,
                    'aadesh_no' => $data['aadeshNo'] ?? null,
                     'compassionate_appointment' => $data['compassionate_appointment'] ?? 0,
                    'institution_additional_type' => $data['institutionAdditionalType'] ?? 0,
                    'minority_certificate_date' => $data['minority_certificate_date'] ?? null,
                    'minority_certificate_no' => $data['minority_certificate_no'] ?? null,
                    'vacancy_reason' => $data['vacancy_reason'] ?? null,
                    'compassionate_appt_requested' => $data['compassionate_appointment_requested']
                        ?? $data['compassionateAppointmentRequested']
                        ?? 0,
                ]);

                $schemaColumns = $appointmentsTable->getSchema()->columns();
                error_log('ONBOARDING SCHEMA CHECK: ' . print_r([
                    'sanstha_date' => in_array('sanstha_date', $schemaColumns, true),
                    'appointment_order_date' => in_array('appointment_order_date', $schemaColumns, true),
                    'sanstha_no'   => in_array('sanstha_no', $schemaColumns, true),
                    'aadesh_date'  => in_array('aadesh_date', $schemaColumns, true),
                    'aadesh_no'    => in_array('aadesh_no', $schemaColumns, true),
                ], true));
                
                /*
                * -----------------------------------------
                * 2. Validate Main Data
                * -----------------------------------------
                */

                if ($appointment->hasErrors()) {
                    throw new \RuntimeException(
                        json_encode($appointment->getErrors())
                    );
                }


                /*
                * -----------------------------------------
                * 3. Documents
                * -----------------------------------------
                */

                $documentFields = [
                    'sscFile' => 'ssc',
                    'hscFile' => 'hsc',
                    'graduateFile' => 'graduate',
                    'postGraduateFile' => 'post_graduate',
                    'advApprovelFile' => 'adv_approval',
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
                    'periodFile' => 'periodFile',
                    'period2324File' => 'period2324File',
                    'minorityCertificateFile' => 'minority_certificate',
                    'compassionateAppointmentFile' => 'compassionate_appointment',
                    'institutionAdditionalTypeFile' => 'institution_additional_type',

                ];


                $documents = [];

                foreach ($documentFields as $formField => $documentType) {

                    if (
                        !isset($data[$formField]) ||
                        empty($data[$formField])
                    ) {
                        continue;
                    }

                    $file = $data[$formField];

                    /*
                    * CakePHP UploadedFileInterface
                    */
                    if ($file instanceof \Psr\Http\Message\UploadedFileInterface) {

                        if ($file->getError() !== UPLOAD_ERR_OK) {
                            continue;
                        }

                        $originalName = $file->getClientFilename();

                        $extension = pathinfo(
                            $originalName,
                            PATHINFO_EXTENSION
                        );

                        $fileName = uniqid(
                            $documentType . '_',
                            true
                        ) . ($extension ? '.' . $extension : '');

                        $uploadPath = WWW_ROOT . 'uploads' .
                            DS . 'staff' .
                            DS . $data['staffId'];

                        if (!is_dir($uploadPath)) {
                            mkdir(
                                $uploadPath,
                                0775,
                                true
                            );
                        }

                        $filePath = $uploadPath . DS . $fileName;

                        $file->moveTo($filePath);

                        $relativePath =
                            'uploads/staff/' .
                            $data['staffId'] .
                            '/' .
                            $fileName;

                        $documents[] = [
                            'document_type' => $documentType,
                            'file_name' => $fileName,
                            'original_name' => $originalName,
                            'file_path' => $relativePath,
                            'file_size' => $file->getSize(),
                            'mime_type' => $file->getClientMediaType()
                        ];
                    }
                }

                $hasApprovalDocument = false;
                foreach ($documents as $document) {
                    if ($document['document_type'] === 'adv_approval') {
                        $hasApprovalDocument = true;
                        break;
                    }
                }

                if (!$hasApprovalDocument) {
                    $staffId = filter_var($data['staffId'] ?? null, FILTER_VALIDATE_INT);
                    if ($staffId === false || $staffId < 1) {
                        throw new \RuntimeException('Missing or invalid staff id for the advertisement approval document.');
                    }

                    $stageDoc = $this->getApprovedAdvertisementApprovalDocument($staffId);
                    $normalizedStageDoc = str_replace('\\', '/', $stageDoc);
                    if (
                        preg_match('#(^|/)\.\.?(/|$)#', $normalizedStageDoc) ||
                        preg_match('#^[a-z][a-z0-9+.-]*://#i', $normalizedStageDoc) ||
                        preg_match('#^[a-z]:/#i', $normalizedStageDoc)
                    ) {
                        throw new \RuntimeException('The approved advertisement document path is invalid.');
                    }

                    $relativeStageDoc = ltrim($normalizedStageDoc, '/');
                    $localStageDoc = realpath(WWW_ROOT . str_replace('/', DS, $relativeStageDoc));
                    $webRoot = realpath(WWW_ROOT);
                    if (
                        $localStageDoc !== false &&
                        $webRoot !== false &&
                        str_starts_with($localStageDoc, $webRoot . DS) &&
                        is_file($localStageDoc)
                    ) {
                        $approvalContents = file_get_contents($localStageDoc);
                        if ($approvalContents === false) {
                            throw new \RuntimeException('Unable to read the approved advertisement document.');
                        }
                    } else {
                        $approvalContents = (new EsdlStorageService())->getContents($stageDoc);
                    }

                    if (!str_starts_with($approvalContents, '%PDF-')) {
                        throw new \RuntimeException('The approved advertisement document is not a valid PDF.');
                    }

                    $uploadPath = WWW_ROOT . 'uploads' . DS . 'staff' . DS . $staffId;
                    if (!is_dir($uploadPath) && !mkdir($uploadPath, 0775, true) && !is_dir($uploadPath)) {
                        throw new \RuntimeException('Unable to create the staff document upload directory.');
                    }

                    $fileName = 'adv_approval_' . bin2hex(random_bytes(8)) . '.pdf';
                    $createdApprovalFilePath = $uploadPath . DS . $fileName;
                    if (file_put_contents($createdApprovalFilePath, $approvalContents, LOCK_EX) === false) {
                        throw new \RuntimeException('Unable to save the approved advertisement document.');
                    }

                    $documents[] = [
                        'document_type' => 'adv_approval',
                        'file_name' => $fileName,
                        'original_name' => basename($relativeStageDoc) ?: 'advertisement_approval.pdf',
                        'file_path' => 'uploads/staff/' . $staffId . '/' . $fileName,
                        'file_size' => strlen($approvalContents),
                        'mime_type' => 'application/pdf',
                    ];
                }

                /*
                * -----------------------------------------
                * 4. Attach Documents
                * -----------------------------------------
                */

                $documentsTable = $appointmentsTable
                    ->getAssociation('StaffOnboardingDocuments')
                    ->getTarget();

                $appointment->set(
                    'staff_onboarding_documents',
                    array_map(
                        fn (array $document) => $documentsTable->newEntity($document),
                        $documents
                    )
                );


                /*
                * -----------------------------------------
                * 5. Save Appointment + Documents
                * -----------------------------------------
                */
                $connection = $appointmentsTable->getConnection();
                $dbInfo = $connection->execute(
                    'SELECT current_database() AS db, current_schema() AS schema'
                )->fetch('assoc');

                Log::write('error', 'ONBOARDING DB CONNECTION: ' . print_r(
                    $dbInfo,
                    true
                ));

                Log::write('error', 'ONBOARDING SCHEMA CHECK: ' . print_r([
                    'columns' => $appointmentsTable->getSchema()->columns(),

                    'dirty_fields' => $appointment->getDirty(),

                    'sanstha_date' => $appointment->get('sanstha_date'),
                    'appointment_order_date' => $appointment->get('appointment_order_date'),
                    'sanstha_no'   => $appointment->get('sanstha_no'),
                    'aadesh_date'  => $appointment->get('aadesh_date'),
                    'aadesh_no'    => $appointment->get('aadesh_no'),
                ], true));

                if (!$appointmentsTable->save($appointment, [
                    'associated' => [
                        'StaffOnboardingDocuments'
                    ]
                ])) {

                    throw new \RuntimeException(
                        json_encode(
                            $appointment->getErrors()
                        )
                    );
                }


                return $appointment;
            });


            $identity = $this->request->getAttribute('identity');
            $sansthaName = (string)$identity->Sanstha->name;
            $sansthaCode = (string)$identity->Sanstha->code;


            $dataSMSLog = [
                        'sms_template_id' => 1,
                        'text' => 'Your application has been approved.',
                        'sender' => 'SYSTEM',
                        'status' => '0',
                        'created_by' => $this->request->getAttribute('identity')?->getIdentifier(),
                        'application_id' => $appointment->id,
                         'institution_code' => $sansthaCode,
                        'institution_name' => $sansthaName,
                        'post_id' => $appointment->staff_id,
                        'module_name' => 'application',
                        'application_date'=> FrozenTime::now(),
                    ]; 

                $smsService = new SmsNotificationService();
                $result = $smsService->logSms($dataSMSLog);
                $this->sendSmsNotificationSaveonboarding($appointment->id,$appointment->staff_id,$result['id'],'application');
                

            /*
            * -----------------------------------------
            * Success Response
            * -----------------------------------------
            */

            $this->response = $this->response
                ->withType('application/json');

            return $this->response->withStringBody(
                json_encode([
                    'success' => true,
                    'status' => true,
                    'message' => 'Staff onboarding saved successfully',
                    'data' => [
                        'id' => $appointment->id,
                        'staff_id' => $appointment->staff_id
                    ]
                ])
            );


        } catch (\Throwable $e) {
            if ($createdApprovalFilePath !== null && is_file($createdApprovalFilePath)) {
                unlink($createdApprovalFilePath);
            }

            $this->response = $this->response
                ->withStatus(500)
                ->withType('application/json');

            return $this->response->withStringBody(
                json_encode([
                    'status' => false,
                    'message' => 'Unable to save staff onboarding',
                    'error' => $e->getMessage()
                ])
            );
        } finally {
            if (!$wasAutoQuotingEnabled) {
                $connection->getDriver()->disableAutoQuoting();
            }
        }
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
    

    public function getStaffOnboardingDetails()
    {
        $this->request->allowMethod(['get', 'ajax']);
        $this->Authorization->skipAuthorization();

        $staffId = $this->request->getQuery('staff_id');
        if ($staffId === null || $staffId === '' || !is_numeric($staffId)) {
            $staffId = $this->request->getData('staff_id');
        }

        if ($staffId === null || $staffId === '' || !is_numeric($staffId)) {
            return $this->response
                ->withType('application/json')
                ->withStringBody(json_encode([
                    'success' => false,
                    'message' => 'Missing or invalid staff id',
                    'data' => []
                ]));
        }

        $appointmentsTable = $this->fetchTable('StaffOnboardingAppointments');

        $appointment = $appointmentsTable->find()
            ->contain(['StaffOnboardingDocuments'])
            ->where(['staff_id' => (int)$staffId])
            ->order(['StaffOnboardingAppointments.id' => 'DESC'])
            ->first();

        if (!$appointment) {
            return $this->response
                ->withType('application/json')
                ->withStringBody(json_encode([
                    'success' => false,
                    'message' => 'No onboarding record found',
                    'data' => []
                ]));
        }

        $appointmentData = $appointment->toArray();
        $appointmentData['documents'] = $appointment->staff_onboarding_documents ?? [];
        $htmlbody = $this->staffonboardinghtmlbody($appointmentData);
        return $this->response
            ->withType('application/json')
            ->withStringBody(json_encode([
                'success' => true,
                'data' => $appointmentData,
                'htmlbody' => $htmlbody
            ]));
    }

    public function staffonboardinghtmlbody($appointmentData){


        $user = $this->request->getSession()->read('Auth.User');
        $sanstha = $this->request->getSession()->read('Auth.Sanstha');
       
        $casteCategoriesTable = TableRegistry::getTableLocator()->get('CasteCategories');

        $vacancyReasons = [
                1 => 'सेवानिवृत्ती (Retirement)',
                2 => 'बदली (Transfer)',
                3 => 'सेवासमाप्ती / बडतर्फी',
                4 => 'नवीन पदनिर्मिती',
                5 => 'मृत्यू (Death)',
                6 => 'पदोन्नती (Promotion)',
            ];
        // Get Original Category
        $originalCategory = null;
        if (!empty($appointmentData['original_category'])) {
            $originalCategory = $casteCategoriesTable->find()
                ->where(['code' => $appointmentData['original_category']])
                ->first();
        }

        $originalCategoryName = $originalCategory ? $originalCategory->category_name: '-';

        $appointmentCategory = null;
        if (!empty($appointmentData['appointment_category'])) {
            $appointmentCategory = $casteCategoriesTable->find()
                ->where(['code' => $appointmentData['appointment_category']])
                ->first();
        }

        $appointmentCategoryName = $appointmentCategory ? $appointmentCategory->category_name: '-';

       $horizontalCategoriesTable = TableRegistry::getTableLocator()->get('HorizontalCategories');

        // Get Horizontal Category
        $horizontalCategory = null;
        if (!empty($appointmentData['horizontal_category'])) {
            $horizontalCategory = $horizontalCategoriesTable->find()
                ->where(['code' => $appointmentData['horizontal_category']])
                ->first();
        }

        $horizontalCategoryName = $horizontalCategory? $horizontalCategory->name : '-';
        

        $payScaleTable = TableRegistry::getTableLocator()->get('PayScales');

        // Get pay scale
        $payScale = null;
        if ($appointmentData['pay_scale'] !== null && $appointmentData['pay_scale'] !== '') {
            $payScale = $payScaleTable->find()
                ->where([
                    'id' => $appointmentData['pay_scale']
                ])
                ->first();
        }

         $payScaleName = ($appointmentData['pay_scale']!=null)? $appointmentData['pay_scale'] : '-';

         $username = $this->request->getSession()->read('Auth.User.username');
            $sansthasTable = TableRegistry::getTableLocator()->get('Sansthas');
         $Sanstha = $sansthasTable->find()->where(['code' => $username])
            ->first();
  
         $institutionCode = h($Sanstha->code ?? '');
         $institutionName = h($Sanstha->name ?? '');

        $PostAdvertisementVacanciesTable = TableRegistry::getTableLocator()->get('PostAdvertisementVacancies');
        $PostAdvertisementVacanciesDetails = $PostAdvertisementVacanciesTable->find()->where(['id' => $appointmentData['staff_id']])->first();
       


         if($Sanstha->minority_sanstha==2 || $Sanstha->minority_sanstha == 3){
            $minority_sanstha_status = '<span class="badge rounded-pill bg-success">Minority Sanstha ('.h($Sanstha->sanstha_minority_name).')</span>';
         }else{
            $minority_sanstha_status = '<span class="badge rounded-pill bg-warning text-dark">Non-Minority Sanstha</span>';
         }
                                         
                               

         $html =' <div class="section">
                        <div class="section-title">👤 <span >'.$PostAdvertisementVacanciesDetails->post_name.'</span></div>
                        <input type="hidden" id="appointmentDate" name="appointmentDate" class="form-control">
                        <div class="row mb-2">
                            <div class="col-md-3">
                                <label for="institutionCode" class="form-label marathi-label">संस्था कोड <span class="english-label">(Institution Code)</span> &rarr; 
                                <span class="txtval">
                                  ' . $institutionCode . '</span></label>                            
                            </div>
                            <div class="col-md-6">                            
                                <label for="institutionName" class="form-label marathi-label">संस्थेचे नाव <span class="english-label">(Institution Name)</span> &rarr; <span class="txtval">
                                ' . $institutionName . '</span></label> 
                            </div>
                             <div class="col-md-3">                            
                                '.$minority_sanstha_status.'
                            </div>
                        </div>
                    </div>';

        $html .='<div class="row mb-2">
                        <div class="col-md-3">
                            <label for="udiseNumber" class="form-label marathi-label">UDISE क्रमांक 
                                <span class="english-label">(UDISE Code)</span> &rarr; 
                                <span class="txtval"> '.$PostAdvertisementVacanciesDetails->school_udise_code.' 
                                    </span></label> 
                        </div>
                    
                        <div class="col-md-9">
                            <label for="schoolName" class="form-label marathi-label">शाळेचे नाव 
                                <span class="english-label">(School Name)</span> &rarr; 
                                <span class="txtval" >'.$PostAdvertisementVacanciesDetails->school_name.'</span></label> 
                        </div>   
                       
                    </div>';     


        
         
                  
           $html .='<div class="pdf-field mb-3">
                        <div class="institution-answers-grid">
                            <div class="institution-answer-card">
                                <label class="form-label marathi-label institution-answer-label" for="vacantReason">
                                    पद रिक्त होण्याची कारणे
                                </label>
                                <div class="institution-answer-options">
                                    <label class="institution-answer-option" for="vacantReason">
                                        <span>'.$vacancyReasons[$appointmentData['vacancy_reason']].'</span>
                                    </label>
                                </div>                           
                            </div>
                        </div>
                    </div>';

        $institution_additional_type = ($appointmentData['institution_additional_type']==1)?'होय':'नाही';
        
        if($appointmentData['institution_additional_type']!==1) {
            $institution_additional_file = '  <div class="col-md-2" >
                                        '.$this->getdocumentFileLink($appointmentData['staff_onboarding_documents'],'institution_additional_type').'
                                 </div>   ';
        }else{
            
            $institution_additional_file = '';
        }
         $html .=' <fieldset class="institution-answer-card institution-radio-question">
                                <label class="form-label  institution-answer-label">
                                    आपल्या संस्थेमध्ये  हे पद अतिरिक्त आहे का
                                </label>
                                <div class="institution-answer-options">
                                    '.$institution_additional_type.'<br>
                                                           
                                    '.$institution_additional_file.'                
                                   
                                </div>
                            </fieldset>';           

       
        $compassionate_appt_requested = ($appointmentData['compassionate_appointment']==1)?'होय':'नाही';
       

        if($appointmentData['compassionate_appointment']!=='1') {
            $compassionate_appt_file = '  <div class="col-md-2" >
                                        '.$this->getdocumentFileLink($appointmentData['staff_onboarding_documents'],'compassionate_appointment').'
                                 </div>   ';
        }else{
            
            $compassionate_appt_file = '';
        }
         $html .=' <fieldset class="institution-answer-card institution-radio-question">
                                <label class="form-label  institution-answer-label">
                                    आपल्या संस्थेमध्ये अनुकंपा तत्त्वावर नियुक्ती करण्याची मागणी करण्यात आली आहे का
                                </label>
                                <div class="institution-answer-options">
                                    '.$compassionate_appt_requested.'<br>
                                                           
                                    '.$compassionate_appt_file.'                
                                   
                                </div>
                            </fieldset>';    

         $html .=' <div class="pdf-field">
                        <h3 class="section-title">Minority certificate</h3>
                                    
                        <div class="row mt-3">
                            <div class="col-md-2 mt-2">
                                <label for="orderFile" class="form-label english-label">
                                  आदेश
                                </label>                                    
                            </div>     
                            <div class="col-md-2" >
                                '.$this->getdocumentFileLink($appointmentData['staff_onboarding_documents'],'minority_certificate').'
                            </div>   
                            <div class="col-md-2 mt-2">
                                <label for="" class="form-label marathi-label">
                                  आदेश तारीख
                                </label>                                    
                            </div>     
                            <div class="col-md-2" >
                                '.date('d-m-Y', strtotime($appointmentData['minority_certificate_date'])).'
                           
                            </div>   
                             <div class="col-md-2 mt-2">
                                <label for="" class="form-label marathi-label">
                                  आदेश क्रमांक
                                </label>                                    
                            </div>     
                            <div class="col-md-2" >
                                '.$appointmentData['minority_certificate_no'].'                           
                            </div>                         
                        </div>

                        <hr/>                        
                    </div>'; 

              $compassionate_appt_requested = ($appointmentData['compassionate_appt_requested']=='1')?'होय':'नाही';

             $html .='  <div class="pdf-field">
                        <label class="form-label marathi-label institution-answer-label">
                                    सदर शाळा यापूर्वी बिगर-अल्पसंख्याक संस्थेच्या व्यवस्थापनाखाली होती व आता सदर संस्थेकडून हस्तांतरित झाली आहे काय
                        </label>
                        <div class="txtval">'.$compassionate_appt_requested.'</div>
                        </div>';                      

           

        $html .='<div class="row mb-3">
                         <div class="col-md-3">
                            <label for="candidateName " class="form-label marathi-label ">मुख्याध्यापक नाव 
                             <span class="txtval">'.$appointmentData['headmastername'].'</span></label> 
                        </div>
                        <div class="col-md-3">
                            <label for="panNumber" class="form-label marathi-label ">ई-मेल 
                             <span class="txtval">'.$appointmentData['heademail'].'</span></label> 
                           
                        </div>
                        <div class="col-md-3">
                            <label for="aadharNumber" class="form-label marathi-label ">मोबाईल क्रमांक
                             <span class="txtval">'.$appointmentData['headmobilenumber'].'</span></label>                             
                        </div>
                      
                    </div>';
        $html .='<div class="row mb-3">
                         <div class="col-md-3">
                            <label for="candidateName " class="form-label marathi-label ">उमेदवाराचे नाव 
                             <span class="txtval">'.$appointmentData['candidate_name'].'</span></label> 
                        </div>
                        <div class="col-md-3">
                            <label for="gender" class="form-label marathi-label ">लिंग
                             <span class="txtval">'.$appointmentData['gender'].'</span></label>                            
                        </div>
                        <div class="col-md-3">
                            <label for="dob_date" class="form-label marathi-label ">जन्मतारीख
                             <span class="txtval">'.date('d-m-Y', strtotime($appointmentData['dob_date'])).'</span></label>                             
                        </div>
                       <div class="col-md-3">
                            <label for="matrimonial_status " class="form-label marathi-label ">अविवाहित/विवाहित
                             <span class="txtval">'.$appointmentData['matrimonial_status'].'</span></label>                             
                        </div>
                    </div>';             
        $html .='<div class="row mb-3">
                         <div class="col-md-3">
                            <label for="candidateemail " class="form-label marathi-label ">ई-मेल 
                             <span class="txtval">'.$appointmentData['candidateemail'].'</span></label> 
                        </div>
                          <div class="col-md-3">
                            <label for="candidatemobile " class="form-label marathi-label ">मोबाईल क्रमांक 
                             <span class="txtval">'.$appointmentData['candidatemobile'].'</span></label> 
                        </div>
                        <div class="col-md-3">
                            <label for="panNumber" class="form-label marathi-label ">पॅन क्रमांक <span class="english-label">(PAN)</span> 
                             <span class="txtval">'.$appointmentData['pan_number'].'</span></label>                            
                        </div>
                        <div class="col-md-3">
                            <label for="aadharNumber" class="form-label marathi-label ">आधार क्रमांक <span class="english-label">(Aadhar)</span>
                             <span class="txtval">'.$appointmentData['aadhar_number'].'</span></label>                             
                        </div>
                      
                    </div>';

        $html .= '<div class="row mb-3" id="casteCategoryBox_onboard">';
        $html .= ' <div class="col-md-4">
                            <label for="originalCategory_onboard" class="form-label marathi-label">मूळ आरक्षण प्रवर्ग <span class="english-label">(Original)</span></label>
                           <span class="txtval">'.$originalCategoryName.'</span>
                        </div>
                         <div class="col-md-4">
                           <label for="appointmentCategory_onboard" class="form-label marathi-label">समांतर आरक्षण प्रवर्ग <span class="english-label">(Horizontal)</span></label>
                             <span class="txtval">'.$horizontalCategoryName.'</span>
                        </div>
                        <div class="col-md-4">
                            <label for="horizontalcertificateFile_onboard" class="form-label marathi-label ">लागू असल्यास प्रमाणपत्र </label>
                              <span class="txtval">'.$this->getdocumentFileLink($appointmentData['staff_onboarding_documents'],'horizontalcertificate').'</span>
                        </div>
                        <div class="col-md-4 mt-3">
                            <label for="castecertificateFile_onboard" class="form-label marathi-label ">जात प्रमाणपत्र</label>
                              <span class="txtval">'.$this->getdocumentFileLink($appointmentData['staff_onboarding_documents'],'castecertificate').'</span>
                        </div>
                        <div class="col-md-4 mt-3">
                            <label for="castevalidityFile_onboard" class="form-label marathi-label ">वैध जात प्रमाणपत्र</label>
                              <span class="txtval">'.$this->getdocumentFileLink($appointmentData['staff_onboarding_documents'],'castevalidity').'</span>
                        </div>';

        
        if (!in_array((int)$sanstha["minority_sanstha"], [2, 3], true)){
            
                  $html .= ' <div class="col-md-4">
                          <label for="appointmentCategory_onboard" class="form-label marathi-label required-field">नियुक्तीचा आरक्षण प्रवर्ग <span class="english-label">(Appointment)</span></label>
                             <span class="txtval">'.$appointmentCategoryName.'</span>
                        </div>
                        <div class="col-md-4">
                            <label for="castecertificateFile_onboard" class="form-label marathi-label ">जात प्रमाणपत्र अपलोड करा</label>
                             <span class="txtval">'.$this->getdocumentFileLink($appointmentData['staff_onboarding_documents'],'castecertificate').' </span>
                        </div>
                        <div class="col-md-4">
                            <label for="validcastecertificateFile_onboard" class="form-label marathi-label ">वैध जात प्रमाणपत्र अपलोड करा</label>
                            <span class="txtval">'.$this->getdocumentFileLink($appointmentData['staff_onboarding_documents'],'validcastecertificate').' </span>
                        </div>';  
        }
  
        $html .= ' <div class="col-md-4 mt-3">
                          <label for="pay_scale_onboard" class="form-label marathi-label">वेतनश्रेणी  <span class="english-label">(Pay Scale)</span></label>
                              <span class="txtval">'.$payScaleName.'</span>
                        </div>
                     ';                                   

        $html .= '</div>';      
        
        $html.= '
                    <div class="pdf-field">
                        <h3 class="section-title">शैक्षणिक व व्यावसायिक अर्हता. <small style="font-size:10px;">संबंधित शिक्षकाची शैक्षणिक व व्यावसायिक अर्हता प्रमाणपत्रे • शासन निर्णय दिनांक 25.02.2019 नुसार.</small></h3>
                        <div class="row">
                            <div class="col-md-3 ">
                                <label for="sscFile" class="form-label marathi-label">
                                     माध्यमिक <span class="english-label">(SSC)</span>
                                </label>
                                <div class="col-md-3" >
                                '.$this->getdocumentFileLink($appointmentData['staff_onboarding_documents'],'ssc').'
                            </div>      
                            </div>    
                            <div class="col-md-3">
                                <label for="hscFile" class="form-label marathi-label">
                                    उच्च माध्यमिक <span class="english-label">(HSC)</span>
                                </label>
                                <div class="col-md-3" >
                                '.$this->getdocumentFileLink($appointmentData['staff_onboarding_documents'],'hsc').'
                            </div>      
                            </div>                     
                            <div class="col-md-3">
                                <label for="graduateFile" class="form-label marathi-label">
                                    पदवी <span class="english-label">(Graduate Degree)</span>
                                </label>
                                <div class="col-md-3" >
                              '.$this->getdocumentFileLink($appointmentData['staff_onboarding_documents'],'graduate').'
                            </div>      
                            </div>
                                <div class="col-md-3">
                                <label for="postGraduateFile" class="form-label marathi-label">
                                    पदव्युत्तर पदवी  <span class="english-label">(Post Graduate Degree)</span>
                                </label>
                               <div class="col-md-3" >
                                '.$this->getdocumentFileLink($appointmentData['staff_onboarding_documents'],'post_graduate').'
                            </div>      
                            </div>     
                                
                        </div>
                        <hr/>                        
                    </div>   
                    ';
        

        $html .= '   <div class="pdf-field">
                        <h3 class="section-title">जाहिरातीचा तपशील.</h3>
                        <div class="row mt-1">
                            <div class="col-md-3 mt-2">
                                <label for="advApprovelFile" class="form-label english-label ">
                                     जाहिरात मंजूरी पत्र 
                                </label>                                
                            </div>    
                            <div class="col-md-3" >
                               '.$this->getdocumentFileLink($appointmentData['staff_onboarding_documents'],'adv_approval').'
                            </div>      
                        </div>
                        <div class="row mt-3">
                            <div class="col-md-3 mt-2">
                                <label for="advertisementFile" class="form-label english-label">
                                   जाहिरात
                                </label>                                    
                            </div>     
                            <div class="col-md-3">
                               '.$this->getdocumentFileLink($appointmentData['staff_onboarding_documents'],'advertisement').'
                            </div>   
                        </div>
                        <hr/>                        
                    </div> ';  
        
        $html .=' <div class="pdf-field">
                        <h3 class="section-title">निवड प्रक्रिया</h3>
                        <div class="row mt-2">
                            <div class="col-md-2 mt-2">
                                <label for="signatureFile" class="form-label english-label">
                                     उमेदवारांच्या स्वाक्षरीची यादी
                                </label>                                
                            </div>    
                            <div class="col-md-3" >
                                '.$this->getdocumentFileLink($appointmentData['staff_onboarding_documents'],'signature').'
                           
                                
                            </div>      
                        </div>
                        <div class="row mt-3">
                            <div class="col-md-2 mt-2">
                                <label for="markingFile" class="form-label english-label">
                                  उमेदवार गुणांकन
                                </label>                                    
                            </div>     
                            <div class="col-md-3" >
                                '.$this->getdocumentFileLink($appointmentData['staff_onboarding_documents'],'marking').'
                           
                                
                            </div>   
                        </div>
                          <div class="row mt-3">
                            <div class="col-md-2 mt-2">
                                <label for="resolutionFile" class="form-label english-label ">
                                  संस्थेचा ठराव
                                </label>                                    
                            </div>     
                            <div class="col-md-2" >
                                '.$this->getdocumentFileLink($appointmentData['staff_onboarding_documents'],'resolution').'
                            </div>   

                              <div class="col-md-2 mt-2">
                                <label for="" class="form-label marathi-label">
                                  संस्थेचा ठराव तारीख
                                </label>                                    
                            </div>     
                            <div class="col-md-2" >
                                '.date('d-m-Y', strtotime($appointmentData['sanstha_date'])).'
                           
                            </div>   
                             <div class="col-md-2 mt-2">
                                <label for="" class="form-label marathi-label">
                                  संस्थेचा ठराव क्रमांक
                                </label>                                    
                            </div>     
                            <div class="col-md-2" >
                                '.$appointmentData['sanstha_no'].'
                           
                            </div> 
                        </div>

                          <div class="row mt-3">
                            <div class="col-md-2 mt-2">
                                <label for="orderFile" class="form-label english-label">
                                  आदेश
                                </label>                                    
                            </div>     
                            <div class="col-md-2" >
                                '.$this->getdocumentFileLink($appointmentData['staff_onboarding_documents'],'order').'
                           
                            </div>   

                            <div class="col-md-2 mt-2">
                                <label for="" class="form-label marathi-label">
                                  आदेश तारीख
                                </label>                                    
                            </div>     
                            <div class="col-md-2" >
                                '.date('d-m-Y', strtotime($appointmentData['aadesh_date'])).'
                           
                            </div>   
                             <div class="col-md-2 mt-2">
                                <label for="" class="form-label marathi-label">
                                  आदेश क्रमांक
                                </label>                                    
                            </div>     
                            <div class="col-md-2" >
                                '.$appointmentData['aadesh_no'].'
                           
                            </div> 
                                <div class="col-md-2 mt-2">
                                <label for="" class="form-label marathi-label">
                                  नियुक्तीची तारीख 
                                </label>                                    
                            </div>     
                            <div class="col-md-2" >
                                '.date('d-m-Y', strtotime($appointmentData['appointment_order_date'])).'                           
                            </div> 
                        </div>

                        <hr/>                        
                    </div>'; 
         if ($appointmentData["shalarth_status"] == '1') {           
         $html .=' <div class="pdf-field">
                        <h3 class="section-title">वैयक्तिक मान्यता आदेश</h3>
                                    
                        <div class="row mt-3">
                            <div class="col-md-2 mt-2">
                                <label for="orderFile" class="form-label english-label">
                                  आदेश
                                </label>                                    
                            </div>     
                            <div class="col-md-2" >
                                '.$this->getdocumentFileLink($appointmentData['staff_onboarding_documents'],'individual_order').'
                            </div>   
                            <div class="col-md-2 mt-2">
                                <label for="" class="form-label marathi-label">
                                  आदेश तारीख
                                </label>                                    
                            </div>     
                            <div class="col-md-2" >
                                '.date('d-m-Y', strtotime($appointmentData['individual_order_date'])).'
                           
                            </div>   
                             <div class="col-md-2 mt-2">
                                <label for="" class="form-label marathi-label">
                                  आदेश क्रमांक
                                </label>                                    
                            </div>     
                            <div class="col-md-2" >
                                '.$appointmentData['individual_order_no'].'                           
                            </div>                         
                        </div>

                        <hr/>                        
                    </div>';               

         }            
                    
          if (!in_array((int)$Sanstha->minority_sanstha, [2, 3], true)){
                    $rosterValue = ($appointmentData['roster']==true)?'Yes':'No';
                     $html .='<div class="pdf-field">
                        <h3 class="section-title">रोस्टर (Roster)</h3>

                        <div class="card">
                        <label class="checkbox-label">
                        <label class="checkbox-label">
                            या संस्थेमध्ये एकच शिक्षकेतर पद आहे का?   &rarr;
                            </label>
                           <div>
                            '.$rosterValue.'<br>
                            </div>
                        
                        </label>
                        
                        <div class="">                        
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <div >
                                         '.$this->getdocumentFileLink($appointmentData['staff_onboarding_documents'],'court_order').'
                                    </div>
                                </div>
                            </div>                    
                        </div>
                    </div>';

            }  
            
            $court_order = ($appointmentData['court_order']==true)?'Yes':'No';

            $html .='<div class="card">
                        <label class="checkbox-label">
                        <label class="checkbox-label">
                            या प्रकरणासंदर्भात कोणताही न्यायालयीन आदेश निर्गमित झाला आहे का?  &rarr;
                            </label>
                            <div >'.$court_order.'
                                       
                                    </div>
                        
                        </label>';
                  if(($appointmentData['court_order']===true)) {    
                   $html .='   <div  class="">                        
                            <div class="row mb-3">     
                                <div class="col-md-3"><lavel>याचिका क्रमांक</lavel>                            
                                        '.h($appointmentData['court_order_petition_number']).'
                               </div>  
                                <div class="col-md-3"> <lavel>याचिका तारीख</lavel>                                    
                                         '.h($appointmentData['court_order_date']).'
                                </div>                
                                <div class="col-md-6">
                                    <div >
                                       '.$this->getdocumentFileLink($appointmentData['staff_onboarding_documents'],'court_order').'
                                    </div>
                                </div>
                            </div>                    
                        </div>';
                    } 
                  $html .='  </div>';

        return $html;
    }


 public function getdocumentFileLink($staff_onboarding_documents, $document_type)
    {
        foreach ($staff_onboarding_documents as $document) {

            if ($document['document_type'] == $document_type) {

                $imageUrl = Router::url(
                    '/' . ltrim($document['file_path'], '/'),
                    true
                );

                return '<a class="" href="'.$imageUrl.'" target="_blank">कागदपत्र पहा  </a>';
            }
        }

        return 'कागदपत्र उपलब्ध नाही';
    }


    public function getdocumentFileALink($documents)
    {
       
            if ($documents!== null || empty($documents)) {

                $imageUrl =$documents;

                return '<a class="" href="'.$imageUrl.'" target="_blank">कागदपत्र पहा  </a>';
            }
      

        return 'कागदपत्र उपलब्ध नाही';
    }


    public function processVacacyPublish(){
        $this->request->allowMethod(['post', 'ajax']);
        $data = $this->request->getData();
        $stTime = time();
        $user = $this->request->getAttribute('identity');


        $postAdvertisementId =
            $data['post_advertisement_id'] ?? null;

        $vacancies =
            $data['vacancies'] ?? [];
        $schoolLevelInput = $data['school_level'] ?? '';
        $schoolLevel = is_scalar($schoolLevelInput)
            ? $this->normalizeAdvertisementSchoolLevel((string)$schoolLevelInput)
            : null;
            
          if (empty($vacancies)) {

                return $this->response
                    ->withType('application/json')
                    ->withStatus(400)
                    ->withStringBody(json_encode([
                        'success' => false,
                        'message' => 'Please select at least one vacancy'
                    ]));
            }

        if ($schoolLevel === null) {
            return $this->response
                ->withType('application/json')
                ->withStatus(400)
                ->withStringBody(json_encode([
                    'success' => false,
                    'message' => 'Select a valid school level.'
                ]));
        }

        $isMinoritySanstha = in_array(
            (string)($user->Sanstha->minority_sanstha ?? ''),
            ['2', '3'],
            true
        );
        $uploadFields = [
            'pladvApprovelFile' => ['document_type' => 'adv_approval', 'required' => true],
            'pladvertisementFile' => ['document_type' => 'advertisement', 'required' => !$isMinoritySanstha],
        ];
        $uploadedFiles = [];
        foreach ($uploadFields as $field => $uploadConfig) {
            $file = $data[$field] ?? null;
            $isUploadedFile = $file instanceof \Psr\Http\Message\UploadedFileInterface;
            $isMissingOptionalFile = !$uploadConfig['required']
                && (!$isUploadedFile || $file->getError() === UPLOAD_ERR_NO_FILE);

            if ($isMissingOptionalFile) {
                continue;
            }

            if (!$isUploadedFile || $file->getError() !== UPLOAD_ERR_OK) {
                return $this->response
                    ->withType('application/json')
                    ->withStatus(400)
                    ->withStringBody(json_encode([
                        'success' => false,
                        'message' => 'Please upload the required PDF: ' . $field
                    ]));
            }

            $fileSize = (int)$file->getSize();
            $tmpPath = (string)$file->getStream()->getMetadata('uri');
            $header = is_file($tmpPath) ? file_get_contents($tmpPath, false, null, 0, 1024) : false;
            $mimeType = is_file($tmpPath) ? (new \finfo(FILEINFO_MIME_TYPE))->file($tmpPath) : false;
            if (
                $fileSize < 1 ||
                $fileSize > 2 * 1024 * 1024 ||
                $header === false ||
                strpos($header, '%PDF-') === false ||
                $mimeType !== 'application/pdf'
            ) {
                return $this->response
                    ->withType('application/json')
                    ->withStatus(400)
                    ->withStringBody(json_encode([
                        'success' => false,
                        'message' => 'Each uploaded document must be a valid PDF no larger than 2 MB: ' . $field
                    ]));
            }

            $uploadedFiles[$field] = [
                'size' => $fileSize,
                'tmp_path' => $tmpPath,
                'document_type' => $uploadConfig['document_type'],
            ];
        }

        $storedFileKeys = [];
        $storage = null;
        try {
            $config = Configure::read('ESDL');
            $bucketPath = $config['mode'] . '/staff/post_advertisement';
            $storage = new EsdlStorageService();
            foreach ($uploadedFiles as $field => $upload) {
                $renamedFile = new UploadedFile(
                    $upload['tmp_path'],
                    $upload['size'],
                    UPLOAD_ERR_OK,
                    $upload['document_type'] . '_' . bin2hex(random_bytes(8)) . '.pdf',
                    'application/pdf'
                );
                $storedFileKeys[$field] = $storage->upload($renamedFile, $bucketPath);
            }
        } catch (\Throwable $exception) {
            if ($storage) {
                foreach ($storedFileKeys as $storedFileKey) {
                    try {
                        $storage->delete($storedFileKey);
                    } catch (\Throwable $cleanupException) {
                        Log::error('Unable to clean up publish PDF: ' . $cleanupException->getMessage());
                    }
                }
            }
            Log::error('Publish PDF upload failed: ' . $exception->getMessage());
            return $this->response
                ->withType('application/json')
                ->withStatus(500)
                ->withStringBody(json_encode([
                    'success' => false,
                    'message' => 'Unable to save the uploaded PDFs. Please retry.'
                ]));
        }
            

         
        $PostData = [
                'institution_code' => $user->Sanstha->code,
                'institution_name'    => $user->Sanstha->name,
                'status'    =>'approved',
                'created_by'   => $this->user_id,
                'created_at'   => $stTime,
                'remarks' => $data['remarks'] ?? null,
                'is_direct_approved' => 1,
                'is_primary' => $schoolLevel === 'primary'? 1 : 0,
                'secondary' => $schoolLevel === 'secondary'? 1 : 0,
                'higher_secondary' => $schoolLevel === 'higher_secondary'? 1 : 0,
                'approval_letter' => $storedFileKeys['pladvApprovelFile'] ?? null,
                'advertisement_file' => $storedFileKeys['pladvertisementFile'] ?? null,
            ];

         $PostAdvertisementTable = TableRegistry::getTableLocator()->get('PostAdvertisement'); 
         $transfer = $PostAdvertisementTable->newEmptyEntity();
         $transfer = $PostAdvertisementTable->patchEntity($transfer, $PostData);

            if ($transfer->hasErrors()) {
                if ($storage) {
                    foreach ($storedFileKeys as $storedFileKey) {
                        $storage->delete($storedFileKey);
                    }
                }
                return $this->response
                    ->withType('application/json')
                    ->withStringBody(json_encode([
                        'success' => false,
                        'message' => 'Unable to upload file - Personal Recognition Document'
                    ]));
                    //throw new BadRequestException(json_encode($transfer->getErrors()));
            }

            if ($PostAdvertisementTable->save($transfer)) {
                $post_advertisement_id = $transfer->id;
               
                foreach ($vacancies as $vacancy) {
                      $vacancyId =
                            $vacancy['vacancy_id'] ?? null;

                       $category =
                            $vacancy['category'] ?? null;


                        if (!$vacancyId || (!$category && !$isMinoritySanstha)) {

                            continue;
                        }

                        $DdoVacantMasterTable = TableRegistry::getTableLocator()->get('DdoVacantMaster');
               
                                // Check if the post_id already exists in ddo_vacant_master
                            $existingEntity = $DdoVacantMasterTable->find()
                                            ->where(['id' => $vacancyId])
                                            ->first();

                            // echo '<pre/>';print_r($PostAdvertisementTable);exit;              

                            if ($existingEntity) {
                            
                                $schoolsTable = TableRegistry::getTableLocator()->get('Schools');
                                $schools = $schoolsTable->find()->where(['udise_code' => $existingEntity->school_udise_code])
                                            ->first();
            
                                $vacancyData = [
                                    'post_advertisement_id' => $post_advertisement_id,
                                    'school_udise_code'    => $existingEntity->school_udise_code,
                                    'school_name'    => $schools->school_name,
                                    'post_id'   => $vacancyId,
                                    'post_code'   => $existingEntity->post_id,
                                    'post_name'   => $existingEntity->post_name,
                                    'prefix'   => $existingEntity->prefix,
                                    'highest_class' => $schools->highest_class ?? null,
                                    'category'   => $category ?: null
                                ];
                            $PostAdvertisementVacanciesTable = TableRegistry::getTableLocator()->get('PostAdvertisementVacancies'); 
                            $transferVacancies = $PostAdvertisementVacanciesTable->newEntity($vacancyData);

                            if ($PostAdvertisementVacanciesTable->save($transferVacancies)) {
                                $insertId = $transferVacancies->id; // grab new id if needed
                            } else {
                                debug($transferVacancies->getErrors()); // see why it failed
                            }

                } 

                
                }

                $this->createAdvertisementAudit(
                    (int)$post_advertisement_id,
                    $this->user_id ? (int)$this->user_id : null,
                    'submitted',
                    null,
                    'pending',
                    'Advertisement application Already submitted',
                    1
                );

               
             return $this->response
                ->withType('application/json')
                ->withStringBody(json_encode([
                    'success' => true,
                    'message' => 'Application forwarded successfully'
                ]));

               // throw new BadRequestException('Unable to save staff transfer');
            }

            if ($storage) {
                foreach ($storedFileKeys as $storedFileKey) {
                    $storage->delete($storedFileKey);
                }
            }
            return $this->response
                ->withType('application/json')
                ->withStatus(422)
                ->withStringBody(json_encode([
                    'success' => false,
                    'message' => 'Unable to save advertisement application.',
                    'errors' => $transfer->getErrors()
                ]));

       

    }

    public function FileUploadsectionWithKey($data,$key){

        $config = Configure::read('ESDL');
        $bucketPath = $config['mode'].'/staff/post_advertisement';  

        if (empty($data[$key]) || $data[$key]->getError() !== UPLOAD_ERR_OK) {
                return $this->response
                    ->withType('application/json')
                    ->withStatus(400)
                    ->withStringBody(json_encode([
                        'success' => false,
                        'message' => 'Please upload ' . ucfirst(str_replace('File', ' ', $key)) . ' PDF.'
                    ]));
             }

             if (!empty($data[$key]) && $data[$key]->getError() === UPLOAD_ERR_OK) {

                $file = $data[$key];
                   
                if ($file->getClientMediaType() !== 'application/pdf') {
                    return $this->response
                        ->withType('application/json')
                        ->withStatus(400)
                        ->withStringBody(json_encode([
                            'success' => false,
                            'message' => 'Must be a PDF File - Personal Recognition Document'
                        ]));
                }

                if ($file->getSize() > (2 * 1024 * 1024)) {
                    return $this->response
                        ->withType('application/json')
                        ->withStatus(400)
                        ->withStringBody(json_encode([
                            'success' => false,
                            'message' => 'Exceeds 2MB limit File - Personal Recognition Document'
                        ]));
                }

                if (!$file || $file->getError() !== UPLOAD_ERR_OK) {
                    return $this->response
                        ->withType('application/json')
                        ->withStringBody(json_encode([
                            'success' => false,
                            'message' => 'Invalid File - Personal Recognition Document'
                        ]));
                }


                // Get temp path safely
                $tmpPath = $file->getStream()->getMetadata('uri');

                // Extract extension (safe)
                $extension = pathinfo($file->getClientFilename(), PATHINFO_EXTENSION);

                // New filename
                $newFileName = $key.'.' . $extension;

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

               return $fileName;
          

            }else{
                return null;
            }
         }

         public function getStaffadvertisementDetails($staff_id = null){
            
            $this->request->allowMethod(['get', 'ajax']);

            $staff_id = $this->request->getQuery('staff_id', $staff_id);
            if ($staff_id === null || $staff_id === '' || filter_var($staff_id, FILTER_VALIDATE_INT) === false || (int)$staff_id < 1) {
                return $this->response
                    ->withType('application/json')
                    ->withStatus(400)
                    ->withStringBody(json_encode([
                        'success' => false,
                        'message' => 'Missing or invalid staff id'
                    ]));
            }

            $PostAdvertisementVacanciesTable = TableRegistry::getTableLocator()->get('PostAdvertisementVacancies');
            $PostAdvertisementVacanciesDetails = $PostAdvertisementVacanciesTable->find()
                ->select([
                'id' => 'PostAdvertisementVacancies.id',
                'post_name' => 'PostAdvertisementVacancies.post_name',
                'school_name' => 'PostAdvertisementVacancies.school_name',
                'udise_code' => 'PostAdvertisementVacancies.school_udise_code',
                'post_id' => 'PostAdvertisementVacancies.post_id',
                'category' => 'PostAdvertisementVacancies.category',
                'pay_scale' => 'PostAdvertisementVacancies.pay_scale',
                'post_advertisement_id' => 'PostAdvertisementVacancies.post_advertisement_id',
                'period' => 'PostAdvertisement.period',
                'period_file' => 'PostAdvertisement.period_file',
                'period2324' => 'PostAdvertisement.period2324',
                'period_file2324' => 'PostAdvertisement.period2324_file',
                'approved_file' => 'PostAdvertisementAuditLogs.stage_doc'
                               
            ])
               ->innerJoin(
                ['PostAdvertisement' => 'post_advertisement'],
                'PostAdvertisement.id = PostAdvertisementVacancies.post_advertisement_id'
                )
                ->leftJoin(
                    ['PostAdvertisementAuditLogs' => 'post_advertisement_audit_logs'],
                    [
                        'PostAdvertisementAuditLogs.post_advertisement_id = PostAdvertisement.id',
                        'PostAdvertisementAuditLogs.new_status' => 'approved',   // moved here
                    ]
                )
                ->where([
                    'PostAdvertisement.status' => 'approved',
                    'PostAdvertisement.institution_code' => $this->username,
                ])    
                ->where(['PostAdvertisementVacancies.id' => (int)$staff_id])
                    ->first();
                    
             //$SchoolData = $this->fetchSchoolUserDetails($this->username);

            $periodDiv = '<h6>आपले सदस्य पद सन २०२३-२४ च्या संयमान्यतेनुसार आहे किंवा त्यापूर्वीचे पायाभूत आहे.</h6>';
            if ($PostAdvertisementVacanciesDetails && !empty($PostAdvertisementVacanciesDetails->period)) {
                $periodDiv .= '<div class="col-md-6"> ' . h($PostAdvertisementVacanciesDetails->period==1 ? 'पायाभूत' : '') . ' <input type="hidden" name="period" value="' . h($PostAdvertisementVacanciesDetails->period) . '"> </div>';
            }else{
                $onchange = "hideDiv('periodDiv');showDiv('periodFileDiv');hideDiv('period2324Div');showBtn('saSubmitBtn_step6')";
                $onchange1 = "hideDiv('periodFileDiv');showDiv('periodDiv');hideDiv('period2324Div')";
                $onchange2 = "showDiv('period2324Div');showBtn('saSubmitBtn_step6');";
                $onchange3 ="hideDiv('period2324Div');hideBtn('saSubmitBtn_step6');";
                $periodDiv .= '<label class="form-label fw-bold d-block">
                            आपले सदस्य पद सन २०२३-२४ च्या संयमान्यतेनुसार आहे किंवा त्यापूर्वीचे पायाभूत आहे.
                            <span class="text-danger">*</span>
                        </label>

                        <div class="mt-3">

                            <div class="form-check mb-3">
                                <input
                                    class="form-check-input"
                                    type="radio"
                                    id="periodYes"
                                    name="period"
                                    value="1"
                                    onchange="'.$onchange.'"
                                >
                                <label class="form-check-label ms-2" for="periodYes">
                                    पायाभूत
                                </label>
                            </div>

                            <div class="form-check">
                                <input
                                    class="form-check-input"
                                    type="radio"
                                    id="periodNo"
                                    name="period"
                                    value="2"
                                    onchange="'.$onchange1.'"
                                >
                                <label class="form-check-label ms-2" for="periodNo">
                                    सन २०२३-२४ नंतर पद मंजूर
                                </label>
                            </div>

                        </div>
                        <div id="periodDiv" class="mt-3 hidden">
                            <label for="courtOrdertext" class="form-label marathi-label required-field">
                                 २०२३-२४ च्या नंतरचे असल्यास, संचालित शासन मान्यता घेतली आहे का? 
                            </label>
                          <div class="d-flex w-25 mt-2">
                            <div class="form-check flex-fill">
                                <input class="form-check-input" type="radio"
                                    id="period2324Yes" name="period2324" value="1"
                                    onchange="'.$onchange2.'">
                                <label class="form-check-label ms-2" for="period2324Yes">
                                    होय
                                </label>
                            </div>

                            <div class="form-check flex-fill">
                                <input class="form-check-input" type="radio"
                                    id="period2324No" name="period2324" value="2"
                                    onchange="'.$onchange3.'">
                                <label class="form-check-label ms-2" for="period2324No">
                                    नाही
                                </label>
                            </div>
                        </div> 
                        </div>

                        <div id="period2324Div" class="form-group mt-2 hidden">      
                            <input type="file" id="period2324File" name="period2324File" class="form-control file-upload-check" accept=".pdf">
                        </div>

                        <div id="periodFileDiv" class="form-group mt-2 hidden">      
                            <input type="file" id="periodFile" name="periodFile" class="form-control file-upload-check" accept=".pdf">
                        </div>';
                        
            }
            if ($PostAdvertisementVacanciesDetails && !empty($PostAdvertisementVacanciesDetails->period2324)) {
                $periodDiv .= '<div class="col-md-6"> ' . h($PostAdvertisementVacanciesDetails->period2324==1 ? 'आकृतिबंधाच्या मर्यादित २०२३-२४ च्या नंतरचे असल्यास, संचालित शासन मान्यता घेतली आहे का : होय' : 'नाही') . '<input type="hidden" name="period2324" value="' . h($PostAdvertisementVacanciesDetails->period2324) . '"> </div>';
            }
            if ($PostAdvertisementVacanciesDetails && !empty($PostAdvertisementVacanciesDetails->period_file)) {
                $periodDiv .= '<div class="col-md-6"><strong>पायाभूत दस्तऐवज:</strong> <a href="' . h($PostAdvertisementVacanciesDetails->period_file) . '" target="_blank">View Document</a></div>';
            }
            if ($PostAdvertisementVacanciesDetails && !empty($PostAdvertisementVacanciesDetails->period_file2324)) {
                $periodDiv .= '<div class="col-md-6"><strong>सन २०२३-२४ च्या नंतरचे दस्तऐवज:</strong> <a href="' . h($PostAdvertisementVacanciesDetails->period_file2324) . '" target="_blank">View Document</a></div>';
            }    

            //$PostAdvertisementVacanciesDetails->periodDiv = $periodDiv;

            if (!$PostAdvertisementVacanciesDetails) {
                return $this->response
                    ->withType('application/json')
                    ->withStatus(404)
                    ->withStringBody(json_encode([
                        'success' => false,
                        'message' => 'Staff onboarding details not found'
                    ]));
            }

            return $this->response
                ->withType('application/json')
                ->withStringBody(json_encode([
                    'success' => true,
                    'data' => $PostAdvertisementVacanciesDetails,
                    'periodDiv' => $periodDiv,
                    'schoolData' => ''
                ]));
         }



private function fetchSchoolUserDetails($username){
       // $username = '2706EO02SU';
        $data = ["user_id" => $username,"client" => "STAFFUSERMOBILE","timestamp" => time()];

        $secretKey ='STAFFUSERMOBILE_Wc3Af6Zu0Je2Tp7Er4Uyf9Gh3Jk6Lq2Bw8Y7qRt2Vm8Lp4Xn1Ks5Hd9Oi1As5D';
        //$encrypted = "axNq3SNt4vL5/EbHnRMYke0CiB4uaNfzqI+GWXWb2uI+me0EmZqnfpMtnPyKDmgHB/vBUKDzmZ6y6Ujq7sVNFY4kmkPvD8P5ixwPkspZCc4="; 
         //Encrypted: HDT4bT+ZB3Xi6vVfPX6IRfRDFFTdMT6yGFR4TUhGPD6AYriPajRbnH61PKLdiTlM5ABauLnzrobti+exHNNCoOU4+IJ9us/OMU8rLoArBDQ=
        $encrypted = $this->encryptNic($data,$secretKey);
        //echo "<pre>Encrypted: " . $encrypted . PHP_EOL;


        $sansthaAPI = 'https://education.maharashtra.gov.in/school/reports/datasharestaffusermobile';
        // Initialize CakePHP HTTP client
        $http = new Client([
            'timeout'         => 60.0, // Total timeout for the request
            'connect_timeout' => 10.0, // Timeout specifically for establishing the connection
        ]);

        // Prepare API request payload
         $payload["payload"] = $encrypted;
        /* $decryptNic = $this->decryptNic($encrypted,$secretKey);
        echo "<pre>Decrypted: " . print_r($decryptNic,true) . PHP_EOL;

       exit;*/

        
        /** Sanctioned API Call */ 
        $response = $http->post($sansthaAPI,
            json_encode($payload),
            [
                'type' => 'json',
                'headers' => [                    
                    'Content-Type' => 'application/json'
                ],
            ]
        );
        $body = $response->getJson();  
       
       echo "<pre>";
       print_r($body);
       exit;
        // Handle API response
        if ((!is_array($body['data'])) || (count($body['data'])<=0)) {
            return -1;
        }
       return $body['data'];
    }
      
public function sendSmsNotificationSaveonboarding(
    $application_id,
    $staff_id,
    $sms_notify_id,
    $app_type = 'application'
){

$this->disableAutoRender();



            $PostAdvertisementVacanciesTable = TableRegistry::getTableLocator()->get('PostAdvertisementVacancies');
          /*  $dataArr = $PostAdvertisementVacanciesTable->find()
                ->select([
                'id' => 'PostAdvertisementVacancies.id',
                'post_id' => 'PostAdvertisementVacancies.post_id',
                'institution_code' => 'PostAdvertisement.institution_code',
                'institution_name' => 'PostAdvertisement.institution_name',
                'is_primary'=> 'PostAdvertisement.is_primary',
                'secondary'=> 'PostAdvertisement.secondary',
                'higher_secondary'=> 'PostAdvertisement.higher_secondary'           
                               
            ])
               ->innerJoin(
                ['PostAdvertisement' => 'post_advertisement'],
                'PostAdvertisement.id = PostAdvertisementVacancies.post_advertisement_id'
                )
                    
                ->where(['PostAdvertisementVacancies.id' => (int)$staff_id])
                    ->first();*/

                    $dataArr = $PostAdvertisementVacanciesTable->getConnection()->execute(
                                'SELECT
                                    pav.id,
                                    pav.post_id,
                                    pa.institution_code,
                                    pa.institution_name,
                                    pa.is_primary,
                                    pa.secondary,
                                    pa.higher_secondary
                                FROM post_advertisement_vacancies pav
                                INNER JOIN post_advertisement pa
                                    ON pa.id = pav.post_advertisement_id
                                WHERE pa.institution_code = :institution_code
                                AND pav.id = :staff_id
                                LIMIT 1',
                                [
                                    'institution_code' => $this->username,
                                    'staff_id' => (int)$staff_id,
                                ]
                            )->fetch('assoc');

                 

                $UserTable = TableRegistry::getTableLocator()
                    ->get('Users');

                $SmsNotificationRecipients = TableRegistry::getTableLocator()
                    ->get('SmsNotificationRecipients');

                $SmsNotificationLog = TableRegistry::getTableLocator()
                    ->get('SmsNotificationLog');

if (!$dataArr) {
        $this->log(
            'Advertisement not found: ' . $application_id,
            'error'
        );

        return false;
    }

    // Determine school level
    if ((int)$dataArr['secondary'] === 1) {
        $medium = 'Secondary';
    } elseif ((int)$dataArr['higher_secondary'] === 1) {
        $medium = 'Higher_Secondary';
    } elseif ((int)$dataArr['is_primary'] === 1) {
        $medium = 'Primary';
    } else {
        $medium = 'Not specified';
    }

    $sanstha_name = $dataArr['institution_name'];
    $sanstha_code = (string) $dataArr->institution_code;

    // Institution code: first 4 characters
    $districtCode = substr(
        $sanstha_code,
        0,
        4
    );

    $userList = [];

    /*
     * SECONDARY
     */
    if ($medium === 'Secondary') {

       
        $userList = $UserTable->find()
            ->select([
                'id',
                'username',
                'role',
                'mobile',
                'email'
            ])
            ->where([
                'role' => 'district',
                'username LIKE' => $districtCode . 'EO02%'
            ])
            ->all()
            ->toArray();

        foreach ($userList as $user) {

            $userName = (string)$user->username;

           
            if (str_ends_with($userName, 'CLR')) {
                $role = 'CLR';
                $type = 1;
            } elseif (str_ends_with($userName, 'SUP')) {
                $role = 'SUP';
                $type = 2;
            } else {
                $role = 'EO';
                $type = 3;
            }

            $this->saveSmsRecipient(
                $SmsNotificationRecipients,
                $user,
                $application_id,
                $sms_notify_id,
                $role,
                $type,
                $sanstha_code
            );
        }

    /*
     * HIGHER SECONDARY
     */
    } elseif ($medium === 'Higher_Secondary') {

        $DistrictsTable = TableRegistry::getTableLocator()
            ->get('Districts');

        $RegionsTable = TableRegistry::getTableLocator()
            ->get('Regions');

        // Get region ID from district code
        $district = $DistrictsTable->find()
            ->select(['region_id'])
            ->where(['code' => $districtCode])
            ->first();

        $regionId = $district?->region_id;

        // Get region code
        $region = $regionId
            ? $RegionsTable->find()
                ->select(['code'])
                ->where(['id' => $regionId])
                ->first()
            : null;

        if (!$region) {
            $this->log(
                'Region not found for institution: ' . $regionId,
                'error'
            );

            return false;
        }

        $regionCode  = $region->code ;

        $userList = $UserTable->find()
            ->select([
                'id',
                'username',
                'role',
                'mobile',
                'email'
            ])
            ->where([
                'role' => 'division',
                'username LIKE' => $regionCode . 'DD%'
            ])
            ->all()
            ->toArray();

        foreach ($userList as $user) {

            $userName = (string)$user->username;

            

            // Identify role
            if (str_ends_with($userName, 'CLRH')) {
                $role = 'CLR';
                $type = 1;
            } elseif (str_ends_with($userName, 'ADIH')) {
                $role = 'ADIH';
                $type = 2;
            } elseif (str_ends_with($userName, 'ADH')) {
                $role = 'ADH';
                $type = 3;
            } elseif ($userName === $sanstha_code) {
                $role = 'DD';
                $type = 4;
            } else {
                // Unknown user suffix
                continue;
            }

            $this->saveSmsRecipient(
                $SmsNotificationRecipients,
                $user,
                $application_id,
                $sms_notify_id,
                $role,
                $type,
                $sanstha_code
            );
        }

    } else {
        $this->log(
            'Unsupported school level: ' . $medium,
            'debug'
        );
    }


    
// Get recipients for this application
$recipients = $SmsNotificationRecipients->find()
    ->select([
        'id',
        'mobile_number'
    ])
    ->where([
        'app_id' => $application_id,
        'sms_notify_id' => $sms_notify_id
    ])
    ->all();

$smsService = new SmsService();
$message = $sanstha_name.' संस्थेचा कर्मचारी मान्यता प्रस्ताव प्राप्त झाला आहे. प्रस्तावावर आवश्यक कार्यवाही करावी. -Sch Edu and Sports dept';
$templateId = "1177179491125288789";

foreach ($recipients as $recipient) {

    $mobileNumber = $recipient->mobile_number;
    
    if (empty($mobileNumber)) {
        continue;
    }

    try {
        $result = $smsService->sendUnicodeSms(
            $mobileNumber,
            $message,
            $templateId
        );

        // Update SMS recipient status if required
        $this->log(
            'SMS sent to ' . $sanstha_name . ' (' . $mobileNumber . '): ' . json_encode($result),
            'debug'
        );

    } catch (\Throwable $e) {

        $this->log(
            'SMS sending failed for ' . $mobileNumber . ': ' . $e->getMessage(),
            'error'
        );
    }
}


    return true;

}


public function sendSmsNotificationSave(
    $application_id,
    $sms_notify_id,
    $app_type = 'advertisement'
) {
    $this->disableAutoRender();

    $PostAdvertisementTable = TableRegistry::getTableLocator()
        ->get('PostAdvertisement');

    $UserTable = TableRegistry::getTableLocator()
        ->get('Users');

    $SmsNotificationRecipients = TableRegistry::getTableLocator()
        ->get('SmsNotificationRecipients');

    $SmsNotificationLog = TableRegistry::getTableLocator()
        ->get('SmsNotificationLog');

    // Fetch advertisement details
    $dataArr = $PostAdvertisementTable->find()
        ->select([
            'id',
            'institution_code',
            'institution_name',
            'is_primary',
            'secondary',
            'higher_secondary'
        ])
        ->where(['id' => $application_id])
        ->first();

    if (!$dataArr) {
        $this->log(
            'Advertisement not found: ' . $application_id,
            'error'
        );

        return false;
    }

    // Determine school level
    if ((int)$dataArr->secondary === 1) {
        $medium = 'Secondary';
    } elseif ((int)$dataArr->higher_secondary === 1) {
        $medium = 'Higher_Secondary';
    } elseif ((int)$dataArr->is_primary === 1) {
        $medium = 'Primary';
    } else {
        $medium = 'Not specified';
    }

    $sanstha_name = $dataArr->institution_name;
    $sanstha_code = (string) $dataArr->institution_code;

    // Institution code: first 4 characters
    $districtCode = substr(
        $sanstha_code,
        0,
        4
    );

    $userList = [];

    /*
     * SECONDARY
     */
      Log::debug('data test1');
      
    if ($medium === 'Secondary') {        
Log::debug('data S1');
        $userList = $UserTable->find()
            ->select([
                'id',
                'username',
                'role',
                'mobile',
                'email'
            ])
            ->where([
                'role' => 'district',
                'username LIKE' => $districtCode . 'EO02%'
            ])
            ->all()
            ->toArray();

        foreach ($userList as $user) {

            $userName = (string)$user->username;

            if (str_ends_with($userName, 'CLR')) {
                $role = 'CLR';
                $type = 1;
            } elseif (str_ends_with($userName, 'SUP')) {
                $role = 'SUP';
                $type = 2;
            } else {
                $role = 'EO';
                $type = 3;
            }

Log::debug('data S');

            $this->saveSmsRecipient(
                $SmsNotificationRecipients,
                $user,
                $application_id,
                $sms_notify_id,
                $role,
                $type,
                $sanstha_code
            );
        }

    /*
     * HIGHER SECONDARY
     */
    } elseif ($medium === 'Higher_Secondary') {

Log::debug('data HS1');
        $DistrictsTable = TableRegistry::getTableLocator()
            ->get('Districts');

        $RegionsTable = TableRegistry::getTableLocator()
            ->get('Regions');

        // Get region ID from district code
        $district = $DistrictsTable->find()
            ->select(['region_id'])
            ->where(['code' => $districtCode])
            ->first();

        $regionId = $district?->region_id;

        // Get region code
        $region = $regionId
            ? $RegionsTable->find()
                ->select(['code'])
                ->where(['id' => $regionId])
                ->first()
            : null;

        if (!$region) {
            $this->log(
                'Region not found for institution: ' . $sanstha_code,
                'error'
            );

            return false;
        }

        $regionCode = $region->code;

        $userList = $UserTable->find()
            ->select([
                'id',
                'username',
                'role',
                'mobile',
                'email'
            ])
            ->where([
                'role' => 'division',
                'username LIKE' => $regionCode . 'DD%'
            ])
            ->all()
            ->toArray();

        foreach ($userList as $user) {

            $userName = (string)$user->username;
            

            // Identify role
            if (str_ends_with($userName, 'CLRH')) {
                $role = 'CLR';
                $type = 1;
            } elseif (str_ends_with($userName, 'ADIH')) {
                $role = 'ADIH';
                $type = 2;
            } elseif (str_ends_with($userName, 'ADH')) {
                $role = 'ADH';
                $type = 3;
            } elseif ($userName === $sanstha_code) {
                $role = 'DD';
                $type = 4;
            } else {
                // Unknown user suffix
                continue;
            }

Log::debug('data HS');

            $this->saveSmsRecipient(
                $SmsNotificationRecipients,
                $user,
                $application_id,
                $sms_notify_id,
                $role,
                $type,
                $sanstha_code
            );
        }

    } else {
        $this->log(
            'Unsupported school level: ' . $medium,
            'debug'
        );
    }
  Log::debug('data test2');
    /*
 * SEND SMS TO RECIPIENTS
 */

// Get recipients for this application
$recipients = $SmsNotificationRecipients->find()
    ->select([
        'id',
        'mobile_number'
    ])
    ->where([
        'app_id' => $application_id,
        'sms_notify_id' => $sms_notify_id
    ])
    ->all();

$smsService = new SmsService();

$message = $sanstha_name.' या संस्थेकडून जाहिरात परवानगी मिळण्याबाबतचा प्रस्ताव प्राप्त झाला आहे. प्रस्तावाची नियमानुसार छाननी करून आवश्यक ती कार्यवाही करावी. -Sch Edu and Sports dept';
$templateId = "1177179388431592978";

foreach ($recipients as $recipient) {

    $mobileNumber = $recipient->mobile_number;
    
    if (empty($mobileNumber)) {
        continue;
    }

    try {
        $result = $smsService->sendUnicodeSms(
            $mobileNumber,
            $message,
            $templateId
        );

        // Update SMS recipient status if required
        $this->log(
            'SMS sent to ' . $sanstha_name . ' (' . $mobileNumber . '): ' . json_encode($result),
            'debug'
        );

    } catch (\Throwable $e) {

        $this->log(
            'SMS sending failed for ' . $mobileNumber . ': ' . $e->getMessage(),
            'error'
        );
    }
}


    return true;
}


private function saveSmsRecipient(
    $SmsNotificationRecipients,
    $user,
    $application_id,
    $sms_notify_id,
    $role,
    $type,
    $sanstha_code
) {
    // Avoid duplicate recipients for the same application
    $existingRecipient = $SmsNotificationRecipients->find()
        ->where([
            'app_id' => $application_id,
            'sms_notify_id' => $sms_notify_id,
            'userid' => $user->id,
            'role' => $role,
        ])
        ->first();

    if ($existingRecipient) {
        return true;
    }

 Log::debug('data sms recipiient success');
 
    $smsRecipient = $SmsNotificationRecipients->newEntity([
        'mobile_number' => $user->mobile,
        'email' => $user->email,
        'app_id' => $application_id,
        'sms_notify_id' => $sms_notify_id,
        'role' => $role,
        'role_type' => $type,
        'sanstha_code' => $sanstha_code,
        'userid' => $user->id,
        'created_at' => FrozenTime::now(),
    ]);

    if (!$SmsNotificationRecipients->save($smsRecipient)) {
        $this->log(
            'SMS recipient save failed: ' .
            json_encode($smsRecipient->getErrors()),
            'error'
        );

        return false;
    }

    return true;
}



public function thridpartytest()
{
    //$url = 'http://115.124.116.194:8083/restApp/empinfo/brands/27230400114';

    $url = 'http://10.48.165.134:8083/restApp/empinfo/brands/27230400114';

    $apiKey = '79d9d68451bbde0c532689655bfecc0cda5c72eca26e0cd0ec6744a187256fb6';

    $curl = curl_init();

    curl_setopt_array($curl, [
        CURLOPT_URL => $url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_ENCODING => '',
        CURLOPT_MAXREDIRS => 10,

        // Timeout settings
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_TIMEOUT => 120,

        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
        CURLOPT_CUSTOMREQUEST => 'GET',

        CURLOPT_HTTPHEADER => [
            'X-API-KEY: ' . $apiKey,
            'Accept: application/json',
        ],
    ]);

    $response = curl_exec($curl);

    // Get cURL information before closing
    $curlErrorNo = curl_errno($curl);
    $curlError = curl_error($curl);
    $httpCode = curl_getinfo($curl, CURLINFO_HTTP_CODE);
    $totalTime = curl_getinfo($curl, CURLINFO_TOTAL_TIME);

    curl_close($curl);

    // 1. cURL connection error
    if ($response === false || $curlErrorNo !== 0) {

        Log::error('Third Party API cURL Error: ' . $curlError);

        $result = [
            'status' => false,
            'http_code' => $httpCode,
            'error_code' => $curlErrorNo,
            'message' => 'Unable to connect to third party API',
            'error' => $curlError,
            'response_time' => $totalTime,
            'data' => null,
        ];

        $this->response = $this->response->withStatus(502);

        return $this->response
            ->withType('application/json')
            ->withStringBody(json_encode($result));
    }

    // 2. HTTP error handling
    if ($httpCode < 200 || $httpCode >= 300) {

        Log::error(
            'Third Party API HTTP Error: ' . $httpCode .
            ' Response: ' . $response
        );

        $result = [
            'status' => false,
            'http_code' => $httpCode,
            'message' => 'Third party API returned an HTTP error',
            'data' => null,
            'api_response' => $response,
        ];

        $this->response = $this->response->withStatus(502);

        return $this->response
            ->withType('application/json')
            ->withStringBody(json_encode($result));
    }

    // 3. JSON validation
    $jsonData = json_decode($response, true);

    if (json_last_error() !== JSON_ERROR_NONE) {

        Log::error(
            'Third Party API Invalid JSON: ' . json_last_error_msg()
        );

        $result = [
            'status' => false,
            'http_code' => $httpCode,
            'message' => 'Invalid JSON response from third party API',
            'error' => json_last_error_msg(),
            'data' => null,
        ];

        $this->response = $this->response->withStatus(502);

        return $this->response
            ->withType('application/json')
            ->withStringBody(json_encode($result));
    }

    // 4. Success response
    $result = [
        'status' => true,
        'http_code' => $httpCode,
        'message' => 'API data fetched successfully',
        'response_time' => $totalTime,
        'data' => $jsonData,
    ];

    return $this->response
        ->withType('application/json')
        ->withStringBody(json_encode($result));
}


public function processVacacySinglePublish(){
        $this->request->allowMethod(['post', 'ajax']);
        $data = $this->request->getData();
        $stTime = time();
        $user = $this->request->getAttribute('identity');


        $postAdvertisementId =
            $data['post_advertisement_id'] ?? null;

        $vacancies =
            $data['vacancies'] ?? [];
        $schoolLevelInput = $data['school_level'] ?? '';
        $schoolLevel = is_scalar($schoolLevelInput)
            ? $this->normalizeAdvertisementSchoolLevel((string)$schoolLevelInput)
            : null;

        $requiredFiles = [
            'advApprovelFile' => 'adv_approval',
            'advertisementFile' => 'advertisement',
        ];
        $uploadedFiles = [];
        foreach ($requiredFiles as $field => $documentType) {
            $file = $data[$field] ?? null;
            if (!$file instanceof \Psr\Http\Message\UploadedFileInterface || $file->getError() !== UPLOAD_ERR_OK) {
                return $this->response
                    ->withType('application/json')
                    ->withStatus(400)
                    ->withStringBody(json_encode([
                        'success' => false,
                        'message' => 'Please upload the required PDF: ' . $field
                    ]));
            }

            $fileSize = (int)$file->getSize();
            $tmpPath = (string)$file->getStream()->getMetadata('uri');
            $header = is_file($tmpPath) ? file_get_contents($tmpPath, false, null, 0, 1024) : false;
            $mimeType = is_file($tmpPath) ? (new \finfo(FILEINFO_MIME_TYPE))->file($tmpPath) : false;
            if (
                $fileSize < 1 ||
                $fileSize > 2 * 1024 * 1024 ||
                $header === false ||
                strpos($header, '%PDF-') === false ||
                $mimeType !== 'application/pdf'
            ) {
                return $this->response
                    ->withType('application/json')
                    ->withStatus(400)
                    ->withStringBody(json_encode([
                        'success' => false,
                        'message' => 'Each required document must be a valid PDF no larger than 2 MB: ' . $field
                    ]));
            }

            $uploadedFiles[$field] = [
                'size' => $fileSize,
                'tmp_path' => $tmpPath,
                'document_type' => $documentType,
            ];
        }
            
          if (empty($vacancies)) {

                return $this->response
                    ->withType('application/json')
                    ->withStatus(400)
                    ->withStringBody(json_encode([
                        'success' => false,
                        'message' => 'Please select at least one vacancy'
                    ]));
            }

        if ($schoolLevel === null) {
            return $this->response
                ->withType('application/json')
                ->withStatus(400)
                ->withStringBody(json_encode([
                    'success' => false,
                    'message' => 'Select a valid school level.'
                ]));
        }

        $storedFileKeys = [];
        $storage = null;
        try {
            $config = Configure::read('ESDL');
            $bucketPath = $config['mode'] . '/staff/post_advertisement';
            $storage = new EsdlStorageService();
            foreach ($uploadedFiles as $field => $upload) {
                $renamedFile = new UploadedFile(
                    $upload['tmp_path'],
                    $upload['size'],
                    UPLOAD_ERR_OK,
                    $upload['document_type'] . '_' . bin2hex(random_bytes(8)) . '.pdf',
                    'application/pdf'
                );
                $storedFileKeys[$field] = $storage->upload($renamedFile, $bucketPath);
            }
        } catch (\Throwable $exception) {
            if ($storage) {
                foreach ($storedFileKeys as $storedFileKey) {
                    try {
                        $storage->delete($storedFileKey);
                    } catch (\Throwable $cleanupException) {
                        Log::error('Unable to clean up single-publish PDF: ' . $cleanupException->getMessage());
                    }
                }
            }
            Log::error('Single-publish PDF upload failed: ' . $exception->getMessage());
            return $this->response
                ->withType('application/json')
                ->withStatus(500)
                ->withStringBody(json_encode([
                    'success' => false,
                    'message' => 'Unable to save the uploaded PDFs. Please retry.'
                ]));
        }
            

         
        $PostData = [
                'institution_code' => $user->Sanstha->code,
                'institution_name'    => $user->Sanstha->name,
                'status'    =>'approved',
                'created_by'   => $this->user_id,
                'created_at'   => $stTime,
                'remarks' => $data['remarks'] ?? null,
                'is_direct_approved' => 1,
                'is_primary' => $schoolLevel === 'primary'? 1 : 0,
                'secondary' => $schoolLevel === 'secondary'? 1 : 0,
                'higher_secondary' => $schoolLevel === 'higher_secondary'? 1 : 0,
                'approval_letter' => $storedFileKeys['advApprovelFile'],
                'advertisement_file' => $storedFileKeys['advertisementFile'],
            ];

         $PostAdvertisementTable = TableRegistry::getTableLocator()->get('PostAdvertisement'); 
         $transfer = $PostAdvertisementTable->newEmptyEntity();
         $transfer = $PostAdvertisementTable->patchEntity($transfer, $PostData);

            if ($transfer->hasErrors()) {
             foreach ($storedFileKeys as $storedFileKey) {
                 $storage->delete($storedFileKey);
             }
                return $this->response
                    ->withType('application/json')
                    ->withStringBody(json_encode([
                        'success' => false,
                        'message' => 'Unable to upload file - Personal Recognition Document'
                    ]));
                    //throw new BadRequestException(json_encode($transfer->getErrors()));
            }

            if ($PostAdvertisementTable->save($transfer)) {
                $post_advertisement_id = $transfer->id;
               
                foreach ($vacancies as $vacancy) {
                      $vacancyId =
                            $vacancy['vacancy_id'] ?? null;

                       $category =
                            $vacancy['category'] ?? null;


                        if (!$vacancyId || !$category) {

                            continue;
                        }

                        $DdoVacantMasterTable = TableRegistry::getTableLocator()->get('DdoVacantMaster');
               
                                // Check if the post_id already exists in ddo_vacant_master
                            $existingEntity = $DdoVacantMasterTable->find()
                                            ->where(['id' => $vacancyId])
                                            ->first();

                            // echo '<pre/>';print_r($PostAdvertisementTable);exit;              

                            if ($existingEntity) {
                            
                                $schoolsTable = TableRegistry::getTableLocator()->get('Schools');
                                $schools = $schoolsTable->find()->where(['udise_code' => $existingEntity->school_udise_code])
                                            ->first();
            
                                $vacancyData = [
                                    'post_advertisement_id' => $post_advertisement_id,
                                    'school_udise_code'    => $existingEntity->school_udise_code,
                                    'school_name'    => $schools->school_name,
                                    'post_id'   => $vacancyId,
                                    'post_code'   => $existingEntity->post_id,
                                    'post_name'   => $existingEntity->post_name,
                                    'prefix'   => $existingEntity->prefix,
                                    'highest_class' => $schools->highest_class ?? null,
                                    'category'   => $vacancy['category']
                                ];
                            $PostAdvertisementVacanciesTable = TableRegistry::getTableLocator()->get('PostAdvertisementVacancies'); 
                            $transferVacancies = $PostAdvertisementVacanciesTable->newEntity($vacancyData);

                            if ($PostAdvertisementVacanciesTable->save($transferVacancies)) {
                                $insertId = $transferVacancies->id; // grab new id if needed
                            } else {
                                debug($transferVacancies->getErrors()); // see why it failed
                            }

                } 

                
                }

                $this->createAdvertisementAudit(
                    (int)$post_advertisement_id,
                    $this->user_id ? (int)$this->user_id : null,
                    'submitted',
                    null,
                    'pending',
                    'Advertisement application Already submitted',
                    1
                );

               
             return $this->response
                ->withType('application/json')
                ->withStringBody(json_encode([
                    'success' => true,
                    'message' => 'Application forwarded successfully'
                ]));

               // throw new BadRequestException('Unable to save staff transfer');
            }

            foreach ($storedFileKeys as $storedFileKey) {
                $storage->delete($storedFileKey);
            }
            return $this->response
                ->withType('application/json')
                ->withStatus(422)
                ->withStringBody(json_encode([
                    'success' => false,
                    'message' => 'Unable to save advertisement application.',
                    'errors' => $transfer->getErrors()
                ]));

       

    }


    public function postSummary()
    {
        $this->Authorization->skipAuthorization();
        $this->viewBuilder()->setLayout('recruit-sanstha');

        $schoolsTable = TableRegistry::getTableLocator()->get('Schools');
        $schools = $schoolsTable->find()
                    ->select(['udise_code', 'school_name', 'highest_class'])
                    ->where(['sanstha_code' => $this->username])
                    ->distinct(['udise_code'])
                    ->orderBy([
                        'udise_code' => 'ASC',
                        'school_name' => 'ASC'
                    ])
                    ->all();

        Log::debug('postSummary loaded ' . $schools->count() . ' schools.');

        $connection = ConnectionManager::get('default');
        $academicYearRows = $connection->execute(
            'SELECT DISTINCT n.ac_year
            FROM nonteaching_sanch_post_master n
            WHERE EXISTS (
                SELECT 1
                FROM schools s
                WHERE s.sanstha_code = ?
                    AND CAST(s.udise_code AS VARCHAR) = n.schcd
            )
            ORDER BY n.ac_year DESC',
            [$this->username]
        )->fetchAll('assoc');
        $academicYears = array_map(
            static function (array $row): string {
                return (string)$row['ac_year'];
            },
            $academicYearRows
        );

        if ($academicYears === []) {
            $now = FrozenTime::now();
            $yearStart = (int)$now->format('Y');
            if ((int)$now->format('n') < 4) {
                $yearStart--;
            }
            $academicYears[] = sprintf(
                '%d-%02d',
                $yearStart,
                ($yearStart + 1) % 100
            );
        }

        $academicYearInput = $this->request->getQuery('academic_year');
        $isAcademicYearValid = $academicYearInput === null;
        $academicYear = $academicYears[0];
        if ($academicYearInput !== null) {
            $requestedAcademicYear = is_scalar($academicYearInput)
                ? trim((string)$academicYearInput)
                : '';
            $isAcademicYearValid = in_array($requestedAcademicYear, $academicYears, true);
            if ($isAcademicYearValid) {
                $academicYear = $requestedAcademicYear;
            }
        }

        $summaries = [
            'secondary' => [],
            'higher_secondary' => []
        ];

        foreach ($schools as $school) {

            $highestClass = (int)($school->highest_class ?? 0);

            $row = [
                'udise_code' => (string)$school->udise_code,
                'school_name' => $school->school_name,
                'highest_class' => $highestClass,
                'sanctioned' => ['lab' => 0, 'lib' => 0, 'clerk' => 0],
                'working' => ['lab' => 0, 'lib' => 0, 'clerk' => 0]
            ];

            $prefix = $highestClass === 12 ? 'HS' : 'S';
            foreach ($this->getSchoolPostStrength(
                (string)$school->udise_code,
                $academicYear,
                $prefix
            ) as $post) {

                $postName = mb_strtolower((string)($post['post_name'] ?? ''), 'UTF-8');

                $category = null;

                if (strpos($postName, 'lab') !== false || strpos($postName, 'प्रयोगशाला') !== false) {
                    $category = 'lab';
                } elseif (strpos($postName, 'lib') !== false || strpos($postName, 'ग्रंथ') !== false) {
                    $category = 'lib';
                } elseif (strpos($postName, 'clerk') !== false || strpos($postName, 'लिपीक') !== false) {
                    $category = 'clerk';
                }

                if ($category !== null) {
                    $row['sanctioned'][$category] += (int)($post['sanctioned_posts'] ?? 0);
                    $row['working'][$category] += (int)($post['working_posts'] ?? 0);
                }
            }

            // Class 12: add to BOTH arrays
            if ($highestClass === 12) {
                $summaries['secondary'][] = $this->buildSchoolPostSummaryRow(
                    $school,
                    $highestClass,
                    'S',
                    $academicYear
                );
                $summaries['higher_secondary'][] = $row;
               
                
            } elseif ($highestClass <= 10) {
                // Class 10 or below: Secondary only
                $summaries['secondary'][] = $row;
            }
        }

        $this->set('summaries', $summaries);
        $this->set('academicYear', $academicYear);
        $this->set('academicYears', $academicYears);
        $this->set('isAcademicYearValid', $isAcademicYearValid);
    }

    private function buildSchoolPostSummaryRow(
        object $school,
        int $highestClass,
        string $prefix,
        $year
    ): array {
        $row = [
            'udise_code' => (string)$school->udise_code,
            'school_name' => $school->school_name,
            'highest_class' => $highestClass,
            'sanctioned' => ['lab' => 0, 'lib' => 0, 'clerk' => 0],
            'working' => ['lab' => 0, 'lib' => 0, 'clerk' => 0]
        ];

        foreach ($this->getSchoolPostStrength(
            (string)$school->udise_code,
            $year,
            $prefix
        ) as $post) {
            $postName = mb_strtolower((string)($post['post_name'] ?? ''), 'UTF-8');
            $category = null;

            if (strpos($postName, 'lab') !== false || strpos($postName, 'प्रयोगशाला') !== false) {
                $category = 'lab';
            } elseif (strpos($postName, 'lib') !== false || strpos($postName, 'ग्रंथ') !== false) {
                $category = 'lib';
            } elseif (strpos($postName, 'clerk') !== false || strpos($postName, 'लिपીક') !== false) {
                $category = 'clerk';
            }

            if ($category !== null) {
                $row['sanctioned'][$category] += (int)($post['sanctioned_posts'] ?? 0);
                $row['working'][$category] += (int)($post['working_posts'] ?? 0);
            }
        }

        return $row;
    }


    public function shalarthRecognitionList()
    {
      
        $mnp_npTable = TableRegistry::getTableLocator()->get('MnpNps');
        $mnp_nps = $mnp_npTable->find()->all();
        $districtTable = TableRegistry::getTableLocator()->get('Districts');
        $districts = $districtTable->find()->all();
        $regionTable = TableRegistry::getTableLocator()->get('Regions');
        $regions = $regionTable->find()->all();

        $user = $this->request->getAttribute('identity');
        $fullName = $this->request->getAttribute('identity')?->get('full_name');
        $mobileNumber = $this->request->getAttribute('identity')?->get('mobile');
        $minority_sanstha = $user->Sanstha->minority_sanstha;
        $sanstha_minority_name = $user->Sanstha->sanstha_minority_name;
       
        $vacancyReasons = [
                1 => 'सेवानिवृत्ती (Retirement)',
                2 => 'बदली (Transfer)',
                3 => 'सेवासमाप्ती / बडतर्फी',
                4 => 'नवीन पदनिर्मिती',
                5 => 'मृत्यू (Death)',
                6 => 'पदोन्नती (Promotion)',
            ];

        $this->Authorization->skipAuthorization();
        $this->viewBuilder()->setLayout('recruit-sanstha');

        $schoolsTable = TableRegistry::getTableLocator()->get('Schools');

        $schools = $schoolsTable->find()->where(['sanstha_code' => $this->username])
            ->all();

        $casteCategoriesTable = TableRegistry::getTableLocator()->get('CasteCategories');
        $casteCategoriesDetails = $casteCategoriesTable->find()->all();

       
        $horizontalCategoriesTable = TableRegistry::getTableLocator()->get('HorizontalCategories');
        $horizontalCategoriesDetails = $horizontalCategoriesTable->find()->all();
 
              
        $postAdvertisementVacanciesTable = $this->fetchTable('PostAdvertisementVacancies');

        $ng2g = $postAdvertisementVacanciesTable->find()
            ->select([
                'id' => 'PostAdvertisementVacancies.id',
                'post_name' => 'PostAdvertisementVacancies.post_name',
                'school_name' => 'PostAdvertisementVacancies.school_name',
                'udise_code' => 'PostAdvertisementVacancies.school_udise_code',
                'post_id' => 'PostAdvertisementVacancies.post_id',
                'category' => 'PostAdvertisementVacancies.category',
                'pay_scale' => 'PostAdvertisementVacancies.pay_scale',
                'post_advertisement_id' => 'PostAdvertisementVacancies.post_advertisement_id',
                'status' => 'SOA.status',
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
                'PostAdvertisement.institution_code' => $this->username
            ])    
            ->order([
                'PostAdvertisement.created_at' => 'DESC',
                'PostAdvertisementVacancies.id' => 'ASC'
            ])
            ->all();

        //$payScalesTable = TableRegistry::getTableLocator()->get('PayScales');                   
        //$payScalesDetails = $payScalesTable->find()->all();
        $payScalesDetails = [
                            'librarian'=>14000,
                            'laboratory_assistant'=>12000,
                            'junior_clerk'=>10000];
        $matrimonial = [
            'Single',
            'Married',
            'Divorced',
        ] ;                   

    
        $postKey = 'junior_clerk';

        $this->set('ng2g', $ng2g);
        $this->set('schools', $schools);
        $this->set('casteCategories', $casteCategoriesDetails); 
        $this->set('horizontalCategories', $horizontalCategoriesDetails);  
        $this->set('mnp_nps', $mnp_nps);
        $this->set('districts', $districts);
        $this->set('regions', $regions);
        $this->set('postKey', $postKey);
        $this->set('payScales', $payScalesDetails);
        $this->set('matrimonial', $matrimonial);
        $this->set('minority_sanstha', $minority_sanstha);
        $this->set('vacancyReasons', $vacancyReasons);
    }


    
    public function encryptNic($data,$secretKey){

        $method = "AES-256-CBC";

        $key = hash('sha256',$secretKey,true);
        $iv = substr(hash('sha256',$secretKey),0,16);

        $encrypted = openssl_encrypt(json_encode($data),$method,$key,OPENSSL_RAW_DATA,$iv);

        return base64_encode($encrypted);
    }

    public function decryptNic($encrypted,$secretKey){

        $method = "AES-256-CBC";

        $key = hash('sha256',$secretKey,true);
        $iv = substr(hash('sha256',$secretKey),0,16);

        $decrypted = openssl_decrypt(base64_decode($encrypted),$method,$key,OPENSSL_RAW_DATA,$iv);

        return json_decode($decrypted,true);
    }


    
public function saveShalarthStaffOnboarding()
    {
        $this->request->allowMethod(['post', 'ajax']);
        $this->disableAutoRender();

        $data = $this->request->getData();

        $sansthaDate = $data['sansthaDate'] ?? null;
        $appointmentOrderDate = $data['appointmentOrderDate'] ?? null;
        $isValidDate = static function ($date): bool {
            return is_string($date) &&
                preg_match('/^\d{4}-\d{2}-\d{2}$/D', $date) === 1 &&
                checkdate(
                    (int)substr($date, 5, 2),
                    (int)substr($date, 8, 2),
                    (int)substr($date, 0, 4)
                );
        };
        if (
            !$isValidDate($sansthaDate) ||
            !$isValidDate($appointmentOrderDate) ||
            $appointmentOrderDate < $sansthaDate
        ) {
            return $this->advertisementJsonResponse([
                'success' => false,
                'message' => 'Enter a valid appointment date on or after the Sanstha date.',
            ], 400);
        }

        $ageValidationError = $this->validateOriginalCategoryAge($data, $appointmentOrderDate);
        if ($ageValidationError !== null) {
            return $this->advertisementJsonResponse([
                'success' => false,
                'message' => $ageValidationError,
            ], 400);
        }

        $isRelaxedAppointmentPeriod =
            $appointmentOrderDate >= '2025-04-04' &&
            $appointmentOrderDate <= '2026-07-16';

        $sscFile = $data['sscFile'] ?? null;
        if (
            !($sscFile instanceof \Psr\Http\Message\UploadedFileInterface) ||
            $sscFile->getError() !== UPLOAD_ERR_OK
        ) {
            return $this->advertisementJsonResponse([
                'success' => false,
                'message' => 'SSC document is mandatory.',
            ], 400);
        }

        if (!$isRelaxedAppointmentPeriod) {
            $hscFile = $data['hscFile'] ?? null;
            if (
                !($hscFile instanceof \Psr\Http\Message\UploadedFileInterface) ||
                $hscFile->getError() !== UPLOAD_ERR_OK
            ) {
                return $this->advertisementJsonResponse([
                    'success' => false,
                    'message' => 'HSC document is mandatory for appointments outside 04/04/2025 to 16/07/2026.',
                ], 400);
            }
        }

       

        $staffId = filter_var($data['staffId'] ?? null, FILTER_VALIDATE_INT);
        if ($staffId === false || $staffId < 1) {
            return $this->advertisementJsonResponse([
                'success' => false,
                'message' => 'A valid vacant post is required.',
            ], 400);
        }
        $data['staffId'] = $staffId;

        // Skip caste certificate and validity for General category
        if ((string)($data['originalCategory'] ?? '') === '1') {
            unset(
                $data['casteCertificate'],
                $data['casteValidity']
            );
        }

        $appointmentsTable = $this->fetchTable('StaffOnboardingAppointments');
        $existingAppointment = $appointmentsTable->find()
            ->select(['id', 'staff_id'])
            ->where(['staff_id' => $staffId])
            ->order(['id' => 'DESC'])
            ->first();

        if ($existingAppointment !== null) {
            return $this->advertisementJsonResponse([
                'success' => true,
                'status' => true,
                'message' => 'Staff onboarding was already submitted.',
                'data' => [
                    'id' => $existingAppointment->id,
                    'staff_id' => $existingAppointment->staff_id,
                ],
            ]);
        }

        $connection = $appointmentsTable->getConnection();
        $wasAutoQuotingEnabled = $connection->getDriver()->isAutoQuotingEnabled();
        $connection->getDriver()->enableAutoQuoting();
        $createdApprovalFilePath = null;

        try {

            $appointment = $connection->transactional(function () use (
                $appointmentsTable,
                $data,
                $appointmentOrderDate,
                &$createdApprovalFilePath
            ) {

                /*
                * -----------------------------------------
                * 1. Main Appointment Data
                * -----------------------------------------
                */

                $rosterValue = $data['courtRoster'] ?? null;
                $courtOrderValue = $data['courtOrder'] ?? null;
                $candidateName = trim((string)($data['candidate_firstname'] ?? '') . ' ' . trim((string)($data['candidate_middlename'] ?? '')) . ' ' . trim((string)($data['candidate_lastname'] ?? '')));

                $roster = in_array((string)$rosterValue, ['1', 'true', 'yes', 'on'], true);
                $courtOrder = in_array((string)$courtOrderValue, ['1', 'true', 'yes', 'on'], true);
                

                $appointment = $appointmentsTable->newEntity([
                    'staff_id' => $data['staffId'] ?? null,
                    'candidate_firstname' => $data['candidate_firstname'] ?? null,
                    'candidate_lastname' => $data['candidate_lastname'] ?? null,
                    'candidate_middlename' => $data['candidate_middlename'] ?? null,   
                    'candidate_name' => $candidateName,
                    'nominee_name_1' => $data['nominee_name_1'] ?? null,
                    'nominee_address_1' => $data['nominee_address_1'] ?? null,    
                    'nominee_dob_1' => $data['nominee_dob_1'] ?? null,
                    'relationship_1' => $data['relationship_1'] ?? null,
                    'percentage_1' => 100,

                    'appointment_date' => !empty($data['appointmentDate'])
                        ? date(
                            'Y-m-d H:i:s',
                            strtotime($data['appointmentDate'])
                        )
                        : null,

                    'pan_number' => $data['panNumber'] ?? null,
                    'aadhar_number' => $data['aadharNumber'] ?? null,
                    'headmastername' => $data['headmastername'] ?? null,
                    'heademail' => $data['heademail'] ?? null,
                    'headmobilenumber' => $data['headmobilenumber'] ?? null,

                    'gender' => $data['gender'] ?? null,
                    'dob_date' => $data['dob_date'] ?? null,
                    'gender' => $data['gender'] ?? null,
                    'candidate_name' => $candidateName,
                    'candidateemail' => $data['candidateemail'] ?? null,
                    'candidatemobile' => $data['candidatemobile'] ?? null,
                    'pay_scale' => $data['pay_scale'] ?? null,
                    'graduate_degree' => $data['degree'] ?? null,
                    'matrimonial_status' => $data['matrimonial_status'] ?? null,
                    'post_graduate_degree' => $data['post_graduate_degree'] ?? null,
                    'original_category' => !empty($data['originalCategory'])
                        ? (int)$data['originalCategory']
                        : null,

                    'appointment_category' => !empty($data['appointmentCategory'])
                        ? (int)$data['appointmentCategory']
                        : null,

                    'horizontal_category' => isset($data['horizontalCategory'])
                                            && $data['horizontalCategory'] !== ''
                                                ? (int)$data['horizontalCategory']
                                                : null,
                    'period' => $data['period'] ?? null,
                    'period2324' => $data['period2324'] ?? null,
                    'status' => 'submitted',
                    'roster' => $roster,
                    'court_order' => $courtOrder,
                    'court_order_petition_number' => $data['courtOrderPetitionNumber'] ?? null,
                    'court_order_date' => $data['courtOrderDate']?? null,
                    'sanstha_date' => !empty($data['sansthaDate'])
                        ? $data['sansthaDate']
                        : null,
                    'appointment_order_date' => $appointmentOrderDate,
                    'sanstha_no' => $data['sansthaNo'] ?? null,
                    'aadesh_date' => !empty($data['aadeshDate'])
                        ? $data['aadeshDate']
                        : null,
                    'aadesh_no' => $data['aadeshNo'] ?? null,
                    'individual_order_date' => !empty($data['IndividualaadeshDate'])
                        ? $data['IndividualaadeshDate']
                        : null,
                    'individual_order_no' => $data['IndividualaadeshNo'] ?? null,
                    'shalarth_status' => 1,
                    'compassionate_appointment' => $data['compassionate_appointment'] ?? 0,
                    'institution_additional_type' => $data['institutionAdditionalType'] ?? 0,
                    'minority_certificate_date' => $data['minority_certificate_date'] ?? null,
                    'minority_certificate_no' => $data['minority_certificate_no'] ?? null,
                    'vacancy_reason' => $data['vacancy_reason'] ?? null,
                    'compassionate_appt_requested' => $data['compassionate_appointment_requested']
                        ?? $data['compassionateAppointmentRequested']
                        ?? 0,
                    
                ]);

                $schemaColumns = $appointmentsTable->getSchema()->columns();
                error_log('ONBOARDING SCHEMA CHECK: ' . print_r([
                    'sanstha_date' => in_array('sanstha_date', $schemaColumns, true),
                    'appointment_order_date' => in_array('appointment_order_date', $schemaColumns, true),
                    'sanstha_no'   => in_array('sanstha_no', $schemaColumns, true),
                    'aadesh_date'  => in_array('aadesh_date', $schemaColumns, true),
                    'aadesh_no'    => in_array('aadesh_no', $schemaColumns, true),
                ], true));
                
                /*
                * -----------------------------------------
                * 2. Validate Main Data
                * -----------------------------------------
                */

                if ($appointment->hasErrors()) {
                    throw new \RuntimeException(
                        json_encode($appointment->getErrors())
                    );
                }


                /*
                * -----------------------------------------
                * 3. Documents
                * -----------------------------------------
                */

                $documentFields = [
                    'sscFile' => 'ssc',
                    'hscFile' => 'hsc',
                    'graduateFile' => 'graduate',
                    'postGraduateFile' => 'post_graduate',
                    'advApprovelFile' => 'adv_approval',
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
                    'periodFile' => 'periodFile',
                    'period2324File' => 'period2324File',
                    'individualOrderFile' => 'individual_order',
                    'minorityCertificateFile' => 'minority_certificate',
                    'compassionateAppointmentFile' => 'compassionate_appointment',
                    'institutionAdditionalTypeFile' => 'institution_additional_type',
                ];


                $documents = [];

                foreach ($documentFields as $formField => $documentType) {

                    if (
                        !isset($data[$formField]) ||
                        empty($data[$formField])
                    ) {
                        continue;
                    }

                    $file = $data[$formField];

                    /*
                    * CakePHP UploadedFileInterface
                    */
                    if ($file instanceof \Psr\Http\Message\UploadedFileInterface) {

                        if ($file->getError() !== UPLOAD_ERR_OK) {
                            continue;
                        }

                        $originalName = $file->getClientFilename();

                        $extension = pathinfo(
                            $originalName,
                            PATHINFO_EXTENSION
                        );

                        $fileName = uniqid(
                            $documentType . '_',
                            true
                        ) . ($extension ? '.' . $extension : '');

                        $uploadPath = WWW_ROOT . 'uploads' .
                            DS . 'staff' .
                            DS . $data['staffId'];

                        if (!is_dir($uploadPath)) {
                            mkdir(
                                $uploadPath,
                                0775,
                                true
                            );
                        }

                        $filePath = $uploadPath . DS . $fileName;

                        $file->moveTo($filePath);

                        $relativePath =
                            'uploads/staff/' .
                            $data['staffId'] .
                            '/' .
                            $fileName;

                        $documents[] = [
                            'document_type' => $documentType,
                            'file_name' => $fileName,
                            'original_name' => $originalName,
                            'file_path' => $relativePath,
                            'file_size' => $file->getSize(),
                            'mime_type' => $file->getClientMediaType()
                        ];
                    }
                }

                $hasApprovalDocument = false;
               /* foreach ($documents as $document) {
                    if ($document['document_type'] === 'adv_approval') {
                        $hasApprovalDocument = true;
                        break;
                    }
                }*/

                /*if (!$hasApprovalDocument) {
                    $staffId = filter_var($data['staffId'] ?? null, FILTER_VALIDATE_INT);
                    if ($staffId === false || $staffId < 1) {
                        throw new \RuntimeException('Missing or invalid staff id for the advertisement approval document.');
                    }

                    $stageDoc = $this->getApprovedAdvertisementApprovalDocument($staffId);
                    $normalizedStageDoc = str_replace('\\', '/', $stageDoc);
                    if (
                        preg_match('#(^|/)\.\.?(/|$)#', $normalizedStageDoc) ||
                        preg_match('#^[a-z][a-z0-9+.-]*://#i', $normalizedStageDoc) ||
                        preg_match('#^[a-z]:/#i', $normalizedStageDoc)
                    ) {
                        throw new \RuntimeException('The approved advertisement document path is invalid.');
                    }

                    $relativeStageDoc = ltrim($normalizedStageDoc, '/');
                    $localStageDoc = realpath(WWW_ROOT . str_replace('/', DS, $relativeStageDoc));
                    $webRoot = realpath(WWW_ROOT);
                    if (
                        $localStageDoc !== false &&
                        $webRoot !== false &&
                        str_starts_with($localStageDoc, $webRoot . DS) &&
                        is_file($localStageDoc)
                    ) {
                        $approvalContents = file_get_contents($localStageDoc);
                        if ($approvalContents === false) {
                            throw new \RuntimeException('Unable to read the approved advertisement document.');
                        }
                    } else {
                        $approvalContents = (new EsdlStorageService())->getContents($stageDoc);
                    }

                    if (!str_starts_with($approvalContents, '%PDF-')) {
                        throw new \RuntimeException('The approved advertisement document is not a valid PDF.');
                    }

                    $uploadPath = WWW_ROOT . 'uploads' . DS . 'staff' . DS . $staffId;
                    if (!is_dir($uploadPath) && !mkdir($uploadPath, 0775, true) && !is_dir($uploadPath)) {
                        throw new \RuntimeException('Unable to create the staff document upload directory.');
                    }

                    $fileName = 'adv_approval_' . bin2hex(random_bytes(8)) . '.pdf';
                    $createdApprovalFilePath = $uploadPath . DS . $fileName;
                    if (file_put_contents($createdApprovalFilePath, $approvalContents, LOCK_EX) === false) {
                        throw new \RuntimeException('Unable to save the approved advertisement document.');
                    }

                    $documents[] = [
                        'document_type' => 'adv_approval',
                        'file_name' => $fileName,
                        'original_name' => basename($relativeStageDoc) ?: 'advertisement_approval.pdf',
                        'file_path' => 'uploads/staff/' . $staffId . '/' . $fileName,
                        'file_size' => strlen($approvalContents),
                        'mime_type' => 'application/pdf',
                    ];
                }*/

                /*
                * -----------------------------------------
                * 4. Attach Documents
                * -----------------------------------------
                */

                $documentsTable = $appointmentsTable
                    ->getAssociation('StaffOnboardingDocuments')
                    ->getTarget();

                $appointment->set(
                    'staff_onboarding_documents',
                    array_map(
                        fn (array $document) => $documentsTable->newEntity($document),
                        $documents
                    )
                );


                /*
                * -----------------------------------------
                * 5. Save Appointment + Documents
                * -----------------------------------------
                */
                $connection = $appointmentsTable->getConnection();
                $dbInfo = $connection->execute(
                    'SELECT current_database() AS db, current_schema() AS schema'
                )->fetch('assoc');

                Log::write('error', 'ONBOARDING DB CONNECTION: ' . print_r(
                    $dbInfo,
                    true
                ));

                Log::write('error', 'ONBOARDING SCHEMA CHECK: ' . print_r([
                    'columns' => $appointmentsTable->getSchema()->columns(),

                    'dirty_fields' => $appointment->getDirty(),

                    'sanstha_date' => $appointment->get('sanstha_date'),
                    'appointment_order_date' => $appointment->get('appointment_order_date'),
                    'sanstha_no'   => $appointment->get('sanstha_no'),
                    'aadesh_date'  => $appointment->get('aadesh_date'),
                    'aadesh_no'    => $appointment->get('aadesh_no'),
                ], true));

                if (!$appointmentsTable->save($appointment, [
                    'associated' => [
                        'StaffOnboardingDocuments'
                    ]
                ])) {

                    throw new \RuntimeException(
                        json_encode(
                            $appointment->getErrors()
                        )
                    );
                }


                return $appointment;
            });


            $identity = $this->request->getAttribute('identity');
            $sansthaName = (string)$identity->Sanstha->name;
            $sansthaCode = (string)$identity->Sanstha->code;


            $dataSMSLog = [
                        'sms_template_id' => 1,
                        'text' => 'Your application has been approved.',
                        'sender' => 'SYSTEM',
                        'status' => '0',
                        'created_by' => $this->request->getAttribute('identity')?->getIdentifier(),
                        'application_id' => $appointment->id,
                         'institution_code' => $sansthaCode,
                        'institution_name' => $sansthaName,
                        'post_id' => $appointment->staff_id,
                        'module_name' => 'application',
                        'application_date'=> FrozenTime::now(),
                    ]; 

                $smsService = new SmsNotificationService();
                $result = $smsService->logSms($dataSMSLog);
                

            /*
            * -----------------------------------------
            * Success Response
            * -----------------------------------------
            */

            $this->response = $this->response
                ->withType('application/json');

            return $this->response->withStringBody(
                json_encode([
                    'success' => true,
                    'status' => true,
                    'message' => 'Staff onboarding saved successfully',
                    'data' => [
                        'id' => $appointment->id,
                        'staff_id' => $appointment->staff_id
                    ]
                ])
            );


        } catch (\Throwable $e) {
            if ($createdApprovalFilePath !== null && is_file($createdApprovalFilePath)) {
                unlink($createdApprovalFilePath);
            }

            Log::error(
                'saveShalarthStaffOnboarding failed (' . get_class($e) . '): ' . $e->getMessage()
            );

            $this->response = $this->response
                ->withStatus(500)
                ->withType('application/json');

            $errorResponse = [
                'status' => false,
                'message' => 'Unable to save staff onboarding',
            ];
            if (Configure::read('debug')) {
                $errorResponse['error'] = $e->getMessage();
            }

            return $this->response->withStringBody(json_encode($errorResponse));
        } finally {
            if (!$wasAutoQuotingEnabled) {
                $connection->getDriver()->disableAutoQuoting();
            }
        }
    }




    
public function checkInstitutionCodeType()
{
    echo "hello";
    $connection = \Cake\Datasource\ConnectionManager::get('default');

    $result = $connection->execute("
        SELECT
            column_name,
            data_type,
            character_maximum_length
        FROM information_schema.columns
        WHERE table_name = 'sms_notification_recipients'
        AND column_name = 'sanstha_code'
    ")->fetch('assoc');

    print_r($result);
    die;
}


public function createDummyData(): Response
{
    $this->Authorization->skipAuthorization();
    $this->request->allowMethod(['post']);


    // 1. Validate request inputs
    $schoolCodeInput = $this->request->getData('school_code');
    $schoolCode = is_scalar($schoolCodeInput)
        ? trim((string)$schoolCodeInput)
        : '';


    $academicYearInput = $this->request->getData('ac_year');
    $academicYear = is_scalar($academicYearInput)
        ? trim((string)$academicYearInput)
        : '';


    $prefixInput = $this->request->getData('prefix');
    $prefix = is_scalar($prefixInput)
        ? trim((string)$prefixInput)
        : 'S';


    if ($schoolCode === '' || !ctype_digit($schoolCode)) {
        return $this->advertisementJsonResponse([
            'success' => false,
            'message' => 'A valid school code is required.'
        ], 400);
    }


    if ($academicYear !== '2025-26') {
        return $this->advertisementJsonResponse([
            'success' => false,
            'message' => 'Vacant posts can currently be created for academic year 2025-26 only.'
        ], 400);
    }


    if (!in_array($prefix, ['S', 'HS'], true)) {
        return $this->advertisementJsonResponse([
            'success' => false,
            'message' => 'A valid school level is required.'
        ], 400);
    }


    // 2. Validate school
    $school = $this->fetchTable('Schools')->find()
        ->select(['udise_code', 'school_name', 'highest_class'])
        ->where([
            'udise_code' => $schoolCode,
            'sanstha_code' => $this->username,
        ])
        ->first();


    if (!$school) {
        return $this->advertisementJsonResponse([
            'success' => false,
            'message' => 'The selected school does not belong to this Sanstha.'
        ], 404);
    }


    if ($prefix === 'HS' && (int)($school->highest_class ?? 0) !== 12) {
        return $this->advertisementJsonResponse([
            'success' => false,
            'message' => 'Higher-secondary vacant posts can only be created for higher-secondary schools.'
        ], 400);
    }


    // 3. Get sanctioned and working post strength
    $postStrength = $this->getSchoolPostStrength(
        (string)$school->udise_code,
        $academicYear,
        $prefix
    );


    // 4. Get DDO code
    $workingPostDetailsTable = $this->fetchTable('NonteachingWorkingPostDetails');


    $workingPostDdo = $workingPostDetailsTable->find()
        ->select(['ddo_code'])
        ->where([
            'school_udise_id' => (string)$school->udise_code,
            'prefix' => $prefix,
            'ddo_code IS NOT' => null,
        ])
        ->orderBy(['ddo_code' => 'ASC'])
        ->first();


    $ddoCode = trim((string)($workingPostDdo->ddo_code ?? ''));


    if ($ddoCode === '') {
        $ddoMasterTable = TableRegistry::getTableLocator()->get('DdoMaster', [
            'table' => 'ddo_master',
            'className' => \Cake\ORM\Table::class,
        ]);


        $ddo = $ddoMasterTable->find()
            ->select(['ddo_code'])
            ->where([
                'school_udise_code' => (string)$school->udise_code
            ])
            ->first();


        $ddoCode = trim((string)($ddo->ddo_code ?? ''));
    }


    // 5. Vacant master table
    $vacantMasterTable = $this->fetchTable('DdoVacantMaster');
    $connection = $vacantMasterTable->getConnection();


    try {


        $createdCount = $connection->transactional(function () use (
            $postStrength,
            $vacantMasterTable,
            $school,
            $ddoCode,
            $prefix
        ): int {


            $createdCount = 0;


            // -----------------------------------------
            // A. Create vacancies from actual post strength
            // -----------------------------------------


            foreach ($postStrength as $post) {


                $sanctionedCount = (int)($post['sanctioned_posts'] ?? 0);
                $workingCount = (int)($post['working_posts'] ?? 0);


                $vacantCount = max(0, $sanctionedCount - $workingCount);


                $sanctionedPostId = filter_var(
                    $post['post_id'] ?? null,
                    FILTER_VALIDATE_INT
                );


                if ($sanctionedPostId === false || $sanctionedPostId < 1) {
                    throw new \UnexpectedValueException(
                        'A synchronized post has an invalid post ID.'
                    );
                }


                $existingPostCount = $vacantMasterTable->find()
                    ->where([
                        'school_udise_code' => (string)$school->udise_code,
                        'prefix' => $prefix,
                        'OR' => [
                            'sanch_post_id' => $sanctionedPostId,
                            'post_id' => $sanctionedPostId,
                        ],
                    ])
                    ->count();


                $postsToCreate = max(0, $vacantCount - $existingPostCount);


                for ($index = 0; $index < $postsToCreate; $index++) {


                    do {
                        $generatedPostId = random_int(
                            100000000000,
                            999999999999
                        );


                        $postIdExists = $vacantMasterTable->find()
                            ->select(['id'])
                            ->where(['post_id' => $generatedPostId])
                            ->first();


                    } while ($postIdExists);


                    $vacancy = $vacantMasterTable->newEntity([
                        'school_udise_code' => (string)$school->udise_code,
                        'post_id' => $generatedPostId,
                        'sanch_post_id' => $sanctionedPostId,
                        'post_name' => trim((string)($post['post_name'] ?? '')),
                        'ddo_code' => $ddoCode !== '' ? $ddoCode : null,
                        'pay_scale' => $post['salary'] ?? null,
                        'prefix' => $prefix,
                    ]);


                    $vacantMasterTable->saveOrFail(
                        $vacancy,
                        ['checkRules' => false]
                    );


                    $createdCount++;
                }
            }


            // -----------------------------------------
            // B. Create additional dummy vacant posts
            // -----------------------------------------


            $dummyPosts = [
                'Junior Clerk',
                'Lab Assistant',
                'Librarian (Full Time)',
            ];


            foreach ($dummyPosts as $postName) {


                // Check duplicate dummy post
                $existingDummyPost = $vacantMasterTable->find()
                    ->where([
                        'school_udise_code' => (string)$school->udise_code,
                        'prefix' => $prefix,
                        'post_name' => $postName,
                    ])
                    ->first();


                if ($existingDummyPost) {
                    continue;
                }


                // Generate unique post ID
                do {
                    $generatedPostId = random_int(
                        100000000000,
                        999999999999
                    );


                    $postIdExists = $vacantMasterTable->find()
                        ->select(['id'])
                        ->where([
                            'post_id' => $generatedPostId
                        ])
                        ->first();


                } while ($postIdExists);


                $vacancy = $vacantMasterTable->newEntity([
                    'school_udise_code' => (string)$school->udise_code,
                    'post_id' => $generatedPostId,
                    'sanch_post_id' => null,
                    'post_name' => $postName,
                    'ddo_code' => $ddoCode !== '' ? $ddoCode : null,
                    'pay_scale' => null,
                    'prefix' => $prefix,
                ]);


                $vacantMasterTable->saveOrFail(
                    $vacancy,
                    ['checkRules' => false]
                );


                $createdCount++;
            }


            return $createdCount;
        });


    } catch (\Throwable $exception) {


        $this->log(
            'Failed to create automated non-teaching vacant posts: '
            . $exception->getMessage(),
            'error'
        );


        return $this->advertisementJsonResponse([
            'success' => false,
            'message' => 'Unable to create vacant posts. Please check the application logs.'
        ], 500);
    }


    // 6. Success response
    return $this->advertisementJsonResponse([
        'success' => true,
        'message' => 'Vacant posts were calculated and missing dummy posts were created.',
        'data' => [
            'school_code' => (string)$school->udise_code,
            'ac_year' => $academicYear,
            'prefix' => $prefix,
            'created_post_count' => $createdCount,
        ],
    ]);
}



  }
