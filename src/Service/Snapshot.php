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

namespace Fusio\Cli\Service;

use Fusio\Cli\Service\Import\Types;
use Generator;
use Symfony\Component\Yaml\Tag\TaggedValue;

/**
 * Snapshot
 *
 * @author  Christoph Kappestein <christoph.kappestein@gmail.com>
 * @license http://www.apache.org/licenses/LICENSE-2.0
 * @link    https://www.fusio-project.org/
 */
readonly class Snapshot
{
    /**
     * @var array<string, SnapshotInterface>
     */
    private array $types;

    public function __construct(
        private Export $export,
        Snapshot\Action $action,
        Snapshot\Config $config,
        Snapshot\Connection $connection,
        Snapshot\Cronjob $cronjob,
        Snapshot\Event $event,
        Snapshot\Plan $plan,
        Snapshot\Rate $rate,
        Snapshot\Schema $schema,
        Snapshot\Scope $scope,
        Snapshot\Role $role,
        Snapshot\Operation $operation,
        Snapshot\Agent $agent,
    ) {
        $this->types = [
            Types::TYPE_ACTION => $action,
            Types::TYPE_CONFIG => $config,
            Types::TYPE_CONNECTION => $connection,
            Types::TYPE_CRONJOB => $cronjob,
            Types::TYPE_EVENT => $event,
            Types::TYPE_PLAN => $plan,
            Types::TYPE_RATE => $rate,
            Types::TYPE_SCHEMA => $schema,
            Types::TYPE_SCOPE => $scope,
            Types::TYPE_ROLE => $role,
            Types::TYPE_OPERATION => $operation,
            Types::TYPE_AGENT => $agent,
        ];
    }

    public function snapshot(string $basePath): Generator
    {
        foreach ($this->types as $type => $snapshot) {
            yield from $snapshot->snapshot($this->iterateType($type), $basePath);
        }

        // root file which includes the index file of every type
        $root = [];
        foreach (array_keys($this->types) as $type) {
            if (is_file($basePath . '/resources/' . $type . '.yaml')) {
                $root[$type] = new TaggedValue('include', 'resources/' . $type . '.yaml');
            }
        }

        Snapshot\EntityAbstract::write($basePath, '.fusio.yml', Snapshot\EntityAbstract::dump($root));

        yield 'Written .fusio.yml';
    }

    private function iterateType(string $type): Generator
    {
        $result = [];
        $this->export->exportType($type, 0, $result);

        foreach ($result as $row) {
            yield $row;
        }
    }
}
