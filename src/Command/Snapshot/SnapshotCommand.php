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

namespace Fusio\Cli\Command\Snapshot;

use Fusio\Cli\Service\Snapshot;
use RuntimeException;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * SnapshotCommand
 *
 * @author  Christoph Kappestein <christoph.kappestein@gmail.com>
 * @license http://www.apache.org/licenses/LICENSE-2.0
 * @link    https://www.fusio-project.org/
 */
class SnapshotCommand extends Command
{
    public function __construct(private Snapshot $snapshot)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->setName('snapshot')
            ->setDescription('Downloads the complete Fusio configuration and writes it to local files, which can be deployed again')
            ->setHelp(<<<'TEXT'
Fetches all entities (actions, agents, config, connections, cronjobs, events, operations, plans, rates, roles, schemas
and scopes) from the Fusio instance you are logged in to and materializes them as YAML/JSON files below the given
directory. The result is the reverse of the <info>deploy</info> command, so the written files can be used to recreate
a fully configured Fusio instance:

  <info>%command.full_name% ./out</info>
  <info>%command.full_name% ./out && fusio deploy ./out/.fusio.yml</info>

The following structure is written to the directory:

  .fusio.yml                    Entry file which includes the files below, used by the deploy command
  resources/<type>.yaml         Index of all entities of a type, e.g. resources/action.yaml
  resources/<type>s/<name>.*    One file per entity, e.g. resources/actions/My-Action.yaml

The directory must already exist. Existing files with the same name are overwritten, files of entities which no longer
exist on the instance are not removed.
TEXT)
            ->addArgument('base_path', InputArgument::REQUIRED, 'Existing directory to write the snapshot to, either absolute or relative to the current working directory');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $basePath = $input->getArgument('base_path');
        if (!is_string($basePath) || $basePath === '') {
            throw new RuntimeException('Provided an invalid base path');
        }

        $resolved = realpath($basePath);
        if ($resolved === false || !is_dir($resolved)) {
            throw new RuntimeException('Provided base path is not a directory: ' . $basePath);
        }

        $basePath = $resolved;

        foreach ($this->snapshot->snapshot($basePath) as $message) {
            $output->writeln($message);
        }

        $output->writeln('');
        $output->writeln('Snapshot successfully written to ' . $basePath);
        $output->writeln('');

        return self::SUCCESS;
    }
}
