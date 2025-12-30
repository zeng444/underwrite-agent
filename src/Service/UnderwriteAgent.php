<?php

namespace Janfish\UnderwriteAgent\Service;

use Janfish\UnderwriteAgent\Core\ApiClient;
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
     */
    public function analyze(array $params, string $user = 'default'): array
    {
        $inputs = $this->formatInputs($params);
        return $this->apiClient->analyzeUnderwriteCondition($inputs, $user);
    }

    /**
     * 复合分析，区别于batchAnalyze只请求一次接口完成
     * @param array $requests
     * @param string $user
     * @return array
     * @throws RuntimeException
     */
    public function compositeAnalyze(array $requests, string $user = 'default'): array
    {
        $composite = [];
        foreach ($requests as $index => $request) {
            if (!isset($request['params'])) {
                throw new RuntimeException("请求参数[$index]缺少params字段");
            }
            $item = [];
            if (isset($request['params']['company'])) {
                $item[] = "承保保险公司:" . $request['params']['company'];
            }
            if (isset($request['params']['type'])) {
                $item[] = "投保信息:" . $request['params']['type'];
            }
            if (isset($request['params']['car'])) {
                $item[] = "车况信息:" . $request['params']['car'];
            }
            if (isset($request['params']['region'])) {
                $item[] = "承保区域:" . $request['params']['region'];
            }
            if (isset($request['params']['TCIAgentRate'])) {
                $item[] = "代理人交强险佣金比:" . $request['params']['TCIAgentRate'];
            }
            if (isset($request['params']['VCIAgentRate'])) {
                $item[] = "代理人商业险佣金比:" . $request['params']['VCIAgentRate'];
            }
            if (isset($request['params']['NCAgentRate'])) {
                $item[] = "代理人非车险佣金比:" . $request['params']['NCAgentRate'];
            }
            if (isset($request['params']['TCIRate'])) {
                $item[] = "非代理交强险佣金比:" . $request['params']['TCIRate'];
            }
            if (isset($request['params']['VCIRate'])) {
                $item[] = "非代理商业险佣金比:" . $request['params']['VCIRate'];
            }
            if (isset($request['params']['NCRate'])) {
                $item[] = "非代理人非车险佣金比:" . $request['params']['NCRate'];
            }
            if (isset($request['params']['policy'])) {
                $item[] = "非代理人承保条件:" . $request['params']['policy'];
            }
            if (isset($request['params']['agentPolicy'])) {
                $item[] = "代理承保条件:" . $request['params']['agentPolicy'];
            }
            $composite[] = implode("\n", $item) . "\n\n";
        }
        $inputs = $this->formatInputs([
            "composite" => implode("\n", $composite)
        ]);
        return $this->apiClient->analyzeUnderwriteCondition($inputs, $user);

    }


    /**
     * 批量承保条件分析
     *
     * @param array $requests 请求参数数组
     * @param int $concurrency 并发数限制，默认为5
     * @return array
     * @throws RuntimeException
     */
    public function batchAnalyze(array $requests, int $concurrency = 5): array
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

        return $this->apiClient->batchAnalyzeUnderwriteCondition($formattedRequests, $concurrency);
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
            'VCIRate' => '0',
            'NCRate' => '0',
            'composite' => '',
        ];
        return array_merge($defaults, $params);
    }
}