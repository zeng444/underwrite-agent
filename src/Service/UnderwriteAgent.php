<?php

namespace Janfish\UnderwriteAgent\Service;

use Janfish\UnderwriteAgent\Core\ApiClient;
use Janfish\UnderwriteAgent\Exception\Exception;
use Janfish\UnderwriteAgent\Exception\RuntimeException;

/**
 * Class UnderwriteAgent
 * 承保条件分析服务类
 */
class UnderwriteAgent
{
    /**
     * @var ApiClient API客户端实例
     */
    protected $apiClient;

    /**
     * 构造函数
     *
     * @param string $baseUrl API基础URL
     * @param string $apiKey API密钥
     * @param array $config 额外配置
     */
    public function __construct(string $baseUrl, string $apiKey, array $config = [])
    {
        $this->apiClient = new ApiClient($baseUrl, $apiKey, $config);
    }

    /**
     * 承保条件分析
     *
     * @param array $params 分析参数
     * @param string $user 用户标识
     * @return array
     * @throws RuntimeException
     * @throws Exception
     */
    public function analyze(array $params, string $user = 'default'): array
    {
        $inputs = $this->formatInputs($params);
        return $this->apiClient->analyzeUnderwriteCondition($inputs, $user);
    }

    /**
     * 批量承保条件分析
     *
     * @param array $requests 请求参数数组
     * @return array
     * @throws RuntimeException
     */
    public function batchAnalyze(array $requests): array
    {
        $formattedRequests = [];
        foreach ($requests as $index => $request) {
            if (!isset($request['params'])) {
                throw new RuntimeException("请求参数[$index]缺少params字段");
            }

            $formattedRequests[$index] = [
                'inputs' => $this->formatInputs($request['params']),
                'user' => $request['user'] ?? 'default',
            ];
        }
        return $this->apiClient->batchAnalyzeUnderwriteCondition($formattedRequests);
    }

    /**
     * 格式化输入参数
     *
     * @param array $params 原始参数
     * @return array
     */
    protected function formatInputs(array $params): array
    {
        // 确保必需字段存在并设置默认值
        $defaults = [
            'company' => '',
            'type' => '',
            'car' => '',
            'region' => '',
            'policy' => '',
            'agentPolicy' => '',
            'VCIAgentRate' => '0',
            'TCIAgentRate' => '0',
            'NCAgentRate' => '0',
            'TCIRate' => '0',
            'VCTRate' => '0',
            'NCRate' => '0',
        ];
        return array_merge($defaults, $params);
    }
}