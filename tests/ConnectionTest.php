<?php

declare(strict_types=1);

if (! defined('ABSPATH')) {
    define('ABSPATH', dirname(__DIR__).'/');
}

require_once dirname(__DIR__).'/includes/connection.php';

function justeAvisPluginConnectionSnippet(string $element, array $attributes, string $scriptPath, string $scriptOrigin = 'https://justeavis.com'): string
{
    $lines = [
        '<script src="'.$scriptOrigin.$scriptPath.'" defer></script>',
        '<'.$element,
    ];

    foreach ($attributes as $name => $value) {
        $lines[] = '  '.$name.'="'.$value.'"';
    }

    $lines[] = '></'.$element.'>';

    return implode("\n", $lines);
}

function justeAvisPluginReviewsSnippet(string $widgetId, string $feedUrl, string $scriptPath = '/widget/juste-avis-testimonials.js'): string
{
    return justeAvisPluginConnectionSnippet(
        'juste-avis-testimonials',
        [
            'feed-url' => $feedUrl,
            'widget-id' => $widgetId,
        ],
        $scriptPath,
    );
}

function justeAvisPluginButtonSnippet(string $writeReviewUrl, string $scriptPath = '/widget/juste-avis-review-button.js'): string
{
    return justeAvisPluginConnectionSnippet(
        'juste-avis-review-button',
        ['write-review-url' => $writeReviewUrl],
        $scriptPath,
    );
}

it('parses both snippet elements and both display snippet forms into one connection shape', function (string $snippet, string $host, string $widgetId): void {
    $result = juste_avis_parse_embed_snippet($snippet);

    expect($result)->toBe([
        'ok' => true,
        'connection' => [
            'host' => $host,
            'widget_id' => $widgetId,
        ],
    ]);

    expect(juste_avis_feed_url($result['connection']))->toBe('https://'.$host.'/api/v1/widgets/'.$widgetId.'/testimonials')
        ->and(juste_avis_write_review_url($result['connection']))->toBe('https://'.$host.'/w/'.$widgetId);
})->with([
    'linked testimonials snippet' => [
        justeAvisPluginReviewsSnippet(
            '01maemxaz9thh2c04vv0mak10b',
            'https://reviews.example.test/api/v1/widgets/01maemxaz9thh2c04vv0mak10b/testimonials',
        ),
        'reviews.example.test',
        '01maemxaz9thh2c04vv0mak10b',
    ],
    'standalone testimonials snippet' => [
        justeAvisPluginConnectionSnippet(
            'juste-avis-testimonials',
            [
                'feed-url' => 'https://tenant.example.test/api/v1/widgets/01maemxaz9thh2c04vv0mak10b/testimonials',
                'cta-url' => 'https://tenant.example.test/reviews',
                'count' => '6',
            ],
            '/widget/juste-avis-testimonials.js',
        ),
        'tenant.example.test',
        '01maemxaz9thh2c04vv0mak10b',
    ],
    'review button snippet' => [
        justeAvisPluginButtonSnippet('https://tenant.example.test/w/01maemxaz9thh2c04vv0mak10b'),
        'tenant.example.test',
        '01maemxaz9thh2c04vv0mak10b',
    ],
    'single line snippet' => [
        '<script src="https://justeavis.com/widget/juste-avis-testimonials.js" defer></script><juste-avis-testimonials feed-url="https://tenant.example.test/api/v1/widgets/01maemxaz9thh2c04vv0mak10b/testimonials" widget-id="01maemxaz9thh2c04vv0mak10b"></juste-avis-testimonials>',
        'tenant.example.test',
        '01maemxaz9thh2c04vv0mak10b',
    ],
]);

