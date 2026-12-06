<?php
/*
 * Fusio - Self-Hosted API Management for Builders.
 * For the current version and information visit <https://www.fusio-project.org/>
 *
 * Copyright (c) Christoph Kappestein <christoph.kappestein@gmail.com>
 *
 * Licensed under the Apache License, Version 2.0 (the "License");
 * you may not use this file except in compliance with the License.
 * You may obtain a copy of the License at
 *
 *     http://www.apache.org/licenses/LICENSE-2.0
 *
 * Unless required by applicable law or agreed to in writing, software
 * distributed under the License is distributed on an "AS IS" BASIS,
 * WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either express or implied.
 * See the License for the specific language governing permissions and
 * limitations under the License.
 */


namespace Fusio\Cli\Service\Snapshot;

use Fusio\Cli\Service\SnapshotInterface;
use Generator;
use RuntimeException;
use stdClass;
use Symfony\Component\Yaml\Tag\TaggedValue;
use Symfony\Component\Yaml\Yaml;

/**
 * Base class which writes every entity into a separate yaml file and creates an index file which includes all of
 * them. The result can be consumed by the deploy command
 *
 * @author  Christoph Kappestein <christoph.kappestein@gmail.com>
 * @license http://www.apache.org/licenses/LICENSE-2.0
 * @link    https://www.fusio-project.org/
 */
abstract class EntityAbstract implements SnapshotInterface
{
    public function snapshot(Generator $entries, string $basePath): Generator
    {
        $type = $this->getType();
        $dir = 'resources/' . $type . 's';
        $index = [];

        foreach ($entries as $entry) {
            $name = $this->getName($entry);
            if ($name === null) {
                continue;
            }

            $path = $dir . '/' . self::fileName($name) . '.' . $this->getExtension();
            self::write($basePath, $path, $this->serialize($this->transform($entry)));

            $index[$name] = new TaggedValue('include', $path);

            yield 'Snapshot ' . $type . ' ' . $name;
        }

        self::writeIndex($basePath, $type, $index);
    }

    abstract protected function getType(): string;

    protected function getExtension(): string
    {
        return 'yaml';
    }

    /**
     * Removes all fields which are not part of the deploy format, the name is the key of the index
     */
    protected function transform(stdClass $entry): stdClass
    {
        $entry = clone $entry;
        unset($entry->kind, $entry->name);

        return $entry;
    }

    protected function serialize(stdClass $entry): string
    {
        return self::dump($entry);
    }

    protected function getName(stdClass $entry): ?string
    {
        $name = $entry->name ?? null;

        return is_string($name) && $name !== '' ? $name : null;
    }

    public static function dump(mixed $data): string
    {
        return Yaml::dump($data, 20, 2, Yaml::DUMP_OBJECT_AS_MAP | Yaml::DUMP_MULTI_LINE_LITERAL_BLOCK);
    }

    /**
     * @param array<string, mixed> $index
     */
    public static function writeIndex(string $basePath, string $type, array $index): void
    {
        if (count($index) > 0) {
            self::write($basePath, 'resources/' . $type . '.yaml', self::dump($index));
        }
    }

    public static function write(string $basePath, string $path, string $content): void
    {
        $file = $basePath . '/' . $path;
        $dir = dirname($file);
        if (!is_dir($dir) && !mkdir($dir, 0777, true) && !is_dir($dir)) {
            throw new RuntimeException('Could not create directory ' . $dir);
        }

        if (file_put_contents($file, $content) === false) {
            throw new RuntimeException('Could not write file ' . $file);
        }
    }

    public static function fileName(string $name): string
    {
        return trim((string) preg_replace('/[^A-Za-z0-9._-]/', '_', $name), '.') ?: '_';
    }
}
