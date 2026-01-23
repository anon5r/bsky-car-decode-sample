# php-car-decoder

[🇯🇵 日本語 (Japanese)](README.ja.md)

A tool to fetch and parse ATProtocol CAR files in PHP and extract post data.

## Overview

This tool fetches an ATProtocol repository (CAR file) for a given handle, decodes it using a native PHP implementation, and returns a list of posts. While previous versions relied on Docker and `gosky`, it now operates with a pure PHP implementation via the `anon5r/atproto-car` package.

## Usage

### Setup

```bash
composer install
```

### Running

#### Web Interface
Open `public/index.html` in your browser and enter a handle.

#### Example with PHP built-in server
```bash
php -S localhost:8000 -t public
```

Then access `http://localhost:8000/index.html`.

#### Validation with Docker
You can also verify the operation using Docker.

```bash
docker compose up -d --build
docker compose exec php-app composer install
```

Then access `http://localhost:8300`.

## Using the Library

`library/atproto-car` is available as a standalone package for parsing CAR files.

```php
use Anon5r\AtprotoCar\CarReader;

$reader = new CarReader('path/to/repo.car');
foreach ($reader->readBlocks() as $block) {
    // Get CID and raw data
    $cid = $block['cid'];
    $rawData = $block['data'];
    
    // Decode CBOR
    try {
        $decoded = $reader->decode($rawData);
        print_r($decoded);
    } catch (\Exception $e) {
        // Handle error
    }
}
```

## How it works

1. **Handle Resolution**: Resolves the handle to a DID using `com.atproto.identity.resolveHandle`.
2. **PDS Discovery**: Identifies the PDS endpoint from the PLC directory.
3. **Data Fetching**: Downloads the CAR binary using `com.atproto.sync.getRepo`.
4. **Parsing**: Parses the CAR file block-by-block using `anon5r/atproto-car` (PHP implementation).
5. **Decoding**: Decodes DAG-CBOR data based on `spomky-labs/cbor-php`.
6. **Extraction**: Extracts data of type `app.bsky.feed.post` and returns it as JSON.

## License

MIT