it('reads a snippet pasted with HTML entities, curly quotes or a differently cased widget ID', function (callable $change): void {
    $id = '01maemxaz9thh2c04vv0mak10b';
    $snippet = justeAvisPluginReviewsSnippet($id, "https://tenant.example.test/api/v1/widgets/{$id}/testimonials");

    expect(juste_avis_parse_embed_snippet($change($snippet)))->toBe([
        'ok' => true,
        'connection' => ['host' => 'tenant.example.test', 'widget_id' => $id],
    ]);
})->with([
    'entities' => [fn (string $snippet): string => htmlspecialchars($snippet, ENT_QUOTES)],
    'curly quotes' => [fn (string $snippet): string => (string) preg_replace('/"([^"]*)"/', '“$1”', $snippet)],
    'upper-case widget ID' => [fn (string $snippet): string => str_replace('widget-id="01maemxaz9thh2c04vv0mak10b"', 'widget-id="01MAEMXAZ9THH2C04VV0MAK10B"', $snippet)],
]);

it('accepts a configured script origin used for testing', function (): void {
    $snippet = justeAvisPluginConnectionSnippet(
        'juste-avis-testimonials',
        [
            'feed-url' => 'https://tenant.example.test/api/v1/widgets/01maemxaz9thh2c04vv0mak10b/testimonials',
            'widget-id' => '01maemxaz9thh2c04vv0mak10b',
        ],
        '/widget/juste-avis-testimonials.js',
        'http://workspace.jawp.test',
    );

    $result = juste_avis_parse_embed_snippet($snippet, 'http://workspace.jawp.test');

    expect($result['ok'])->toBeTrue()
        ->and($result['connection']['host'])->toBe('tenant.example.test');
});

