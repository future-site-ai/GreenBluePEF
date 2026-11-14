<?php

declare(strict_types=1);

namespace App\Tests;

use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\BufferedOutput;
use Symfony\Component\HttpKernel\KernelInterface;

/**
 * Builds a fresh SQLite test database with the schema, reference data, open emission factors
 * and the questionnaire set-up (optionally the demo data). Done once per test class.
 */
trait DatabaseTrait
{
    protected static function buildDatabase(KernelInterface $kernel, bool $demo = false): void
    {
        $app = new Application($kernel);
        $app->setAutoExit(false);

        $commands = [
            ['command' => 'doctrine:schema:drop', '--force' => true, '--full-database' => true],
            ['command' => 'doctrine:schema:create'],
            ['command' => 'app:reference:import'],
            ['command' => 'app:factors:import'],
            ['command' => 'app:seed'] + ($demo ? ['--demo' => true] : []),
        ];
        foreach ($commands as $args) {
            $out = new BufferedOutput();
            $code = $app->run(new ArrayInput($args + ['--no-interaction' => true]), $out);
            if ($code !== 0) {
                throw new \RuntimeException(sprintf("%s failed:\n%s", $args['command'], $out->fetch()));
            }
        }
    }
}
