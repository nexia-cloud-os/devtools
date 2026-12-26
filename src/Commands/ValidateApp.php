<?php

declare(strict_types=1);

namespace Nexia\Devtools\Commands;

use Illuminate\Console\Command;
use Nexia\AppRuntime\AppPackageMetadataReader;
use Nexia\Devtools\Commands\Concerns\WritesFlatTranslationCatalogs;
use Nexia\Devtools\Validation\AppSdkGeneration;
use Nexia\Devtools\Validation\AppSurfaceStandardScanner;
use Nexia\ResourceReference\ResourceRef;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use RuntimeException;
use Symfony\Component\Process\Process;
use Throwable;

/** Local source checks only: never boot an App or execute its Composer scripts. */
final class ValidateApp extends Command
{
    use WritesFlatTranslationCatalogs;

    protected $signature = 'validate {directory=. : App source directory}';

    protected $description = 'Validate App metadata and PHP syntax without executing App code';

    public function handle(AppPackageMetadataReader $reader): int
    {
        try {
            $root = realpath((string) $this->argument('directory'));
            if ($root === false || ! is_file($root.'/composer.json') || is_link($root.'/composer.json')) {
                throw new RuntimeException('App composer.json is unavailable.');
            }
            $definition = $reader->read($root);
            $composer = json_decode(file_get_contents($root.'/composer.json'), true, flags: JSON_THROW_ON_ERROR);
            if (! is_string($composer['name'] ?? null)
                || ! preg_match('/^[a-z0-9_.-]+\/[a-z0-9_.-]+$/D', $composer['name'])) {
                throw new RuntimeException('Composer package name must use vendor/package.');
            }
            $namespaces = $composer['autoload']['psr-4'] ?? null;
            if (! is_array($namespaces) || $namespaces === []) {
                throw new RuntimeException('Declare the App PSR-4 source namespace.');
            }
            $paths = [];
            $manifestFound = false;
            foreach ($namespaces as $namespace => $directories) {
                if (! is_string($namespace) || ! str_ends_with($namespace, '\\')) {
                    throw new RuntimeException('PSR-4 namespaces must end with a backslash.');
                }
                foreach ((array) $directories as $directory) {
                    $path = is_string($directory) ? realpath($root.'/'.$directory) : false;
                    if ($path === false || ! is_dir($path) || ! str_starts_with($path, $root.'/')) {
                        throw new RuntimeException('PSR-4 source directories must exist inside this App.');
                    }
                    $paths[] = $path;
                    if (str_starts_with($definition->manifestClass, $namespace)) {
                        $relative = str_replace('\\', '/', substr($definition->manifestClass, strlen($namespace))).'.php';
                        $manifestFound = $manifestFound || is_file($path.'/'.$relative);
                    }
                }
            }
            if (! $manifestFound) {
                throw new RuntimeException('Manifest file does not match the declared PSR-4 mapping.');
            }
            $generation = AppSdkGeneration::declared($composer);
            AppSdkGeneration::checkPackage($root, $composer, $generation);
            $directories = ['routes', 'database/migrations', 'tests'];
            if ($generation === 2) {
                $directories[] = 'resources/js';
                $directories[] = 'integration';
            }
            foreach ($directories as $directory) {
                if (is_dir($root.'/'.$directory)) {
                    $path = realpath($root.'/'.$directory);
                    if (is_link($root.'/'.$directory) || $path === false || ! str_starts_with($path, $root.'/')) {
                        throw new RuntimeException('Source directories must remain inside this App: '.$directory);
                    }
                    $paths[] = $path;
                }
            }
            $checked = [];
            foreach (array_unique($paths) as $path) {
                foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($path, RecursiveDirectoryIterator::SKIP_DOTS), RecursiveIteratorIterator::SELF_FIRST) as $file) {
                    if ($file->isLink()) {
                        throw new RuntimeException('Source checks reject symlinks: '.substr($file->getPathname(), strlen($root) + 1));
                    }
                    if (! $file->isFile() || $file->getExtension() !== 'php' || isset($checked[$file->getPathname()])) {
                        continue;
                    }
                    try {
                        $tokens = token_get_all(file_get_contents($file->getPathname()), TOKEN_PARSE);
                    } catch (\ParseError) {
                        throw new RuntimeException('Invalid PHP syntax: '.substr($file->getPathname(), strlen($root) + 1));
                    }
                    // Inspect code tokens only; comments and examples must not trigger diagnostics.
                    $code = implode('', array_map(static fn ($token) => is_array($token)
                        ? (in_array($token[0], [T_WHITESPACE, T_COMMENT, T_DOC_COMMENT], true) ? ''
                            : ($token[0] === T_CONSTANT_ENCAPSED_STRING ? "\0" : $token[1])) : $token, $tokens));
                    if (preg_match('/(?:\$request(?:->|\?->)user\(\)|auth\(\)(?:->|\?->)user\(\))(?:->|\?->)getKey\(/', $code)) {
                        throw new RuntimeException('Authenticated users are not Eloquent models: '.substr($file->getPathname(), strlen($root) + 1).'. Use getAuthIdentifier() on the authenticated user; use key() for SDK Actor.');
                    }
                    if (str_contains($code, 'fieldSchema:')) {
                        $this->checkReferenceLiterals($tokens, substr($file->getPathname(), strlen($root) + 1));
                    }
                    $checked[$file->getPathname()] = true;
                }
            }
            $catalogs = glob($root.'/resources/lang/*.json') ?: [];
            foreach ($catalogs as $file) {
                $resolved = realpath($file);
                if (is_link($file) || $resolved === false || ! str_starts_with($resolved, $root.'/')) {
                    throw new RuntimeException('Translation catalogs must remain inside this App.');
                }
                $translations = $this->decodeFlatTranslationCatalog(file_get_contents($file), $file);
                foreach ($translations as $key => $value) {
                    $length = mb_strlen($value, 'UTF-8');
                    if ($length > 2000) {
                        throw new RuntimeException(sprintf(
                            '%s: translation %s has %d characters; maximum %d. Shorten the value before nexia dev.',
                            'resources/lang/'.basename($file), json_encode($key, JSON_THROW_ON_ERROR),
                            $length, 2000,
                        ));
                    }
                }
            }
            if ($generation === 2) {
                // Only the independently installed tool may provide executable checks.
                $check = new Process([PHP_BINARY, AppSdkGeneration::retiredSymbolChecker(), '--app', ...array_unique($paths)]);
                if ($check->run() !== 0) {
                    throw new RuntimeException(str_replace($root.'/', '', $check->getErrorOutput()));
                }
            }
            $surfaceViolations = (new AppSurfaceStandardScanner($root, $definition->appKey))->scan();
            foreach ($surfaceViolations as $violation) {
                $this->warn($violation['file'].': '.$violation['rule'].' — '.$violation['detail']);
            }
            $this->info("{$definition->appKey}: metadata and ".count($checked).' PHP source files are valid.');
            $this->line(count($catalogs).' flat translation catalogs are valid.');
            $this->line('Local source checks only; App PHP was not executed. Dynamic querySchema/fieldSchema catalogs require isolated validation through nexia dev or an SDK catalog policy test. Dependencies, permissions, migrations and remote runtime behavior require platform validation.');