it('rejects invalid snippets and unsafe URLs', function (string $snippet, string $expectedError): void {
    $result = juste_avis_parse_embed_snippet($snippet);

    expect($result['ok'])->toBeFalse()
        ->and($result['error'])->toBe($expectedError);
})->with([
    'empty paste' => ['', 'empty'],
    'whitespace paste' => ["  \n\t ", 'empty'],
    'missing script' => [
        '<juste-avis-testimonials feed-url="https://tenant.example.test/api/v1/widgets/01maemxaz9thh2c04vv0mak10b/testimonials" widget-id="01maemxaz9thh2c04vv0mak10b"></juste-avis-testimonials>',
        'missing_script',
    ],
    'missing element' => [
        '<script src="https://justeavis.com/widget/juste-avis-testimonials.js" defer></script>',
        'missing_element',
    ],
    'both elements' => [
        justeAvisPluginReviewsSnippet('01maemxaz9thh2c04vv0mak10b', 'https://tenant.example.test/api/v1/widgets/01maemxaz9thh2c04vv0mak10b/testimonials')
        .justeAvisPluginConnectionSnippet('juste-avis-review-button', ['write-review-url' => 'https://tenant.example.test/w/01maemxaz9thh2c04vv0mak10b'], '/widget/juste-avis-review-button.js'),
        'multiple_elements',
    ],
    'wrong script host' => [
        justeAvisPluginConnectionSnippet(
            'juste-avis-testimonials',
            [
                'feed-url' => 'https://tenant.example.test/api/v1/widgets/01maemxaz9thh2c04vv0mak10b/testimonials',
                'widget-id' => '01maemxaz9thh2c04vv0mak10b',
            ],
            '/widget/juste-avis-testimonials.js',
            'https://evil.example',
        ),
        'wrong_script_host',
    ],
    'script over http when origin is https' => [
        justeAvisPluginConnectionSnippet(
            'juste-avis-testimonials',
            [
                'feed-url' => 'https://tenant.example.test/api/v1/widgets/01maemxaz9thh2c04vv0mak10b/testimonials',
                'widget-id' => '01maemxaz9thh2c04vv0mak10b',
            ],
            '/widget/juste-avis-testimonials.js',
            'http://justeavis.com',
        ),
        'wrong_script_host',
    ],
    'script path does not match the element' => [
        justeAvisPluginReviewsSnippet(
            '01maemxaz9thh2c04vv0mak10b',
            'https://tenant.example.test/api/v1/widgets/01maemxaz9thh2c04vv0mak10b/testimonials',
            '/widget/juste-avis-review-button.js',
        ),
        'invalid_script_path',
    ],
    'script with a port' => [
        justeAvisPluginConnectionSnippet(
            'juste-avis-testimonials',
            [
                'feed-url' => 'https://tenant.example.test/api/v1/widgets/01maemxaz9thh2c04vv0mak10b/testimonials',
                'widget-id' => '01maemxaz9thh2c04vv0mak10b',
            ],
            '/widget/juste-avis-testimonials.js',
            'https://justeavis.com:8443',
        ),
        'invalid_script_url',
    ],
    'script with user info' => [
        justeAvisPluginConnectionSnippet(
            'juste-avis-testimonials',
            [
                'feed-url' => 'https://tenant.example.test/api/v1/widgets/01maemxaz9thh2c04vv0mak10b/testimonials',
                'widget-id' => '01maemxaz9thh2c04vv0mak10b',
            ],
            '/widget/juste-avis-testimonials.js',
            'https://user@justeavis.com',
        ),
        'invalid_script_url',
    ],
    'feed over http' => [
        justeAvisPluginReviewsSnippet('01maemxaz9thh2c04vv0mak10b', 'http://tenant.example.test/api/v1/widgets/01maemxaz9thh2c04vv0mak10b/testimonials'),
        'invalid_feed_url',
    ],
    'feed with a port' => [
        justeAvisPluginReviewsSnippet('01maemxaz9thh2c04vv0mak10b', 'https://tenant.example.test:8443/api/v1/widgets/01maemxaz9thh2c04vv0mak10b/testimonials'),
        'invalid_feed_url',
    ],
    'feed with user info' => [
        justeAvisPluginReviewsSnippet('01maemxaz9thh2c04vv0mak10b', 'https://user:pass@tenant.example.test/api/v1/widgets/01maemxaz9thh2c04vv0mak10b/testimonials'),
        'invalid_feed_url',
    ],
    'feed with a query' => [
        justeAvisPluginReviewsSnippet('01maemxaz9thh2c04vv0mak10b', 'https://tenant.example.test/api/v1/widgets/01maemxaz9thh2c04vv0mak10b/testimonials?count=9'),
        'invalid_feed_url',
    ],
    'feed with an empty query marker' => [
        justeAvisPluginReviewsSnippet('01maemxaz9thh2c04vv0mak10b', 'https://tenant.example.test/api/v1/widgets/01maemxaz9thh2c04vv0mak10b/testimonials?'),
        'invalid_feed_url',
    ],
    'feed with a fragment' => [
        justeAvisPluginReviewsSnippet('01maemxaz9thh2c04vv0mak10b', 'https://tenant.example.test/api/v1/widgets/01maemxaz9thh2c04vv0mak10b/testimonials#top'),
        'invalid_feed_url',
    ],
    'feed with an extra path segment' => [
        justeAvisPluginReviewsSnippet('01maemxaz9thh2c04vv0mak10b', 'https://tenant.example.test/api/v1/widgets/01maemxaz9thh2c04vv0mak10b/testimonials/extra'),
        'invalid_feed_path',
    ],
    'feed with a trailing slash' => [
        justeAvisPluginReviewsSnippet('01maemxaz9thh2c04vv0mak10b', 'https://tenant.example.test/api/v1/widgets/01maemxaz9thh2c04vv0mak10b/testimonials/'),
        'invalid_feed_path',
    ],
    'mismatching widget IDs' => [
        justeAvisPluginReviewsSnippet('01ARZ3NDEKTSV4RRFFQ69G5FAW', 'https://tenant.example.test/api/v1/widgets/01maemxaz9thh2c04vv0mak10b/testimonials'),
        'widget_id_mismatch',
    ],
    'invalid widget ID in attribute' => [
        justeAvisPluginReviewsSnippet('not-a-ulid', 'https://tenant.example.test/api/v1/widgets/01maemxaz9thh2c04vv0mak10b/testimonials'),
        'invalid_widget_id',
    ],
    'invalid widget ID in feed path' => [
        justeAvisPluginReviewsSnippet('01maemxaz9thh2c04vv0mak10b', 'https://tenant.example.test/api/v1/widgets/short/testimonials'),
        'invalid_feed_path',
    ],
    'review button with extra path' => [
        justeAvisPluginButtonSnippet('https://tenant.example.test/w/01maemxaz9thh2c04vv0mak10b/extra'),
        'invalid_write_review_path',
    ],
    'review button with a query' => [
        justeAvisPluginButtonSnippet('https://tenant.example.test/w/01maemxaz9thh2c04vv0mak10b?ref=site'),
        'invalid_write_review_url',
    ],
    'review button over http' => [
        justeAvisPluginButtonSnippet('http://tenant.example.test/w/01maemxaz9thh2c04vv0mak10b'),
        'invalid_write_review_url',
    ],
    'duplicate feed attribute' => [
        justeAvisPluginConnectionSnippet(
            'juste-avis-testimonials',
            [
                'feed-url' => 'https://tenant.example.test/api/v1/widgets/01maemxaz9thh2c04vv0mak10b/testimonials',
                'feed-url ' => 'https://tenant.example.test/api/v1/widgets/01maemxaz9thh2c04vv0mak10b/testimonials',
            ],
            '/widget/juste-avis-testimonials.js',
        ),
        'invalid_attributes',
    ],
]);

