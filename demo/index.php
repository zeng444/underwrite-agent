<?php

/**
 * 承保条件分析SDK演示脚本
 *
 * 使用说明：
 * 1. 请将 $baseUrl 替换为您的Dify实例地址
 * 2. 请将 $apiKey 替换为您的实际API密钥
 * 3. Dify API端点通常格式为: https://your-dify-instance.com/v1/workflows/run
 *
 * 例如：
 * - 如果使用Dify Cloud: https://udify.app
 * - 如果本地部署: http://localhost:3000
 */

require_once __DIR__ . '/../vendor/autoload.php';

use Janfish\UnderwriteAgent\UnderwriteAgent;
use Janfish\UnderwriteAgent\Exception\Exception;
use Janfish\UnderwriteAgent\Exception\RuntimeException;

// API配置
// 请替换为实际的Dify服务地址和API密钥
$baseUrl = 'http://your_dify_domain';
$apiKey = 'your_dify_app_key';
// 创建带超时配置的实例（默认120秒超时，因为Dify请求往往耗时很久）
try {
    $agent = new UnderwriteAgent($baseUrl, $apiKey, ['timeout' => 120]);
    // 单次分析测试
    echo "=== 单次承保条件分析测试 ===\n";

    $params = [
        'company' => '中意',
        'type' => '套单',
        'car' => '燃油 旧车',
        'region' => '只保:川C,E,F,B,H,J,L,Z,X,S,Y,A,G',
        'policy' => '续保，家自车，套单，非过户，含车损车龄10年以内；无车损车龄15年以内； 川F费用20%，交强3%',
        'agentPolicy' => '续保，家自车，套单，非过户，含车损车龄10年以内；无车损车龄15年以内； 川F费用20%，交强3%',
        'VCIAgentRate' => '0.25',
        'TCIAgentRate' => '0.25',
        'NCAgentRate' => '0',
        'TCIRate' => '0.23',
        'VCIRate' => '0.23',
        'NCRate' => '0'
    ];
    $result = $agent->analyze($params, 'test-user');
    echo "单次分析结果:\n";
    echo json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . "\n\n";

    // 批量分析测试
    echo "=== 批量承保条件分析测试 ===\n";

    $requests = [
        [
            'params' => [
                'company' => '中意',
                'type' => '套单',
                'car' => '燃油 旧车',
                'region' => '只保:川C,E,F,B,H,J,L,Z,X,S,Y,A,G',
                'policy' => '续保，家自车，套单，非过户，含车损车龄10年以内；无车损车龄15年以内； 川F费用20%，交强3%',
                'agentPolicy' => '续保，家自车，套单，非过户，含车损车龄10年以内；无车损车龄15年以内； 川F费用20%，交强3%',
                'VCIAgentRate' => '0.25',
                'TCIAgentRate' => '0.25',
                'NCAgentRate' => '0',
                'TCIRate' => '0.23',
                'VCIRate' => '0.23',
                'NCRate' => '0'
            ],
            'user' => 'batch-user-1'
        ],
        [
            'params' => [
                'company' => '平安',
                'type' => '新车',
                'car' => '新能源 新车',
                'region' => '全国',
                'policy' => '新车，家自车，首保',
                'agentPolicy' => '新车，家自车，首保',
                'VCIAgentRate' => '0.3',
                'TCIAgentRate' => '0.25',
                'NCAgentRate' => '0.05',
                'TCIRate' => '0.23',
                'VCIRate' => '0.23',
                'NCRate' => '0.05'
            ],
            'user' => 'batch-user-2'
        ]
    ];

    // 批量分析测试（使用默认并发数）
    $batchResult = $agent->batchAnalyze($requests);
    echo "批量分析结果 (默认并发数5):\n";
    echo json_encode($batchResult, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . "\n\n";

    // 批量分析测试（自定义并发数）
    echo "=== 批量承保条件分析测试 (并发数限制为3) ===\n";
    $batchResultLimited = $agent->batchAnalyze($requests, 3);  // 限制并发数为3
    echo "批量分析结果 (并发数限制为3):\n";
    echo json_encode($batchResultLimited, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . "\n";

    // 综和分析测试
    echo "=== 综和承保条件分析测试 ===\n";
    $compositeResult = $agent->compositeAnalyze($requests);
    echo "综和分析结果:\n";
    echo json_encode($compositeResult, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . "\n";

} catch (Exception $e) {
    echo "业务异常: " . $e->getMessage() . "\n";
} catch (RuntimeException $e) {
    echo "系统异常: " . $e->getMessage() . "\n";
} catch (\Exception $e) {
    echo "未知异常: " . $e->getMessage() . "\n";
}