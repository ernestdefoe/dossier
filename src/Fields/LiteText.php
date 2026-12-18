<?php

namespace ErnestDefoe\Dossier\Fields;

use Illuminate\Contracts\Cache\Repository as Cache;
use s9e\TextFormatter\Configurator;
use s9e\TextFormatter\Parser;
use s9e\TextFormatter\Renderer;

/**
 * Light Markdown for long-text fields, through s9e TextFormatter (the library
 * core's formatter is built on), with only bold, italic, links and lists:
 * everything else (HTML, images, headings, code) stays plain text. Links
 * must be http(s) and open with rel="nofollow ugc noopener". The parser and
 * renderer are built once and kept in the cache.
 */
class LiteText
{
    private const CACHE_KEY = 'ernestdefoe-dossier.lite-text.v1';

    private const TAGS = ['EM', 'STRONG', 'URL', 'LIST', 'LI'];

    /** @var array{parser: Parser, renderer: Renderer}|null */
    private ?array $formatter = null;

    public function __construct(protected Cache $cache)
    {
    }

    public function render(string $text): string
    {
        $formatter = $this->formatter ??= $this->cache->rememberForever(self::CACHE_KEY, fn () => $this->build());

        return $formatter['renderer']->render($formatter['parser']->parse($text));
    }

    /** @return array{parser: Parser, renderer: Renderer} */
    private function build(): array
    {
        $configurator = new Configurator();
        // Loading a plugin is reading it (the configurator builds it on first use).
        $configurator->plugins->load('Litedown');
        $configurator->plugins->load('Autolink');

        foreach (array_keys(iterator_to_array($configurator->tags)) as $name) {
            if (! in_array($name, self::TAGS, true)) {
                unset($configurator->tags[$name]);
            }
        }

        $configurator->tags['URL']->template = '<a href="{@url}" rel="nofollow ugc noopener" target="_blank"><xsl:apply-templates/></a>';
        $configurator->rootRules->enableAutoLineBreaks();
        $built = $configurator->finalize();

        return ['parser' => $built['parser'], 'renderer' => $built['renderer']];
    }
}
