<?php

declare(strict_types=1);

if (! defined('ABSPATH')) {
    define('ABSPATH', dirname(__DIR__).'/');
}

if (! function_exists('esc_attr')) {
    function esc_attr($text)
    {
        return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8');
    }
}

require_once dirname(__DIR__).'/includes/attributes.php';
require_once dirname(__DIR__).'/includes/connection.php';
require_once dirname(__DIR__).'/includes/renderer.php';

function justeAvisPluginRendererConnection(): array
{
    return [
        'host' => 'tenant.example.test',
        'widget_id' => '01ARZ3NDEKTSV4RRFFQ69G5FAV',
    ];
}

function justeAvisPluginAllValidAttributes(string $element): array
{
    $attributes = [];

    foreach (juste_avis_attributes() as $name => $definition) {
        if (! in_array($element, $definition['elements'], true)) {
            continue;
        }

        $attributes[$name] = match ($definition['type']) {
            'enum' => $definition['values'][0],
            'integer' => $definition['min'],
            'boolean' => true,
            'color' => '#AABBCC',
            'text' => 'Read our reviews',
            default => 'unexpected',
        };
    }

    return $attributes;
}

it('renders both elements with only derived connection attributes by default', function (): void {
    $connection = justeAvisPluginRendererConnection();

    $reviews = juste_avis_build_widget_html('reviews', [], $connection);
    $button = juste_avis_build_widget_html('review-button', [], $connection);

    expect($reviews)->toBe('<juste-avis-testimonials feed-url="https://tenant.example.test/api/v1/widgets/01ARZ3NDEKTSV4RRFFQ69G5FAV/testimonials" widget-id="01ARZ3NDEKTSV4RRFFQ69G5FAV"></juste-avis-testimonials>')
        ->and($button)->toBe('<juste-avis-review-button write-review-url="https://tenant.example.test/w/01ARZ3NDEKTSV4RRFFQ69G5FAV"></juste-avis-review-button>');
});

it('renders nothing when there is no valid connection', function (mixed $connection): void {
    expect(juste_avis_build_widget_html('reviews', [], $connection))->toBe('')
        ->and(juste_avis_build_widget_html('review-button', ['label' => 'Leave a review'], $connection))->toBe('')
        ->and(juste_avis_build_widget_html('unknown-element', [], justeAvisPluginRendererConnection()))->toBe('');
})->with([
    'null' => [null],
    'empty array' => [[]],
    'malformed host' => [['host' => 'bad host', 'widget_id' => '01ARZ3NDEKTSV4RRFFQ69G5FAV']],
    'malformed widget ID' => [['host' => 'tenant.example.test', 'widget_id' => 'nope']],
]);

it('renders every defined attribute with valid values and leaves unset defaults absent', function (string $element, string $tag): void {
    $valid = justeAvisPluginAllValidAttributes($element);
    $html = juste_avis_build_widget_html($element, $valid, justeAvisPluginRendererConnection());

    expect($html)->toStartWith('<'.$tag.' ')
        ->and($html)->toEndWith('></'.$tag.'>');

    foreach (juste_avis_attributes() as $name => $definition) {
        if (! in_array($element, $definition['elements'], true)) {
            continue;
        }

        if ($definition['type'] === 'boolean') {
            expect($html)->toContain(' '.$name);

            continue;
        }

        $value = $definition['type'] === 'color' ? '#aabbcc' : (string) $valid[$name];
        expect($html)->toContain(' '.$name.'="'.esc_attr($value).'"');
    }

    $defaultHtml = juste_avis_build_widget_html($element, [], justeAvisPluginRendererConnection());
    foreach (juste_avis_attributes() as $name => $definition) {
        if (! in_array($element, $definition['elements'], true)) {
            continue;
        }

        expect($defaultHtml)->not->toContain(' '.$name.'=');
    }
})->with([
    'reviews' => ['reviews', 'juste-avis-testimonials'],
    'review-button' => ['review-button', 'juste-avis-review-button'],
]);

it('drops invalid enum, count, color, language and unknown attributes on render', function (): void {
    $connection = justeAvisPluginRendererConnection();
    $html = juste_avis_build_widget_html('reviews', [
        'count' => '13',
        'sort' => 'oldest',
        'layout' => 'grid',
        'lang' => 'xx',
        'light-theme' => 'blue',
        'dark-theme' => 'neon',
        'theme-mode' => 'system',
        'appearance' => 'sepia',
        'light-color-preset' => 'custom',
        'dark-color-preset' => 'custom',
        'light-surface' => '#fff',
        'light-text' => 'red',
        'auto-detect' => false,
        'unknown' => 'value',
        'onclick' => 'alert(1)',
        'feed-url' => 'https://evil.example/api/v1/widgets/01ARZ3NDEKTSV4RRFFQ69G5FAV/testimonials',
    ], $connection);

    expect($html)->not->toContain(' count=')
        ->and($html)->not->toContain(' sort=')
        ->and($html)->not->toContain(' layout=')
        ->and($html)->not->toContain(' lang=')
        ->and($html)->not->toContain(' light-theme=')
        ->and($html)->not->toContain(' dark-theme=')
        ->and($html)->not->toContain(' theme-mode=')
        ->and($html)->not->toContain(' appearance=')
        ->and($html)->not->toContain(' light-color-preset=')
        ->and($html)->not->toContain(' dark-color-preset=')
        ->and($html)->not->toContain(' light-surface=')
        ->and($html)->not->toContain(' light-text=')
        ->and($html)->not->toContain(' auto-detect')
        ->and($html)->not->toContain(' unknown=')
        ->and($html)->not->toContain(' onclick=')
        ->and($html)->not->toContain('evil.example')
        ->and($html)->toContain('feed-url="https://tenant.example.test/api/v1/widgets/01ARZ3NDEKTSV4RRFFQ69G5FAV/testimonials"');
});

