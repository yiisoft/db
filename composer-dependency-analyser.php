<?php

declare(strict_types=1);

use ShipMonk\ComposerDependencyAnalyser\Config\Configuration;
use ShipMonk\ComposerDependencyAnalyser\Config\ErrorType;

$config = (new Configuration())
    ->disableComposerAutoloadPathScan()
    ->setFileExtensions(['php'])
    ->addPathToScan(__DIR__ . '/config', isDev: false)
    ->addPathToScan(__DIR__ . '/src', isDev: false)
    ->addPathToScan(__DIR__ . '/tests', isDev: true)
    ->ignoreErrorsOnPackages(['yiisoft/yii-debug'], [ErrorType::DEV_DEPENDENCY_IN_PROD])
    ->ignoreErrorsOnExtensionAndPaths(
        'ext-pdo',
        [__DIR__ . '/src/Driver/Pdo', __DIR__ . '/src/Exception/ConvertException.php'],
        [ErrorType::DEV_DEPENDENCY_IN_PROD],
    )
    // Virtual packages that are not directly used in the code.
    ->ignoreErrorsOnPackages(
        ['yiisoft/db-implementation'],
        [ErrorType::UNUSED_DEPENDENCY],
    );

// PHP core classes introduced in PHP 8.2 are not available in older PHP versions.
if (\PHP_VERSION_ID < 80200) {
    $config->ignoreUnknownClasses(['SensitiveParameter', 'SensitiveParameterValue']);
}

return $config;