it('ignores injected extra attributes on a pasted element and keeps only the validated connection', function (): void {
    $snippet = justeAvisPluginReviewsSnippet(
        '01maemxaz9thh2c04vv0mak10b',
        'https://tenant.example.test/api/v1/widgets/01maemxaz9thh2c04vv0mak10b/testimonials',
    );
    $snippet = str_replace('  widget-id=', "  onmouseover=\"alert(1)\"\n  widget-id=", $snippet);

    expect(juste_avis_parse_embed_snippet($snippet))->toBe([
        'ok' => true,
        'connection' => [
            'host' => 'tenant.example.test',
            'widget_id' => '01maemxaz9thh2c04vv0mak10b',
        ],
    ]);
});

it('rejects attribute injection in pasted URL values', function (string $feedUrl): void {
    $snippet = justeAvisPluginReviewsSnippet('01maemxaz9thh2c04vv0mak10b', $feedUrl);

    expect(juste_avis_parse_embed_snippet($snippet)['ok'])->toBeFalse();
})->with([
    'tag injection' => ['https://tenant.example.test/api/v1/widgets/01maemxaz9thh2c04vv0mak10b/testimonials"><script>alert(1)</script>'],
    'backslash' => ['https://tenant.example.test/api/v1/widgets/01maemxaz9thh2c04vv0mak10b/testimonials\\extra'],
]);

it('normalizes and rejects malformed stored connections', function (): void {
    $valid = [
        'host' => 'Tenant.Example.Test',
        'widget_id' => '01maemxaz9thh2c04vv0mak10b',
    ];

    expect(juste_avis_normalize_connection($valid))->toBe([
        'host' => 'tenant.example.test',
        'widget_id' => '01maemxaz9thh2c04vv0mak10b',
    ]);

    expect(juste_avis_normalize_connection(['host' => 'bad host', 'widget_id' => '01maemxaz9thh2c04vv0mak10b']))->toBeNull()
        ->and(juste_avis_normalize_connection(['host' => 'tenant.example.test', 'widget_id' => 'bad']))->toBeNull()
        ->and(juste_avis_normalize_connection([]))->toBeNull()
        ->and(juste_avis_normalize_connection('not-an-array'))->toBeNull()
        ->and(juste_avis_feed_url(['host' => 'bad host', 'widget_id' => '01maemxaz9thh2c04vv0mak10b']))->toBe('')
        ->and(juste_avis_write_review_url([]))->toBe('');
});
