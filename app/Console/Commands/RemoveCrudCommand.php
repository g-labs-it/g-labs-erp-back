<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Contracts\Filesystem\FileNotFoundException;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class RemoveCrudCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'remove:crud {name : The entity name in PascalCase (e.g. Customer)} {--force : Skip confirmation prompt}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Remove a generated CRUD scaffold: Model, Constant, Controller, Service, Repository, Form Requests, Migration, and Routes';

    /**
     * Execute the console command.
     * @throws FileNotFoundException
     */
    public function handle(): void
    {
        $name = Str::studly($this->argument('name'));

        $classSnakePlural = Str::snake(Str::plural($name));
        $classKebabPlural = Str::kebab(Str::plural($name));

        if (!$this->option('force')) {
            $this->warn("This will permanently delete all generated files for: <fg=cyan>{$name}</>");
            $this->newLine();

            if (!$this->confirm("Are you sure you want to remove the [{$name}] CRUD scaffold?")) {
                $this->info('Operation cancelled.');
                return;
            }
        }

        $this->newLine();
        $this->info("Removing CRUD scaffold for: <fg=cyan>{$name}</>");
        $this->newLine();

        $this->removeFile(app_path("Constants/{$name}Constant.php"));
        $this->removeFile(app_path("Models/{$name}.php"));
        $this->removeDirectory(app_path("Http/Controllers/V1/{$name}"));
        $this->removeDirectory(app_path("Services/{$name}"));
        $this->removeDirectory(app_path("Repositories/{$name}"));
        $this->removeDirectory(app_path("Http/Requests/{$name}"));
        $this->removeMigration($classSnakePlural);
        $this->removeRoutes($name, $classKebabPlural);

        $this->newLine();
        $this->info("✓ CRUD scaffold for <fg=cyan>[{$name}]</> removed successfully.");
        $this->newLine();
    }

    /**
     *
     * Summary: Delete a single file if it exists
     *
     * @param string $path
     * @return void
     */
    private function removeFile(string $path): void
    {
        $relativePath = str_replace(base_path() . '/', '', $path);

        if (!File::exists($path)) {
            $this->warn("  SKIPPED  {$relativePath} (not found)");
            return;
        }

        File::delete($path);
        $this->line("  <fg=red>DELETED</>  {$relativePath}");
    }

    /**
     *
     * Summary: Recursively delete a directory if it exists
     *
     * @param string $path
     * @return void
     */
    private function removeDirectory(string $path): void
    {
        $relativePath = str_replace(base_path() . '/', '', $path);

        if (!File::isDirectory($path)) {
            $this->warn("  SKIPPED  {$relativePath}/ (not found)");
            return;
        }

        File::deleteDirectory($path);
        $this->line("  <fg=red>DELETED</>  {$relativePath}/");
    }

    /**
     *
     * Summary: Find and delete the migration file matching the entity's table name
     *
     * @param string $classSnakePlural
     * @return void
     */
    private function removeMigration(string $classSnakePlural): void
    {
        $pattern = database_path("migrations/*_create_{$classSnakePlural}_table.php");
        $files = glob($pattern);

        if (empty($files)) {
            $this->warn("  SKIPPED  database/migrations/*_create_{$classSnakePlural}_table.php (not found)");
            return;
        }

        foreach ($files as $file) {
            $relativePath = str_replace(base_path() . '/', '', $file);
            File::delete($file);
            $this->line("  <fg=red>DELETED</>  {$relativePath}");
        }
    }

    /**
     *
     * Summary: Remove the use statement and route group from routes/api.php
     *
     * @param string $name
     * @param string $classKebabPlural
     * @return void
     * @throws FileNotFoundException
     */
    private function removeRoutes(string $name, string $classKebabPlural): void
    {
        $apiRoutesPath = base_path('routes/api.php');

        if (!File::exists($apiRoutesPath)) {
            $this->warn("  SKIPPED  routes/api.php (file not found)");
            return;
        }

        $content = File::get($apiRoutesPath);

        if (!str_contains($content, "{$name}Controller::class")) {
            $this->warn("  SKIPPED  routes/api.php ({$name} routes not found)");
            return;
        }

        // --- 1. Remove use statement ---
        $useStatement = "use App\\Http\\Controllers\\V1\\{$name}\\{$name}Controller;";
        $content = str_replace("\n{$useStatement}", '', $content);
        $content = str_replace("{$useStatement}\n", '', $content);

        // --- 2. Remove the route group block ---
        $pattern = '/\n[ \t]+Route::prefix\(\'' . preg_quote($classKebabPlural, '/') . '\'\)' .
            '->middleware\(\'auth:sanctum\'\)->group\(function \(\) \{.*?\}\);/s';

        $content = preg_replace($pattern, '', $content);

        // --- 3. Collapse excessive blank lines left behind after removal ---
        $content = preg_replace("/\n{3,}/", "\n\n", $content);

        File::put($apiRoutesPath, $content);

        $this->line("  <fg=red>UPDATED</>  routes/api.php");
    }
}
