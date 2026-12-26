<?php

declare(strict_types=1);

namespace Nexia\Devtools\Validation;

use Composer\InstalledVersions;
use Composer\Semver\Intervals;
use Composer\Semver\VersionParser;
use RuntimeException;

final class AppSdkGeneration
{
    public static function retiredSymbolChecker(): string
    {
        $sdk = InstalledVersions::getInstallPath('nexia-cloud-os/sdk-laravel');
        $manifest = $sdk.'/contract/retired-symbols.json';
        $checker = $sdk.'/bin/check-retired-symbols.php';
        if (! is_file($checker) || ! is_file($manifest)
            || (json_decode(file_get_contents($manifest), true, flags: JSON_THROW_ON_ERROR)['sdkMajor'] ?? null) !== 2) {
            throw new RuntimeException('SDK 2 Apps require Devtools installed with the matching Laravel SDK.');
        }

        return $checker;
    }

    public static function checkPackage(string $root, array $composer, ?int $generation): void
    {
        $file = $root.'/package.json';
        if (is_link($file)) {
            throw new RuntimeException('package.json must be a regular file inside the App.');
        }
        $package = is_file($file) ? json_decode(file_get_contents($file), true, flags: JSON_THROW_ON_ERROR) : [];
        $parser = new VersionParser;
        $candidate = $parser->parseConstraints('>=2.0 <3.0');
        $dev = $composer['require-dev']['nexia-cloud-os/sdk-laravel'] ?? null;
        if ($dev !== null && ($generation === 2
            ? ! Intervals::isSubsetOf($parser->parseConstraints($dev), $candidate)
            : Intervals::haveIntersections($parser->parseConstraints($dev), $candidate))) {
            throw new RuntimeException('The Laravel SDK in require-dev must match the App SDK generation.');
        }
        foreach (['peerDependencies', 'devDependencies', 'dependencies', 'optionalDependencies'] as $section) {
            $range = $package[$section]['@nexia/sdk'] ?? null;
            if ($range === null && ($generation !== 2 || ! in_array($section, ['peerDependencies', 'devDependencies'], true))) {
                continue;
            }
            if (! is_string($range) || ! preg_match('/\d/', $range)
                || ($generation === 2
                    ? ! Intervals::isSubsetOf($parser->parseConstraints($range), $candidate)
                    : Intervals::haveIntersections($parser->parseConstraints($range), $candidate))) {
                throw new RuntimeException("Declare @nexia/sdk in package.json {$section} for the same SDK generation as composer.json.");
            }
        }
    }

    /** Older Apps may predate an explicit SDK requirement. Never infer a React version for them. */
    public static function declared(array $composer): ?int
    {
        $range = $composer['require']['nexia-cloud-os/sdk-laravel'] ?? null;
        if ($range === null) {
            return null;
        }
        $parser = new VersionParser;
        $constraint = $parser->parseConstraints($range);
        foreach ([0, 1, 2] as $major) {
            if (Intervals::isSubsetOf($constraint, $parser->parseConstraints('>='.$major.'.0 <'.($major + 1).'.0'))) {
                return $major;
            }
        }

        throw new RuntimeException('Declare a single supported Laravel SDK generation in composer.json.');
    }
}
