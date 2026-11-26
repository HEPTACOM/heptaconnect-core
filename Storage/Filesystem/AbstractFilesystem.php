<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Core\Storage\Filesystem;

use League\Flysystem\AdapterInterface;
use League\Flysystem\Config;
use League\Flysystem\FilesystemInterface;
use League\Flysystem\Handler;
use League\Flysystem\PluginInterface;

abstract class AbstractFilesystem implements FilesystemInterface
{
    protected FilesystemInterface $filesystem;

    public function __construct(FilesystemInterface $filesystem)
    {
        $this->filesystem = $filesystem;
    }

    /**
     * {@inheritdoc}
     */
    public function has($path): bool
    {
        $path = $this->preparePath($path);

        return $this->filesystem->has($path);
    }

    /**
     * {@inheritdoc}
     */
    public function read($path)
    {
        $path = $this->preparePath($path);

        return $this->filesystem->read($path);
    }

    /**
     * {@inheritdoc}
     */
    public function readStream($path)
    {
        $path = $this->preparePath($path);

        return $this->filesystem->readStream($path);
    }

    /**
     * {@inheritdoc}
     */
    public function listContents($directory = '', $recursive = false): array
    {
        $directory = $this->preparePath($directory);

        return \array_map(
            function ($info) {
                $info['dirname'] = $this->stripPath($info['dirname']);
                $info['path'] = $this->stripPath($info['path']);

                return $info;
            },
            $this->filesystem->listContents($directory, $recursive)
        );
    }

    /**
     * {@inheritdoc}
     */
    public function getMetadata($path)
    {
        $path = $this->preparePath($path);

        $meta = $this->filesystem->getMetadata($path);

        if (!\is_array($meta)) {
            return $meta;
        }

        if (\array_key_exists('path', $meta)) {
            $meta['path'] = $this->stripPath($meta['path']);
        }

        if (\array_key_exists('dirname', $meta)) {
            $meta['dirname'] = $this->stripPath($meta['dirname']);
        }

        return $meta;
    }

    /**
     * {@inheritdoc}
     */
    public function getSize($path)
    {
        $path = $this->preparePath($path);

        return $this->filesystem->getSize($path);
    }

    /**
     * {@inheritdoc}
     */
    public function getMimetype($path)
    {
        $path = $this->preparePath($path);

        return $this->filesystem->getMimetype($path);
    }

    /**
     * {@inheritdoc}
     */
    public function getTimestamp($path)
    {
        $path = $this->preparePath($path);

        return $this->filesystem->getTimestamp($path);
    }

    /**
     * {@inheritdoc}
     */
    public function getVisibility($path)
    {
        $path = $this->preparePath($path);

        return $this->filesystem->getVisibility($path);
    }

    /**
     * {@inheritdoc}
     */
    public function write($path, $contents, array $config = []): bool
    {
        $path = $this->preparePath($path);

        return $this->filesystem->write($path, $contents, $config);
    }

    /**
     * {@inheritdoc}
     */
    public function writeStream($path, $resource, array $config = []): bool
    {
        $path = $this->preparePath($path);

        return $this->filesystem->writeStream($path, $resource, $config);
    }

    /**
     * {@inheritdoc}
     */
    public function update($path, $contents, array $config = []): bool
    {
        $path = $this->preparePath($path);

        return $this->filesystem->update($path, $contents, $config);
    }

    /**
     * {@inheritdoc}
     */
    public function updateStream($path, $resource, array $config = []): bool
    {
        $path = $this->preparePath($path);

        return $this->filesystem->updateStream($path, $resource, $config);
    }

    /**
     * {@inheritdoc}
     */
    public function rename($path, $newpath): bool
    {
        $path = $this->preparePath($path);
        $newpath = $this->preparePath($newpath);

        return $this->filesystem->rename($path, $newpath);
    }

    /**
     * {@inheritdoc}
     */
    public function copy($path, $newpath): bool
    {
        $path = $this->preparePath($path);
        $newpath = $this->preparePath($newpath);

        return $this->filesystem->copy($path, $newpath);
    }

    /**
     * {@inheritdoc}
     */
    public function delete($path): bool
    {
        $path = $this->preparePath($path);

        return $this->filesystem->delete($path);
    }

    /**
     * {@inheritdoc}
     */
    public function deleteDir($dirname): bool
    {
        $dirname = $this->preparePath($dirname);

        return $this->filesystem->deleteDir($dirname);
    }

    /**
     * {@inheritdoc}
     */
    public function createDir($dirname, array $config = []): bool
    {
        $dirname = $this->preparePath($dirname);

        return $this->filesystem->createDir($dirname, $config);
    }

    /**
     * {@inheritdoc}
     */
    public function setVisibility($path, $visibility): bool
    {
        $path = $this->preparePath($path);

        return $this->filesystem->setVisibility($path, $visibility);
    }

    /**
     * {@inheritdoc}
     */
    public function put($path, $contents, array $config = []): bool
    {
        $path = $this->preparePath($path);

        return $this->filesystem->put($path, $contents, $config);
    }

    /**
     * {@inheritdoc}
     */
    public function putStream($path, $resource, array $config = []): bool
    {
        $path = $this->preparePath($path);

        return $this->filesystem->putStream($path, $resource, $config);
    }

    /**
     * {@inheritdoc}
     */
    public function readAndDelete($path)
    {
        $path = $this->preparePath($path);

        return $this->filesystem->readAndDelete($path);
    }

    /**
     * {@inheritdoc}
     *
     * @phpstan-ignore-next-line
     */
    public function get($path, ?Handler $handler = null): Handler
    {
        $path = $this->preparePath($path);

        /* @phpstan-ignore-next-line */
        return $this->filesystem->get($path, $handler);
    }

    /**
     * @return never
     */
    public function addPlugin(PluginInterface $plugin)
    {
        throw new \RuntimeException('Filesystem plugins are not allowed in abstract filesystems.');
    }

    /**
     * Get the Adapter.
     */
    public function getAdapter(): AdapterInterface
    {
        if (!\method_exists($this->filesystem, 'getAdapter')) {
            throw new \LogicException('The decorated filesystem has no adapter', 1795670234);
        }

        return $this->filesystem->getAdapter();
    }

    /**
     * @return Config
     */
    public function getConfig()
    {
        if (!\method_exists($this->filesystem, 'getConfig')) {
            throw new \LogicException('The decorated filesystem has no config', 1795670235);
        }

        return $this->filesystem->getConfig();
    }

    /**
     * Modify the path before it will be passed to the filesystem
     */
    abstract public function preparePath(string $path): string;

    /**
     * Remove the modified parts from the filesystem
     */
    abstract public function stripPath(string $path): string;
}
