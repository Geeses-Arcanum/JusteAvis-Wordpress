<?php

declare(strict_types=1);

if (! defined('ABSPATH')) {
    define('ABSPATH', dirname(__DIR__).'/');
}

require_once dirname(__DIR__).'/includes/attributes.php';

function pluginFile(string $path): string
{
    return (string) file_get_contents(dirname(__DIR__).'/'.$path);
}

it('names one version everywhere', function (): void {
    preg_match('/^ \* Version: (\S+)$/m', pluginFile('juste-avis.php'), $header);
    $version = $header[1];

    expect($version)->toMatch('/^\d+\.\d+\.\d+$/')
        ->and(pluginFile('juste-avis.php'))->toContain("define( 'JUSTE_AVIS_PLUGIN_VERSION', '{$version}' );")
        ->and(pluginFile('readme.txt'))->toContain("\nStable tag: {$version}\n")
        ->and(pluginFile('readme.txt'))->toContain("\n= {$version} =\n")
        ->and(json_decode(pluginFile('blocks/reviews/block.json'), true)['version'])->toBe($version)
        ->and(json_decode(pluginFile('blocks/review-button/block.json'), true)['version'])->toBe($version);
});

it('offers exactly the attributes shared with the JusteAvis app', function (): void {
    expect(juste_avis_attributes())->toBe(json_decode(pluginFile('tests/attributes.json'), true));
});
