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

use Fusio\Cli\Service\Client;
use Fusio\Cli\Service\Import\Types;
use stdClass;
use Throwable;

/**
 * Agent
 *
 * @author  Christoph Kappestein <christoph.kappestein@gmail.com>
 * @license http://www.apache.org/licenses/LICENSE-2.0
 * @link    https://www.fusio-project.org/
 */
class Agent extends EntityAbstract
{
    public function __construct(private readonly Client $client)
    {
    }

    protected function getType(): string
    {
        return Types::TYPE_AGENT;
    }

    protected function transform(stdClass $entry): stdClass
    {
        $entry = parent::transform($entry);

        // the deploy command expects the connection name, so that it can be resolved on the target instance
        if (isset($entry->connection) && is_int($entry->connection)) {
            try {
                $connection = $this->client->getById(Types::TYPE_CONNECTION, $entry->connection);
                if (isset($connection->name) && is_string($connection->name)) {
                    $entry->connection = $connection->name;
                }
            } catch (Throwable) {
                // keep the id
            }
        }

        return $entry;
    }
}
