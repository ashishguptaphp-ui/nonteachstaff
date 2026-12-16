<?php
declare(strict_types=1);

namespace App\Service;

use Cake\Core\Configure;
use Cake\Http\Client;
use RuntimeException;
use Cake\Log\Log;

class WorkingShalarthEmployeeApiService
{
    /**
     * Fetch working employee summary from external API.
     */
    public function fetchSummary(string $sansthaCode, string $prefix): array
    {
        $config = Configure::read('WorkingShalarthEmployeeApi');

        if (empty($config['url'])) {
            throw new RuntimeException(
                'Working Employee API URL is not configured.'
            );
        }

        $url = $config['url'].'/empinfo/post-summary/sanstha/'.$sansthaCode.'/'.$prefix;

      Log::debug('Fetching working employee summary from API: ' . $url);
        $headers = [
            'Accept' => 'application/json'
        ];

       
        if (!empty($config['token'])) {
            $headers['X-API-KEY'] = $config['token'];
        }

        // HTTP Client
        $http = new Client([
            'timeout' => $config['timeout'] ?? 60
        ]);

        // API GET request
        $apiResponse = $http->get(
            $url,
            [
                'sanstha_code' => $sansthaCode,
                'prefix' => $prefix
            ],
            [
                'headers' => $headers
            ]
        );

    Log::debug('Working Employee API response: ' . $apiResponse->getBody());

        // Check API HTTP status
        if (!$apiResponse->isOk()) {
            $errorData = $apiResponse->getJson();
            $errorMessage = is_array($errorData)
                ? trim((string)($errorData['message'] ?? ''))
                : '';

            if (
                $apiResponse->getStatusCode() === 404 &&
                $errorMessage === 'No working employee found for this Sanstha code'
            ) {
                return [
                    'success' => false,
                    'not_found' => true,
                    'message' => $errorMessage
                ];
            }

            throw new RuntimeException(
                'External API returned HTTP status: ' .
                $apiResponse->getStatusCode()
            );
        }

        // Decode JSON
        $jsonData = $apiResponse->getJson();

         Log::debug('Fetching working employee summary from API: ' . json_encode($jsonData));

        if (!is_array($jsonData)) {
            throw new RuntimeException(
                'Invalid JSON response received from API.'
            );
        }

        // Validate response
        if (
            empty($jsonData['success']) ||
            empty($jsonData['sanstha']['sanstha_code'])
        ) {
            throw new RuntimeException(
                'API returned an unsuccessful or invalid response.'
            );
        }

        // Verify requested Sanstha
        if (
            $jsonData['sanstha']['sanstha_code'] !== $sansthaCode
        ) {
            throw new RuntimeException(
                'API returned a different Sanstha code.'
            );
        }

        return $jsonData;
    }


    public function fetchSummary_demo(string $sansthaCode): array
    {
        $data = [
            'success' => true,
            'message' => 'Working employee post summary fetched successfully',
            'generatedAt' => '2026-11-30T18:30:00+05:30',

            'sanstha' => [
                'sanstha_code' => '272301SC048',

                'sanstha_summary' => [
                    'udises' => 2,
                    'schools' => 3,
                    'staff' => 18
                ],

                'udises' => [

                    [
                        'udise' => '27050706405',

                        'summary' => [
                            'schools' => 2,
                            'staff' => 11
                        ],

                        'schools' => [

                            [
                                'ddoCode' => '2705070640501',
                                'schoolName' => 'AAAAAA, Kalyan',
                                'staff' => 7,

                                'posts' => [
                                    [
                                        'postId' => 8,
                                        'postName' => 'Junior Clerk',
                                        'staff' => 2
                                    ],
                                    [
                                        'postId' => 8,
                                        'postName' => 'Senior Clerk',
                                        'staff' => 1
                                    ],
                                    [
                                        'postId' => 8,
                                        'postName' => 'Peon',
                                        'staff' => 3
                                    ],
                                    [
                                        'postId' => 8,
                                        'postName' => 'Lab Attendant',
                                        'staff' => 1
                                    ]
                                ]
                            ],

                            [
                                'ddoCode' => '2705070640502',
                                'schoolName' => 'BBBBBB, Kalyan',
                                'staff' => 4,

                                'posts' => [
                                    [
                                        'postId' => 8,
                                        'postName' => 'Junior Clerk',
                                        'staff' => 1
                                    ],
                                    [
                                        'postId' => 8,
                                        'postName' => 'Librarian',
                                        'staff' => 1
                                    ],
                                    [
                                        'postId' => null,
                                        'postName' => 'Post not mapped',
                                        'staff' => 2
                                    ]
                                ]
                            ]
                        ]
                    ],

                    [
                        'udise' => '27050706501',

                        'summary' => [
                            'schools' => 1,
                            'staff' => 7
                        ],

                        'schools' => [

                            [
                                'ddoCode' => '2705070650101',
                                'schoolName' => 'CCCC, Dombivli',
                                'staff' => 7,

                                'posts' => [
                                    [
                                        'postId' => 8,
                                        'postName' => 'Junior Clerk',
                                        'staff' => 2
                                    ],
                                    [
                                        'postId' => 8,
                                        'postName' => 'Peon',
                                        'staff' => 4
                                    ],
                                    [
                                        'postId' => 8,
                                        'postName' => 'Watchman',
                                        'staff' => 1
                                    ]
                                ]
                            ]
                        ]
                    ]
                ]
            ]
        ];

        // Verify requested Sanstha code
        if ($data['sanstha']['sanstha_code'] !== $sansthaCode) {
            throw new \RuntimeException(
                'Static data Sanstha code does not match requested Sanstha code.'
            );
        }

        return $data;
    }

}
