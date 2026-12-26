<?php

declare(strict_types=1);

if (! defined('ABSPATH')) {
    define('ABSPATH', dirname(__DIR__).'/');
}

if (! function_exists('add_action')) {
    function add_action(string $hook, string $callback): void {}
}

if (! function_exists('get_option')) {
    function get_option(string $name, mixed $default = false): mixed
    {
        return $default;
    }
}

require_once dirname(__DIR__).'/includes/connection.php';
require_once dirname(__DIR__).'/includes/settings.php';

it('keeps a parsed connection when WordPress sanitizes the first save a second time', function (): void {
    $connection = ['host' => 'atelier.justeavis.com', 'widget_id' => '01maemxaz9thh2c04vv0mak10b'];

    expect(juste_avis_sanitize_connection_setting($connection))->toBe($connection);
});
