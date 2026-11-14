<?php

declare(strict_types=1);

namespace App\Command;

use App\Service\EmissionFactorCsv;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

#[AsCommand(name: 'app:factors:import', description: 'Import emission factors from a CSV file into a dataset')]
final class ImportFactorsCommand extends Command
{
    public function __construct(
        private readonly EmissionFactorCsv $csv,
        #[Autowire('%kernel.project_dir%/data/emission-factors/open-factors-2025.csv')]
        private readonly string $defaultFile,
        #[Autowire('%env(EMISSION_DATASET_CODE)%')]
        private readonly string $defaultDataset,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addArgument('file', InputArgument::OPTIONAL, 'CSV file (see DATA_SOURCES.md for the columns)', $this->defaultFile)
            ->addOption('dataset', null, InputOption::VALUE_REQUIRED, 'Dataset code', $this->defaultDataset)
            ->addOption('name', null, InputOption::VALUE_REQUIRED, 'Dataset name when it is created', 'Open emission factors 2025')
            ->addOption('if-empty', null, InputOption::VALUE_NONE, 'Do nothing when the dataset already has factors (keeps admin edits)');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $dataset = $this->csv->findOrCreateDataset(
            (string) $input->getOption('dataset'),
            (string) $input->getOption('name'),
            'Free emission factors (DESNZ, Ember, IPCC, OWID) and illustrative values. See DATA_SOURCES.md.',
        );

        if ($input->getOption('if-empty') && $dataset->getEmissionFactors()->count() > 0) {
            $io->writeln(sprintf('Dataset %s already has factors, skipped.', $dataset->getCode()));

            return Command::SUCCESS;
        }

        $r = $this->csv->import((string) $input->getArgument('file'), $dataset);
        foreach ($r['errors'] as $error) {
            $io->warning($error);
        }
        $io->success(sprintf(
            'Dataset %s: %d created, %d updated, %d skipped.',
            $dataset->getCode(),
            $r['created'],
            $r['updated'],
            $r['skipped'],
        ));

        return $r['errors'] === [] ? Command::SUCCESS : Command::FAILURE;
    }
}
