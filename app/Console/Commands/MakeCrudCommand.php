<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Contracts\Filesystem\FileNotFoundException;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class MakeCrudCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'make:crud {name : The entity name in PascalCase (e.g. Customer)}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Generate a full CRUD scaffold: Model, Constant, Controller, Service, Repository, Form Requests, Migration, and Routes';

    /**
     * Execute the console command.
     * @throws FileNotFoundException
     */
    public function handle(): void
    {
        $name = Str::studly($this->argument('name'));

        $classLower = Str::camel($name);
        $classLowerPlural = Str::camel(Str::plural($name));
        $classSnakePlural = Str::snake(Str::plural($name));
        $classKebabPlural = Str::kebab(Str::plural($name));

        $classWords = str_replace('_', ' ', Str::snake($name));
        $classWordsPlural = str_replace('_', ' ', Str::snake(Str::plural($name)));
        $classWordsCapitalized = ucfirst($classWords);
        $classWordsCapitalizedPlural = ucfirst($classWordsPlural);

        $replacements = [
            '{{ class }}' => $name,
            '{{ classLower }}' => $classLower,
            '{{ classLowerPlural }}' => $classLowerPlural,
            '{{ classSnakePlural }}' => $classSnakePlural,
            '{{ classWords }}' => $classWords,
            '{{ classWordsPlural }}' => $classWordsPlural,
            '{{ classWordsCapitalized }}' => $classWordsCapitalized,
            '{{ classWordsCapitalizedPlural }}' => $classWordsCapitalizedPlural,
        ];

        $this->info("Generating CRUD scaffold for: <fg=cyan>{$name}</>");
        $this->newLine();

        $this->generateConstant($name, $replacements);
        $this->generateModel($name, $replacements);
        $this->generateController($name, $replacements);
        $this->generateService($name, $replacements);
        $this->generateRepository($name, $replacements);
        $this->generateStoreRequest($name, $replacements);
        $this->generateUpdateRequest($name, $replacements);
        $this->generateMigration($name, $replacements, $classSnakePlural);
        $this->registerRoutes($name, $classLower, $classKebabPlural);

        $this->newLine();
        $this->info("✓ CRUD scaffold for <fg=cyan>[{$name}]</> generated successfully.");
        $this->newLine();
        $this->line('  <fg=yellow>Next steps:</>');
        $this->line("  1. Add your columns to the migration file in <fg=gray>database/migrations/</>");
        $this->line("  2. Add field assignments to <fg=gray>{$name}Repository</> (store & update methods)");
        $this->line("  3. Add validation rules to <fg=gray>Store{$name}Request</> & <fg=gray>Update{$name}Request</>");
        $this->newLine();
    }

    /**
     *
     * Summary: Resolve a stub, replace placeholders, and write the file to its destination
     *
     * @param string $stub
     * @param array $replacements
     * @param string $destination
     * @return void
     * @throws FileNotFoundException
     */
    private function generateFromStub(string $stub, array $replacements, string $destination): void
    {
        $stubPath = base_path("stubs/crud/{$stub}");

        if (!File::exists($stubPath)) {
            $this->error("  Stub not found: {$stubPath}");
            return;
        }

        $content = File::get($stubPath);
        $content = str_replace(array_keys($replacements), array_values($replacements), $content);

        $directory = dirname($destination);

        if (!File::isDirectory($directory)) {
            File::makeDirectory($directory, 0755, true);
        }

        if (File::exists($destination)) {
            $relativePath = str_replace(base_path() . '/', '', $destination);
            $this->warn("  SKIPPED  {$relativePath} (already exists)");
            return;
        }

        File::put($destination, $content);

        $relativePath = str_replace(base_path() . '/', '', $destination);
        $this->line("  <fg=green>CREATED</>  {$relativePath}");
    }

    /**
     *
     * Summary: Generate the entity constant class
     *
     * @param string $name
     * @param array $replacements
     * @return void
     * @throws FileNotFoundException
     */
    private function generateConstant(string $name, array $replacements): void
    {
        $this->generateFromStub(
            stub: 'constant.stub',
            replacements: $replacements,
            destination: app_path("Constants/{$name}Constant.php")
        );
    }

    /**
     *
     * Summary: Generate the Eloquent model
     *
     * @param string $name
     * @param array $replacements
     * @return void
     * @throws FileNotFoundException
     */
    private function generateModel(string $name, array $replacements): void
    {
        $this->generateFromStub(
            stub: 'model.stub',
            replacements: $replacements,
            destination: app_path("Models/{$name}.php")
        );
    }

    /**
     *
     * Summary: Generate the V1 controller
     *
     * @param string $name
     * @param array $replacements
     * @return void
     * @throws FileNotFoundException
     */
    private function generateController(string $name, array $replacements): void
    {
        $this->generateFromStub(
            stub: 'controller.stub',
            replacements: $replacements,
            destination: app_path("Http/Controllers/V1/{$name}/{$name}Controller.php")
        );
    }

    /**
     *
     * Summary: Generate the service class
     *
     * @param string $name
     * @param array $replacements
     * @return void
     * @throws FileNotFoundException
     */
    private function generateService(string $name, array $replacements): void
    {
        $this->generateFromStub(
            stub: 'service.stub',
            replacements: $replacements,
            destination: app_path("Services/{$name}/{$name}Service.php")
        );
    }

    /**
     *
     * Summary: Generate the repository class
     *
     * @param string $name
     * @param array $replacements
     * @return void
     * @throws FileNotFoundException
     */
    private function generateRepository(string $name, array $replacements): void
    {
        $this->generateFromStub(
            stub: 'repository.stub',
            replacements: $replacements,
            destination: app_path("Repositories/{$name}/{$name}Repository.php")
        );
    }

    /**
     *
     * Summary: Generate the store form request
     *
     * @param string $name
     * @param array $replacements
     * @return void
     * @throws FileNotFoundException
     */
    private function generateStoreRequest(string $name, array $replacements): void
    {
        $this->generateFromStub(
            stub: 'request.store.stub',
            replacements: $replacements,
            destination: app_path("Http/Requests/{$name}/Store{$name}Request.php")
        );
    }

    /**
     *
     * Summary: Generate the update form request
     *
     * @param string $name
     * @param array $replacements
     * @return void
     * @throws FileNotFoundException
     */
    private function generateUpdateRequest(string $name, array $replacements): void
    {
        $this->generateFromStub(
            stub: 'request.update.stub',
            replacements: $replacements,
            destination: app_path("Http/Requests/{$name}/Update{$name}Request.php")
        );
    }

    /**
     *
     * Summary: Generate the database migration with a timestamped filename
     *
     * @param string $name
     * @param array $replacements
     * @param string $classSnakePlural
     * @return void
     * @throws FileNotFoundException
     */
    private function generateMigration(string $name, array $replacements, string $classSnakePlural): void
    {
        $timestamp = now()->format('Y_m_d_His');
        $fileName = "{$timestamp}_create_{$classSnakePlural}_table.php";

        $this->generateFromStub(
            stub: 'migration.stub',
            replacements: $replacements,
            destination: database_path("migrations/{$fileName}")
        );
    }

    /**
     *
     * Summary: Inject the new route group and use statement into routes/api.php
     *
     * @param string $name
     * @param string $classLower
     * @param string $classKebabPlural
     * @return void
     * @throws FileNotFoundException
     */
    private function registerRoutes(string $name, string $classLower, string $classKebabPlural): void
    {
        $apiRoutesPath = base_path('routes/api.php');

        if (!File::exists($apiRoutesPath)) {
            $this->warn("  SKIPPED  routes/api.php (file not found)");
            return;
        }

        $content = File::get($apiRoutesPath);

        // Guard: skip if already registered
        if (str_contains($content, "{$name}Controller::class")) {
            $this->warn("  SKIPPED  routes/api.php ({$name} routes already registered)");
            return;
        }

        // --- 1. Insert use statement after the last existing use line ---
        $useStatement = "use App\\Http\\Controllers\\V1\\{$name}\\{$name}Controller;";
        $lines = explode("\n", $content);
        $lastUseIndex = -1;

        foreach ($lines as $index => $line) {
            if (str_starts_with(trim($line), 'use ')) {
                $lastUseIndex = $index;
            }
        }

        if ($lastUseIndex !== -1) {
            array_splice($lines, $lastUseIndex + 1, 0, $useStatement);
        }

        $content = implode("\n", $lines);

        // --- 2. Insert route group before the last '});' (closes v1 prefix group) ---
        $routeBlock = "\n" .
            "    Route::prefix('{$classKebabPlural}')->middleware('auth:sanctum')->group(function () {\n" .
            "        Route::get('/', [{$name}Controller::class, 'index']);\n" .
            "        Route::get('{" . $classLower . "Id}', [{$name}Controller::class, 'show']);\n" .
            "        Route::post('/', [{$name}Controller::class, 'store']);\n" .
            "        Route::put('{" . $classLower . "Id}', [{$name}Controller::class, 'update']);\n" .
            "        Route::delete('{" . $classLower . "Id}', [{$name}Controller::class, 'destroy']);\n" .
            "    });";

        $lastClosingPos = strrpos($content, '});');

        if ($lastClosingPos !== false) {
            $content = substr($content, 0, $lastClosingPos) . $routeBlock . "\n" . substr($content, $lastClosingPos);
        }

        File::put($apiRoutesPath, $content);

        $this->line("  <fg=green>UPDATED</>  routes/api.php");
    }
}
