# php-car-decoder

ATProtocolのCARファイルをPHPで取得・解析し、投稿データを抽出するツールです。  
A tool to fetch and parse ATProtocol CAR files in PHP and extract post data.

## 概要 / Overview

このツールは、指定されたハンドルからATProtocolリポジトリ（CARファイル）を取得し、PHPネイティブ実装でデコードして投稿一覧を返します。以前のバージョンではDockerと`gosky`に依存していましたが、現在は純粋なPHP実装（`anon5r/atproto-car`パッケージ）で動作します。

This tool fetches an ATProtocol repository (CAR file) for a given handle, decodes it using a native PHP implementation, and returns a list of posts. While previous versions relied on Docker and `gosky`, it now operates with a pure PHP implementation via the `anon5r/atproto-car` package.

## 使い方 / Usage

### セットアップ / Setup

```bash
composer install
```

### 実行 / Running

#### Webインターフェース / Web Interface
`public/index.html` をブラウザで開き、ハンドルを入力してください。  
Open `public/index.html` in your browser and enter a handle.

#### PHPサーバーでの起動例 / Example with PHP built-in server
```bash
php -S localhost:8000 -t public
```

## ライブラリの使用方法 / Using the Library

`library/atproto-car` は独立したパッケージとして利用可能です。  
`library/atproto-car` is available as a standalone package.

```php
use Anon5r\AtprotoCar\CarReader;

$reader = new CarReader('path/to/repo.car');
foreach ($reader->readBlocks() as $block) {
    // CIDとデータを取得 / Get CID and raw data
    $cid = $block['cid'];
    $rawData = $block['data'];
    
    // CBORデコード / Decode CBOR
    try {
        $decoded = $reader->decode($rawData);
        print_r($decoded);
    } catch (\Exception $e) {
        // Handle error
    }
}
```

## 仕組み / How it works

1. **ハンドル解決 / Handle Resolution**: `com.atproto.identity.resolveHandle` を使用してDIDを取得。
2. **PDS検出 / PDS Discovery**: PLCディレクトリ等からPDSエンドポイントを特定。
3. **データ取得 / Data Fetching**: `com.atproto.sync.getRepo` を使用してCARバイナリを取得。
4. **解析 / Parsing**: `anon5r/atproto-car` (PHP実装) を使用してCARファイルをブロック単位で解析。
5. **デコード / Decoding**: `spomky-labs/cbor-php` をベースにDAG-CBORデータをデコード。
6. **抽出 / Extraction**: `app.bsky.feed.post` 型のデータを抽出し、JSONとして返却。

## ライセンス / License

MIT