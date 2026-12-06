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
            ->setDescription('Writes all Fusio configurations from the database to config files')
            ->addArgument('base_path', InputArgument::REQUIRED, 'The base path where the snapshot is written');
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
        $output->writeln('Snapshot successfully created');
        $output->writeln('');

        return self::SUCCESS;
    }
}
