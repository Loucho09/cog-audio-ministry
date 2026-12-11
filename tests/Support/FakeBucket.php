<?php

namespace Tests\Support;

use Illuminate\Filesystem\FilesystemAdapter as LaravelDisk;
use Illuminate\Support\Facades\Storage;
use League\Flysystem\Config;
use League\Flysystem\FileAttributes;
use League\Flysystem\Filesystem as Flysystem;
use League\Flysystem\FilesystemAdapter;
use League\Flysystem\UnableToReadFile;
use League\Flysystem\UnableToRetrieveMetadata;
use League\Flysystem\UnableToSetVisibility;
use League\Flysystem\UnableToWriteFile;
use LogicException;
use RuntimeException;

/**
 * A public bucket in memory, strict like Cloudflare R2: no server paths, and any per-file visibility is refused.
 * Storage::fake() cannot show these problems because it is a local folder underneath.
 */
class FakeBucket implements FilesystemAdapter
{
    public const URL = 'https://bucket.test';

    /** @var array<string, string> path => bytes */
    public array $files = [];

    /** How many times the folder was listed. */
    public int $listings = 0;

    /** Per-file visibility requests (R2 answers these with NotImplemented). */
    public int $visibilityRequests = 0;

    public bool $listingFails = false;

    /** Puts a bucket behind the given disk name and makes it the photo disk. */
    public static function usePhotoDisk(string $name = 'photos'): self
    {
        $bucket = new self;

        Storage::set($name, new class(new Flysystem($bucket), $bucket, ['throw' => false]) extends LaravelDisk
        {
            public function path($path): string
            {
                throw new LogicException('A bucket has no server path.');
            }
        });
        config(['filesystems.photos' => $name]);

        return $bucket;
    }

    public function getUrl(string $path): string
    {
        return self::URL.'/'.$path;
    }

    public function fileExists(string $path): bool
    {
        return isset($this->files[$path]);
    }

    public function directoryExists(string $path): bool
    {
        return false;
    }

    public function write(string $path, string $contents, Config $config): void
    {
        if ($config->get(Config::OPTION_VISIBILITY) === 'public') {
            $this->visibilityRequests++;

            throw UnableToWriteFile::atLocation($path, 'NotImplemented');
        }

        $this->files[$path] = $contents;
    }

    public function writeStream(string $path, $contents, Config $config): void
    {
        $this->write($path, (string) stream_get_contents($contents), $config);
    }

    public function read(string $path): string
    {
        return $this->files[$path] ?? throw UnableToReadFile::fromLocation($path);
    }

    public function readStream(string $path)
    {
        $stream = fopen('php://temp', 'r+b');
        fwrite($stream, $this->read($path));
        rewind($stream);

        return $stream;
    }

    public function delete(string $path): void
    {
        unset($this->files[$path]);
    }

    public function deleteDirectory(string $path): void {}

    public function createDirectory(string $path, Config $config): void {}

    public function setVisibility(string $path, string $visibility): void
    {
        $this->visibilityRequests++;

        throw UnableToSetVisibility::atLocation($path, 'NotImplemented');
    }

    public function visibility(string $path): FileAttributes
    {
        throw UnableToRetrieveMetadata::visibility($path, 'NotImplemented');
    }

    public function mimeType(string $path): FileAttributes
    {
        return new FileAttributes($path, mimeType: (new \finfo(FILEINFO_MIME_TYPE))->buffer($this->read($path)) ?: null);
    }

    public function lastModified(string $path): FileAttributes
    {
        return new FileAttributes($path, lastModified: 0);
    }

    public function fileSize(string $path): FileAttributes
    {
        return new FileAttributes($path, strlen($this->files[$path] ?? throw UnableToRetrieveMetadata::fileSize($path)));
    }

    public function listContents(string $path, bool $deep): iterable
    {
        $this->listings++;

        if ($this->listingFails) {
            throw new RuntimeException('The bucket did not answer.');
        }

        foreach ($this->files as $file => $bytes) {
            if (str_starts_with($file, $path.'/')) {
                yield new FileAttributes($file, strlen($bytes));
            }
        }
    }

    public function move(string $source, string $destination, Config $config): void
    {
        $this->copy($source, $destination, $config);
        $this->delete($source);
    }

    public function copy(string $source, string $destination, Config $config): void
    {
        $this->files[$destination] = $this->read($source);
    }
}
