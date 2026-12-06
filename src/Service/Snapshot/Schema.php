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

use Fusio\Cli\Service\Import\Types;
use Fusio\Cli\Service\SnapshotInterface;
use Generator;
use Symfony\Component\Yaml\Tag\TaggedValue;

/**
 * Schema
 *
 * @author  Christoph Kappestein <christoph.kappestein@gmail.com>
 * @license http://www.apache.org/licenses/LICENSE-2.0
 * @link    https://www.fusio-project.org/
 */
class Schema implements SnapshotInterface
{
    public function snapshot(Generator $entries, string $basePath): Generator
    {
        $dir = 'resources/schemas';
        $index = [];

        foreach ($entries as $entry) {
            if (!isset($entry->name) || !is_string($entry->name)) {
                continue;
            }

            $path = $dir . '/' . EntityAbstract::fileName($entry->name) . '.json';
            $json = json_encode($entry->source ?? new \stdClass(), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
            EntityAbstract::write($basePath, $path, $json . "\n");

            $index[$entry->name] = new TaggedValue('include', $path);

            yield 'Snapshot schema ' . $entry->name;
        }

        EntityAbstract::writeIndex($basePath, Types::TYPE_SCHEMA, $index);
    }
}
