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
use stdClass;
use Symfony\Component\Yaml\Tag\TaggedValue;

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

            $path = $dir . '/' . Writer::fileName($name) . '.' . $this->getExtension();
            Writer::write($basePath, $path, $this->serialize($this->transform($entry)));

            $index[$name] = new TaggedValue('include', $path);

            yield 'Snapshot ' . $type . ' ' . $name;
        }

        Writer::writeIndex($basePath, $type, $index);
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
        return Writer::dump($entry);
    }

    protected function getName(stdClass $entry): ?string
    {
        $name = $entry->name ?? null;

        return is_string($name) && $name !== '' ? $name : null;
    }
}
