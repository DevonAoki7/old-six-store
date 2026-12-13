<?php

namespace App\Services\Elasticsearch;

use Illuminate\Support\Facades\Http;

class EsClient
{
    private string $baseUrl;

    public function __construct()
    {
        $this->baseUrl = rtrim(config('elasticsearch.url'), '/');
    }

    public function search(string $index, array $dsl): array
    {
        $url = "{$this->baseUrl}/{$index}/_search";

        return Http::post($url, $dsl)->json();
    }

    /**
     * 批量写文档：把文档数组拼成 ndjson，两行一组（action 行 + 文档行）。
     *
     * @param string $index 目标索引（真名或别名）
     * @param array<string, array> $docs 键为文档 _id，值为文档内容
     */
    public function bulk(string $index, array $docs): array
    {
        if (empty($docs)) {
            return [];
        }

        $lines = [];
        foreach ($docs as $id => $doc) {
            // action 行：index 操作 + _id（雪花 ID 强转字符串，避免精度丢失）
            $lines[] = json_encode(
                ['index' => ['_id' => (string) $id]],
                JSON_UNESCAPED_UNICODE
            );
            // 文档行
            $lines[] = json_encode($doc, JSON_UNESCAPED_UNICODE);
        }

        // ndjson 最后一行必须带换行，否则 ES 可能不认最后一条
        return Http::withBody(implode("\n", $lines) . "\n", 'application/x-ndjson')
            ->post("{$this->baseUrl}/{$index}/_bulk")->json();
    }

    public function index(string $index, int|string $id, array $doc): array
    {
        return Http::put("{$this->baseUrl}/{$index}/_doc/{$id}", $doc)->throw()->json();
    }

    public function delete(string $index, int|string $id): array
    {
        return Http::delete("{$this->baseUrl}/{$index}/_doc/{$id}")->json();
    }

    public function getAlias(string $alias): array
    {
        $response = Http::get("{$this->baseUrl}/_alias/{$alias}");
        return ['status' => $response->status(), 'body' => $response->json()];
    }

    /**
     * 创建索引：PUT /{index}，body 为 settings + mappings。
     * 失败（如 mapping 非法）时抛 RequestException，避免后续往不存在的索引灌数据。
     */
    public function createIndex(string $index, array $body): array
    {
        return Http::put("{$this->baseUrl}/{$index}", $body)->throw()->json();
    }

    /**
     * 强制刷新索引：让 bulk 写入的数据立即可搜索。
     * bulk 默认 1 秒后才可见，切别名前必须刷新，否则新索引刚接管时查不到数据。
     */
    public function refresh(string $index): array
    {
        return Http::post("{$this->baseUrl}/{$index}/_refresh")->json();
    }

    /**
     * 原子切换别名：一个请求里 remove 旧索引 + add 新索引，不留空窗。
     * $oldIndexes 为空（首次同步）时只发 add。
     * 失败抛异常，由上层决定是否保留旧索引。
     */
    public function switchAlias(string $alias, array $oldIndexes, string $newIndex): array
    {
        $actions = [];
        foreach ($oldIndexes as $old) {
            $actions[] = ['remove' => ['index' => $old, 'alias' => $alias]];
        }
        $actions[] = ['add' => ['index' => $newIndex, 'alias' => $alias]];

        return Http::post("{$this->baseUrl}/_aliases", ['actions' => $actions])
            ->throw()->json();
    }

    /**
     * 删除旧真名索引，多个用逗号拼接。
     * 别名已切成功后才调用，删除失败不应影响线上查询。
     */
    public function deleteIndexes(array $indexes): array
    {
        if (empty($indexes)) {
            return [];
        }

        return Http::delete("{$this->baseUrl}/" . implode(',', $indexes))->json();
    }
}