it('accepts only integer counts between one and twelve', function (mixed $value, ?string $expected): void {
    $html = juste_avis_build_widget_html('reviews', ['count' => $value], justeAvisPluginRendererConnection());

    if ($expected === null) {
        expect($html)->not->toContain(' count=');
    } else {
        expect($html)->toContain(' count="'.$expected.'"');
    }
})->with([
    'one' => [1, '1'],
    'twelve' => ['12', '12'],
    'six' => [6, '6'],
    'zero' => [0, null],
    'thirteen' => [13, null],
    'leading zero' => ['03', null],
    'decimal' => ['3.5', null],
    'text' => ['three', null],
    'injection' => ['3" onmouseover="alert(1)', null],
    'array' => [[3], null],
]);

it('accepts only six-digit hex colors and drops invalid values', function (mixed $value, ?string $expected): void {
    $html = juste_avis_build_widget_html('reviews', ['light-surface' => $value], justeAvisPluginRendererConnection());

    if ($expected === null) {
        expect($html)->not->toContain(' light-surface=');
    } else {
        expect($html)->toContain(' light-surface="'.$expected.'"');
    }
})->with([
    'upper hex' => ['#A1B2C3', '#a1b2c3'],
    'trimmed hex' => ['  #0f0f0f  ', '#0f0f0f'],
    'short hex' => ['#fff', null],
    'named color' => ['red', null],
    'missing hash' => ['a1b2c3', null],
    'injection' => ['#a1b2c3" onmouseover="alert(1)', null],
    'alpha hex' => ['#a1b2c3ff', null],
]);

it('escapes text values and drops injection attempts in every value type', function (): void {
    $html = juste_avis_build_widget_html('review-button', [
        'label' => 'Leave" onmouseover="alert(1) <script>alert(1)</script>',
        'lang' => 'en" onmouseover="alert(1)',
        'light-theme' => 'classic" onmouseover="alert(1)',
        'dark-theme' => 'midnight" onmouseover="alert(1)',
        'theme-mode' => 'auto" onmouseover="alert(1)',
        'appearance' => 'light" onmouseover="alert(1)',
        'light-color-preset' => 'default" onmouseover="alert(1)',
        'dark-color-preset' => 'high_contrast" onmouseover="alert(1)',
        'light-cta' => '#ff6600" onmouseover="alert(1)',
        'dark-cta' => '#ff6600" onmouseover="alert(1)',
    ], justeAvisPluginRendererConnection());

    expect($html)->toContain('label="Leave&quot; onmouseover=&quot;alert(1) &lt;script&gt;alert(1)&lt;/script&gt;"')
        ->and($html)->not->toContain(' onmouseover="')
        ->and($html)->not->toContain('<script>')
        ->and($html)->not->toContain(' lang=')
        ->and($html)->not->toContain(' light-theme=')
        ->and($html)->not->toContain(' dark-theme=')
        ->and($html)->not->toContain(' theme-mode=')
        ->and($html)->not->toContain(' appearance=')
        ->and($html)->not->toContain(' light-color-preset=')
        ->and($html)->not->toContain(' dark-color-preset=')
        ->and($html)->not->toContain(' light-cta=')
        ->and($html)->not->toContain(' dark-cta=');
});

it('renders auto-detect only when enabled with a real boolean or shortcode-style value', function (mixed $value, bool $present): void {
    $html = juste_avis_build_widget_html('reviews', ['auto-detect' => $value], justeAvisPluginRendererConnection());

    expect(str_contains($html, ' auto-detect'))->toBe($present);
})->with([
    'true' => [true, true],
    'string one' => ['1', true],
    'shortcode empty value' => ['', true],
    'false' => [false, false],
    'zero' => [0, false],
    'null' => [null, false],
    'injection' => ['yes" onclick="alert(1)', false],
]);

it('escapes a text label containing angle brackets and quotes', function (): void {
    $html = juste_avis_build_widget_html('review-button', [
        'label' => '<b>"Leave" & \'review\'</b>',
    ], justeAvisPluginRendererConnection());

    expect($html)->toContain(' label="&lt;b&gt;&quot;Leave&quot; &amp; &#039;review&#039;&lt;/b&gt;"');
});
