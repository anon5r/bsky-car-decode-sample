<?php

namespace Anon5r\AtprotoCar;

use Cbor\Decoder;
use Cbor\OtherObject\OtherObjectManager;
use Cbor\Tag\TagObjectManager;

class CarReader
{
    private $stream;
    private $decoder;
    private $header;
    private $roots;
    private $version;

    public function __construct(string $filePath)
    {
        $this->stream = fopen($filePath, 'rb');
        if (!$this->stream) {
            throw new \RuntimeException("Could not open file: $filePath");
        }

        // Initialize CBOR decoder
        $tagObjectManager = new TagObjectManager();
        $otherObjectManager = new OtherObjectManager();
        $this->decoder = new Decoder($tagObjectManager, $otherObjectManager);

        $this->readHeader();
    }

    public function __destruct()
    {
        if (is_resource($this->stream)) {
            fclose($this->stream);
        }
    }

    private function readVarint()
    {
        $result = 0;
        $shift = 0;
        while (true) {
            $byte = fread($this->stream, 1);
            if ($byte === false || strlen($byte) === 0) {
                return null; // EOF
            }
            $byteVal = ord($byte);
            $result |= ($byteVal & 0x7F) << $shift;
            if (($byteVal & 0x80) === 0) {
                break;
            }
            $shift += 7;
        }
        return $result;
    }

    private function readHeader()
    {
        $length = $this->readVarint();
        if ($length === null) {
            throw new \RuntimeException("Unexpected EOF reading header length");
        }

        $headerData = fread($this->stream, $length);
        if (strlen($headerData) !== $length) {
            throw new \RuntimeException("Unexpected EOF reading header body");
        }

        $stream = fopen('php://memory', 'r+');
        fwrite($stream, $headerData);
        rewind($stream);
        
        $header = $this->decoder->decode($stream);
        $data = $header->getNormalizedData();
        
        $this->header = $data;
        $this->roots = $data['roots'] ?? [];
        $this->version = $data['version'] ?? 1;
    }

    public function getHeader(): array
    {
        return $this->header;
    }

    public function decode(string $data)
    {
        $stream = fopen('php://memory', 'r+');
        fwrite($stream, $data);
        rewind($stream);
        $object = $this->decoder->decode($stream);
        // Check if getNormalizedData exists or handle otherwise.
        // The library objects usually implement Normalizable interface or similar.
        // However, for safety with this specific library version:
        return $object->getNormalizedData();
    }

    /**
     * Yields ['cid' => string (bytes), 'data' => mixed (decoded cbor or bytes)]
     */
    public function readBlocks()
    {
        while (!feof($this->stream)) {
            $length = $this->readVarint();
            if ($length === null) {
                break; // EOF
            }
            
            if ($length === 0) {
                continue; // Padding
            }
            
            $blockData = fread($this->stream, $length);
            if (strlen($blockData) !== $length) {
                 throw new \RuntimeException("Unexpected EOF reading block body");
            }
            
            $cidLen = $this->detectCidLength($blockData);
            $cid = substr($blockData, 0, $cidLen);
            $body = substr($blockData, $cidLen);
            
            yield [
                'cid' => $cid,
                'data' => $body
            ];
        }
    }
    
    private function detectCidLength($bytes) {
        $offset = 0;
        $len = strlen($bytes);
        
        if ($len >= 2 && ord($bytes[0]) == 0x12 && ord($bytes[1]) == 0x20) {
             return 34; // CIDv0: 2 header + 32 digest
        }
        
        // Assume CIDv1
        $offset++; // Skip version
        
        // Skip codec (varint)
        while ($offset < $len && (ord($bytes[$offset]) & 0x80)) { $offset++; }
        $offset++;
        
        // Now at multihash
        // Skip code (varint)
        while ($offset < $len && (ord($bytes[$offset]) & 0x80)) { $offset++; }
        $offset++;
        
        // Size (varint)
        $size = 0;
        $shift = 0;
        while ($offset < $len) {
            $b = ord($bytes[$offset]);
            $size |= ($b & 0x7F) << $shift;
            $offset++;
            if (($b & 0x80) === 0) break;
            $shift += 7;
        }
        
        return $offset + $size;
    }
}
