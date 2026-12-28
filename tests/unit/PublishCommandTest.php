<?php

use CodeIgniter\CLI\CLI;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\Mock\MockInputOutput;
use Config\Services;
use Myth\Auth\Commands\Publish;

/**
 * @internal
 */
final class PublishCommandTest extends CIUnitTestCase
{
    protected function tearDown(): void
    {
        parent::tearDown();

        CLI::resetInputOutput();
    }

    /**
     * A published model that the config does not name would never be used.
     */
    public function testConfigNamesPublishedUserModel()
    {
        $files = $this->publishConfig('y');

        $this->assertArrayHasKey('Models/UserModel.php', $files);
        $this->assertStringContainsString(
            '$userProvider = \'' . APP_NAMESPACE . '\Models\UserModel\';',
            $files['Config/Auth.php'],
        );
    }

    public function testConfigNamesModelOfLibraryWhenModelsAreNotPublished()
    {
        $files = $this->publishConfig('n');

        $this->assertArrayNotHasKey('Models/UserModel.php', $files);
        $this->assertStringContainsString(
            '$userProvider = \'Myth\Auth\Models\UserModel\';',
            $files['Config/Auth.php'],
        );
    }

    /**
     * Publishes the config file, and the models if the answer is "y".
     *
     * @return array<string, string> The files the command would have written
     */
    private function publishConfig(string $publishModels): array
    {
        // Migration, Entities, Models, Controller, Views, Filters, Config, Language
        $io = new MockInputOutput();
        $io->setInputs(['n', 'n', $publishModels, 'n', 'n', 'n', 'y', 'n']);
        CLI::setInputOutput($io);

        $command = new class (Services::logger(), Services::commands()) extends Publish {
            /**
             * @var array<string, string>
             */
            public array $written = [];

            protected function writeFile(string $path, string $content)
            {
                $this->written[$path] = $content;
            }
        };
        $command->run([]);

        return $command->written;
    }
}
