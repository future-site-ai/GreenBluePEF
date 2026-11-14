<?php

declare(strict_types=1);

namespace App\Command;

use App\Entity\Dataset;
use App\Service\EmissionFactorCsv;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

#[AsCommand(name: 'app:factors:export', description: 'Export a dataset of emission factors as CSV')]
final class ExportFactorsCommand extends Command
{
    public function __construct(
        private readonly EmissionFactorCsv $csv,
        private readonly EntityManagerInterface $em,
        #[Autowire('%env(EMISSION_DATASET_CODE)%')]
        private readonly string $defaultDataset,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addArgument('file', InputArgument::OPTIONAL, 'Output file (default: standard output)')
            ->addOption('dataset', null, InputOption::VALUE_REQUIRED, 'Dataset code', $this->defaultDataset);
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $dataset = $this->em->getRepository(Dataset::class)->findOneBy(['code' => $input->getOption('dataset')]);
        if ($dataset === null) {
            $output->writeln('<error>Dataset not found.</error>');

            return Command::FAILURE;
        }

        $stream = $this->csv->export($dataset);
        $file = $input->getArgument('file');
        if ($file) {
            file_put_contents((string) $file, $stream);
            $output->writeln(sprintf('Written to %s', $file));
        } else {
            $output->write((string) stream_get_contents($stream));
        }

        return Command::SUCCESS;
    }
}