            return self::SUCCESS;
        } catch (Throwable $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }
    }

    /** Check only complete literals in a named fieldSchema array. Dynamic values require runtime validation. */
    private function checkReferenceLiterals(array $tokens, string $path): void
    {
        $parts = [];
        foreach ($tokens as $token) {
            if (! is_array($token) || ! in_array($token[0], [T_WHITESPACE, T_COMMENT, T_DOC_COMMENT], true)) {
                $parts[] = is_array($token) ? $token[1] : $token;
            }
        }
        $depth = 0;
        foreach ($parts as $i => $part) {
            if ($part === '[' && ($depth > 0 || (($parts[$i - 1] ?? null) === ':' && ($parts[$i - 2] ?? null) === 'fieldSchema'))) {
                $depth++;
            } elseif ($part === ']' && $depth > 0) {
                $depth--;
            } elseif ($depth === 2 && in_array($part, ["'accepted_resource_keys'", '"accepted_resource_keys"'], true)
                && ($parts[$i + 1] ?? null) === '=>' && ($parts[$i + 2] ?? null) === '[') {
                $seen = [];
                for ($j = $i + 3; isset($parts[$j]) && $parts[$j] !== ']'; $j += 2) {
                    // A spread, constant or expression requires the isolated catalog check.
                    if (! in_array($parts[$j + 1] ?? null, [',', ']'], true)
                        || ! preg_match('/^([\x22\x27])([a-zA-Z0-9._ -]*)\1$/D', $parts[$j], $match)) break;
                    $target = $match[2];
                    if (isset($seen[$target]) || ! ResourceRef::hasCanonicalIdentity(explode('.', $target)[0], $target)) {
                        throw new RuntimeException($path.' has invalid accepted_resource_keys. Use unique canonical Resource keys.');
                    }
                    $seen[$target] = true;
                    if ($parts[$j + 1] === ']') break;
                }
            } elseif ($depth === 2 && in_array($part, ["'reference_resource_key'", '"reference_resource_key"'], true)
                && ($parts[$i + 1] ?? null) === '=>' && in_array($parts[$i + 3] ?? null, [',', ']'], true)
                && preg_match('/^([\x22\x27])([a-zA-Z0-9._ -]*)\1$/D', $parts[$i + 2] ?? '', $match)
                && ! ResourceRef::hasCanonicalIdentity(explode('.', $match[2])[0], $match[2])) {
                throw new RuntimeException($path.' has an invalid reference_resource_key. Use a canonical App and Resource key.');
            }
        }
    }
}
