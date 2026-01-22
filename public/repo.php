<?php
require_once '../vendor/autoload.php';

use Anon5r\AtprotoCar\CarReader;

$username = $_POST['username'] ?? null;

if (!$username) {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['error' => 'No username provided']);
    exit;
}

$client = new \GuzzleHttp\Client;
try {
    // resolve handle to DID
    $did = resolveHandle($client, $username);
    // detect personal data server
    $pds = detectPDS($client, $did);
    
    // get car file as stream
    $stream = getRepoAsStream($client, $pds, $did);
    $filepath = tempnam(sys_get_temp_dir(), 'repo_') . '.car';
    file_put_contents($filepath, $stream);
    
    // parse car file
    $reader = new CarReader($filepath);
    $headerRoots = $reader->getHeader()['roots'] ?? [];
    
    $posts = [];
    $profile = null;
    $commit = null;

    foreach ($reader->readBlocks() as $block) {
        // Check if this block is the commit (root)
        // We use strict comparison for binary strings
        if (in_array($block['cid'], $headerRoots, true)) {
             try {
                 $commit = $reader->decode($block['data']);
             } catch (\Exception $e) {}
        }
        
        try {
            $data = $reader->decode($block['data']);
            if (is_array($data) && isset($data['$type'])) {
                if ($data['$type'] === 'app.bsky.feed.post') {
                    if (isset($data['createdAt'])) {
                        $posts[$data['createdAt']] = $data;
                    }
                } elseif ($data['$type'] === 'app.bsky.actor.profile') {
                    $profile = $data;
                }
            }
        } catch (\Exception $e) {
            continue;
        }
    }
    
    // sort posts
    krsort($posts);
    $posts = array_values($posts);
    
    $output = [
        'posts' => $posts,
        'profile' => $profile,
        '_commit' => $commit
    ];
    
    if (file_exists($filepath))
        unlink($filepath);
    
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($output);
    
} catch (\Throwable $e) {
    header('Content-Type: application/json; charset=utf-8');
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}

/**
 * ハンドルを解決してDIDを取得
 * @param \GuzzleHttp\Client $client
 * @param $username
 * @return mixed
 * @throws \Exception
 */
function resolveHandle(\GuzzleHttp\Client $client, $username) {
    $response = $client->request('GET',
        'https://bsky.social/xrpc/com.atproto.identity.resolveHandle',
        ['query' => ['handle' => $username]]
    );
    if ($response->getStatusCode() !== 200)
        throw new \RuntimeException('Failed to resolve handle');
    
    $data = json_decode($response->getBody());
    
    return $data->did;
}

/**
 * DIDからPDSを検出
 * @param \GuzzleHttp\Client $client
 * @param $did
 * @return null
 * @throws \Exception
 */
function detectPDS(\GuzzleHttp\Client $client, $did) {
    $response = $client->request('GET',
        sprintf('https://plc.directory/%s', $did));
    $data = json_decode($response->getBody());
    foreach ($data->service as $service)
        if ($service->type === 'AtprotoPersonalDataServer')
            return $service->serviceEndpoint;
    return null;
}

/**
 * DAG-CBORでエンコードされたリポジトリを取得
 * @param \GuzzleHttp\Client $client
 * @param $pds
 * @param $did
 * @return string
 * @throws \Exception
 */
function getRepoAsStream(\GuzzleHttp\Client $client, $pds, $did) {
    $response = $client->request('GET',
        sprintf('%s/xrpc/com.atproto.sync.getRepo', $pds),
        ['query' => ['did' => $did]]);
    $stream = $response->getBody();
    return $stream->getContents();
}
