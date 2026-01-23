# php-car-decoder

[🇺🇸 English](README.md)

ATProtocolのCARファイルをPHPで取得・解析し、投稿データを抽出するツールです。

## 概要

このツールは、指定されたハンドルからATProtocolリポジトリ（CARファイル）を取得し、PHPネイティブ実装でデコードして投稿一覧を返します。以前のバージョンではDockerと`gosky`に依存していましたが、現在は純粋なPHP実装（`anon5r/atproto-car`パッケージ）で動作します。

## 使い方

### セットアップ

```bash
composer install
```

### 実行

#### Webインターフェース
`public/index.html` をブラウザで開き、ハンドルを入力してください。

#### PHPサーバーでの起動例
```bash
php -S localhost:8000 -t public
```

起動後、 `http://localhost:8000/index.html` にアクセスしてください。

#### Dockerでの検証
Dockerを使用して動作検証を行うことも可能です。

```bash
docker compose up -d --build
docker compose exec php-app composer install
```

起動後、 `http://localhost:8300` にアクセスしてください。

## ライブラリの使用方法

`library/atproto-car` は独立したパッケージとして利用可能です。

```php
use Anon5r\AtprotoCar\CarReader;

$reader = new CarReader('path/to/repo.car');
foreach ($reader->readBlocks() as $block) {
    // CIDとデータを取得
    $cid = $block['cid'];
    $rawData = $block['data'];
    
    // CBORデコード
    try {
        $decoded = $reader->decode($rawData);
        print_r($decoded);
    } catch (\Exception $e) {
        // Handle error
    }
}
```

## 仕組み

1. **ハンドル解決**: `com.atproto.identity.resolveHandle` を使用してDIDを取得。
2. **PDS検出**: PLCディレクトリ等からPDSエンドポイントを特定。
3. **データ取得**: `com.atproto.sync.getRepo` を使用してCARバイナリを取得。
4. **解析**: `anon5r/atproto-car` (PHP実装) を使用してCARファイルをブロック単位で解析。
5. **デコード**: `spomky-labs/cbor-php` をベースにDAG-CBORデータをデコード。
6. **抽出**: `app.bsky.feed.post` 型のデータを抽出し、JSONとして返却。

## ライセンス

MIT
