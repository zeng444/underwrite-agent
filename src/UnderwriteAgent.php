<?php

namespace Janfish\UnderwriteAgent;

use Janfish\UnderwriteAgent\Service\UnderwriteAgent as UnderwriteAgentService;

/**
 * Class UnderwriteAgent
 * 承保条件分析SDK主类
 */
class UnderwriteAgent
{

    /**
     * @var UnderwriteAgentService 服务实例
     */
    protected $service;

    /**
     * 构造函数
     *
     * @param string $baseUrl API基础URL
     * @param string $apiKey API密钥
     * @param array $config 额外配置
     */
    public function __construct(string $baseUrl, string $apiKey, array $config = [])
    {
        $this->service = new UnderwriteAgentService($baseUrl, $apiKey, $config);
    }

    /**
     * 承保条件分析
     *
     * @param array $params 分析参数
     * @param string $user 用户标识
     * @return array
     * @throws Exception\RuntimeException
     */
    public function analyze(array $params, string $user = 'default'): array
    {
        return $this->service->analyze($params, $user);
    }

    /**
     * 批量承保条件分析
     *
     * @param array $requests 请求参数数组
     * @param int $concurrency 并发数限制，默认为5
     * @return array
     * @throws Exception\RuntimeException
     */
    public function batchAnalyze(array $requests, int $concurrency = 5): array
    {
        return $this->service->batchAnalyze($requests, $concurrency);
    }

    /**
     * 按组分析承保条件分析（只请求一次接口）
     * @param array $requests
     * @return array
     * @throws Exception\RuntimeException
     */
    public function compositeAnalyze(array $requests): array
    {
        return $this->service->compositeAnalyze($requests);
    }
}