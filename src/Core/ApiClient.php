<?php

namespace Janfish\UnderwriteAgent\Core;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\GuzzleException;
use GuzzleHttp\Promise;
use Janfish\UnderwriteAgent\Exception\Exception;
use Janfish\UnderwriteAgent\Exception\RuntimeException;

/**
 * Class ApiClient
 * API客户端核心类，处理与Dify接口的通信
 */
class ApiClient
{
    /**
     * @var string API基础URL
     */
    protected $baseUrl;

    /**
     * @var string API密钥
     */
    protected $apiKey;

    /**
     * @var Client HTTP客户端实例
     */
    protected $httpClient;

    /**
     * 构造函数
     *
     * @param string $baseUrl API基础URL
     * @param string $apiKey API密钥
     * @param array $config 额外配置，支持timeout选项
     */
    public function __construct(string $baseUrl, string $apiKey, array $config = [])
    {
        $this->baseUrl = rtrim($baseUrl, '/');
        $this->apiKey = $apiKey;

        // 设置默认超时时间为120秒，因为Dify请求往往耗时很久
        $timeout = $config['timeout'] ?? 120;

        $this->httpClient = new Client(array_merge([
            'base_uri' => $this->baseUrl,
            'timeout' => $timeout,
            'headers' => [
                'Authorization' => 'Bearer ' . $this->apiKey,
                'Content-Type' => 'application/json',
            ],
        ], $config));
    }


    /**
     * 单次承保条件分析请求
     *
     * @param array $inputs 分析输入参数
     * @param string $user 用户标识
     * @return array
     * @throws RuntimeException
     */
    public function analyzeUnderwriteCondition(array $inputs, string $user = 'default'): array
    {
        $data = [
            'inputs' => $inputs,
            'response_mode' => 'blocking',
            'user' => $user,
        ];
        try {
            $response = $this->httpClient->post('/v1/workflows/run', [
                'json' => $data,
            ]);
            $result = json_decode($response->getBody()->getContents(), true);

            if (json_last_error() !== JSON_ERROR_NONE) {
                throw new RuntimeException('响应数据JSON解析失败: ' . json_last_error_msg());
            }

            if (!isset($result['data']['outputs']['output'])) {
                if (isset($result['data']['error']) && !empty($result['data']['error'])) {
                    throw new Exception('API返回错误: ' . json_encode($result['data']['error']));
                }
                throw new RuntimeException('API响应格式异常，缺少outputs.output字段');
            }

            // 解析业务数据
            $businessData = json_decode($result['data']['outputs']['output'], true);
            if (json_last_error() !== JSON_ERROR_NONE) {
                throw new RuntimeException('业务数据JSON解析失败: ' . json_last_error_msg());
            }

            // 只返回outputs字段JSON格式化后的数据
            return $businessData;
        } catch (GuzzleException $e) {
            throw new RuntimeException('HTTP请求失败: ' . $e->getMessage(), $e->getCode(), $e);
        } catch (\Exception $e) {
            throw new RuntimeException('请求处理失败: ' . $e->getMessage(), $e->getCode(), $e);
        }
    }

    /**
     * 批量承保条件分析请求（协程实现）
     *
     * @param array $requests 请求参数数组，每个元素包含inputs和user
     * @param int $concurrency 并发数限制，默认为5
     * @return array
     * @throws RuntimeException
     */
    public function batchAnalyzeUnderwriteCondition(array $requests, int $concurrency = 5): array
    {
        if (empty($requests)) {
            return [];
        }

        $promises = function () use ($requests) {
            foreach ($requests as $index => $request) {
                if (!isset($request['inputs']) || !is_array($request['inputs'])) {
                    throw new RuntimeException("请求参数[$index]缺少inputs字段或格式不正确");
                }

                $inputs = $request['inputs'];
                $user = $request['user'] ?? 'default';
                $data = [
                    'inputs' => $inputs,
                    'response_mode' => 'blocking',
                    'user' => $user,
                ];

                yield $this->httpClient->postAsync('/v1/workflows/run', [
                    'json' => $data,
                ])->then(
                    function ($response) use ($index) {
                        $result = json_decode($response->getBody()->getContents(), true);

                        if (json_last_error() !== JSON_ERROR_NONE) {
                            return [
                                'index' => $index,
                                'success' => false,
                                'error' => '响应数据JSON解析失败: ' . json_last_error_msg(),
                                'data' => null,
                            ];
                        }

                        if (!isset($result['data']['outputs']['output'])) {
                            if (isset($result['data']['error']) && !empty($result['data']['error'])) {
                                return [
                                    'index' => $index,
                                    'success' => false,
                                    'error' => 'API返回错误: ' . json_encode($result['data']['error']),
                                    'data' => null,
                                ];
                            }
                            return [
                                'index' => $index,
                                'success' => false,
                                'error' => 'API响应格式异常，缺少outputs.output字段',
                                'data' => null,
                            ];
                        }

                        // 解析业务数据
                        $businessData = json_decode($result['data']['outputs']['output'], true);
                        if (json_last_error() !== JSON_ERROR_NONE) {
                            return [
                                'index' => $index,
                                'success' => false,
                                'error' => '业务数据JSON解析失败: ' . json_last_error_msg(),
                                'data' => null,
                            ];
                        }

                        return [
                            'index' => $index,
                            'success' => true,
                            'error' => null,
                            'data' => $businessData, // 只返回outputs字段JSON格式化后的数据
                        ];
                    },
                    function ($exception) use ($index) {
                        return [
                            'index' => $index,
                            'success' => false,
                            'error' => 'HTTP请求失败: ' . $exception->getMessage(),
                            'data' => null,
                        ];
                    }
                );
            }
        };

        // 使用 EachPromise 来控制并发数
        $eachPromise = new Promise\EachPromise($promises(), [
            'concurrency' => $concurrency,
            'fulfilled' => function ($result, $index) use (&$finalResults) {
                $finalResults[$index] = $result;
            },
            'rejected' => function ($reason, $index) use (&$finalResults) {
                $finalResults[$index] = [
                    'index' => $index,
                    'success' => false,
                    'error' => '请求异常: ' . $reason->getMessage(),
                    'data' => null,
                ];
            }
        ]);

        $finalResults = [];
        $eachPromise->promise()->wait();

        // 按原始顺序重组结果
        ksort($finalResults);
        return array_values($finalResults);
    }
}