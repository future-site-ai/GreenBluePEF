<?php

declare(strict_types=1);

namespace App\Command;

use Doctrine\DBAL\Connection;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Loads continents, countries, cities and airports from data/reference/*.csv
 * (GeoNames CC BY 4.0, OurAirports public domain). Tables that already hold rows are skipped.
 */
#[AsCommand(name: 'app:reference:import', description: 'Import continents, countries, cities and airports from data/reference')]
final class ImportReferenceDataCommand extends Command
{
    private const TABLES = [
        'continent' => ['file' => 'continents.csv', 'map' => ['code' => 'code', 'name' => 'name']],
        'country' => ['file' => 'countries.csv', 'map' => [
            'name' => 'name', 'country_iso2' => 'country_iso2', 'capital_string' => 'capital',
            'latitude' => 'latitude', 'longitude' => 'longitude', 'continent' => 'continent',
        ]],
        'city' => ['file' => 'cities.csv', 'map' => [
            'country_iso2' => 'country_iso2', 'country' => 'country', 'city' => 'city',
            'latitude' => 'latitude', 'longitude' => 'longitude',
        ]],
        'airport' => ['file' => 'airports.csv', 'map' => [
            'country_iso2' => 'country_iso2', 'country' => 'country', 'airport_name' => 'airport_name',
            'latitude' => 'latitude', 'longitude' => 'longitude',
        ]],
    ];

    public function __construct(
        private readonly Connection $connection,
        #[Autowire('%kernel.project_dir%/data/reference')]
        private readonly string $defaultDir,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption('dir', null, InputOption::VALUE_REQUIRED, 'Folder with the CSV files', $this->defaultDir);
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $dir = rtrim((string) $input->getOption('dir'), '/');

        foreach (self::TABLES as $table => $spec) {
            $count = (int) $this->connection->fetchOne(sprintf('SELECT COUNT(*) FROM %s', $table));
            if ($count > 0) {
                $io->writeln(sprintf('%-10s already has %d rows, skipped', $table, $count));
                continue;
            }

            $fh = fopen($dir . '/' . $spec['file'], 'rb');
            if ($fh === false) {
                $io->error(sprintf('Missing %s/%s', $dir, $spec['file']));

                return Command::FAILURE;
            }
            $header = fgetcsv($fh, escape: '');
            $columns = array_keys($spec['map']);
            $n = 0;
            $batch = [];
            $this->connection->beginTransaction();
            while (($cells = fgetcsv($fh, escape: '')) !== false) {
                $row = array_combine($header, $cells);
                foreach ($spec['map'] as $csvColumn) {
                    $batch[] = $row[$csvColumn] === '' ? null : $row[$csvColumn];
                }
                ++$n;
                if ($n % 500 === 0) {
                    $this->insertBatch($table, $columns, $batch);
                    $batch = [];
                }
            }
            $this->insertBatch($table, $columns, $batch);
            $this->connection->commit();
            fclose($fh);
            $io->writeln(sprintf('%-10s %d rows imported', $table, $n));
        }

        $io->success('Reference data ready.');

        return Command::SUCCESS;
    }

    /**
     * @param list<string>       $columns
     * @param list<string|null>  $values  flat list, count($columns) values per row
     */
    private function insertBatch(string $table, array $columns, array $values): void
    {
        if ($values === []) {
            return;
        }
        $rowSql = '(' . implode(', ', array_fill(0, \count($columns), '?')) . ')';
        $rows = intdiv(\count($values), \count($columns));
        $this->connection->executeStatement(
            sprintf('INSERT INTO %s (%s) VALUES %s', $table, implode(', ', $columns), implode(', ', array_fill(0, $rows, $rowSql))),
            $values,
        );
    }
}
