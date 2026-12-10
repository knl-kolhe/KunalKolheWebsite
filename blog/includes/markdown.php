<?php
declare(strict_types=1);

/**
 * A deliberately small, safe Markdown subset.
 *
 * Raw HTML is escaped before any formatting is applied, so posts cannot
 * inject markup. Supported: headings, paragraphs, line
 * breaks, bold, italic, inline code, fenced code, links, blockquotes,
 * unordered lists, and ordered lists.
 */
function render_markdown(string $markdown): string
{
    $markdown = str_replace(["\r\n", "\r"], "\n", $markdown);
    $markdown = htmlspecialchars($markdown, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

    $blocks = [];
    $markdown = preg_replace_callback(
        '/^```[ \t]*([A-Za-z0-9_-]*)[ \t]*\n(.*?)^```[ \t]*$/ms',
        function (array $matches) use (&$blocks): string {
            $language = $matches[1] !== '' ? ' class="language-' . $matches[1] . '"' : '';
            $blocks[] = '<pre><code' . $language . '>' . rtrim($matches[2], "\n") . '</code></pre>';
            return "\n@@BLOCK" . (count($blocks) - 1) . "@@\n";
        },
        $markdown
    );

    $lines = explode("\n", (string) $markdown);
    $html = [];
    $paragraph = [];
    $quote = [];
    $listType = null;
    $listItems = [];

    $flushParagraph = function () use (&$paragraph, &$html): void {
        if ($paragraph === []) {
            return;
        }
        $html[] = '<p>' . render_inline(implode("\n", $paragraph)) . '</p>';
        $paragraph = [];
    };

    $flushQuote = function () use (&$quote, &$html): void {
        if ($quote === []) {
            return;
        }
        $html[] = '<blockquote>' . render_inline(implode("\n", $quote)) . '</blockquote>';
        $quote = [];
    };

    $flushList = function () use (&$listType, &$listItems, &$html): void {
        if ($listType === null) {
            return;
        }
        $tag = $listType === 'ol' ? 'ol' : 'ul';
        $items = '';
        foreach ($listItems as $item) {
            $items .= '<li>' . render_inline($item) . '</li>';
        }
        $html[] = '<' . $tag . '>' . $items . '</' . $tag . '>';
        $listType = null;
        $listItems = [];
    };

    $flushAll = function () use ($flushParagraph, $flushQuote, $flushList): void {
        $flushParagraph();
        $flushQuote();
        $flushList();
    };

    foreach ($lines as $line) {
        $trimmed = trim($line);

        if ($trimmed === '') {
            $flushAll();
            continue;
        }

        if (preg_match('/^@@BLOCK(\d+)@@$/', $trimmed, $matches)) {
            $flushAll();
            $html[] = $blocks[(int) $matches[1]] ?? '';
            continue;
        }

        if (preg_match('/^(#{1,6})\s+(.+)$/', $trimmed, $matches)) {
            $flushAll();
            $level = strlen($matches[1]);
            $html[] = '<h' . $level . '>' . render_inline($matches[2]) . '</h' . $level . '>';
            continue;
        }

        if (preg_match('/^(?:>|&gt;)\s?(.*)$/', $trimmed, $matches)) {
            $flushParagraph();
            $flushList();
            $quote[] = $matches[1];
            continue;
        }

        if (preg_match('/^[-*+]\s+(.+)$/', $trimmed, $matches)) {
            $flushParagraph();
            $flushQuote();
            if ($listType !== 'ul') {
                $flushList();
                $listType = 'ul';
            }
            $listItems[] = $matches[1];
            continue;
        }

        if (preg_match('/^\d+[.)]\s+(.+)$/', $trimmed, $matches)) {
            $flushParagraph();
            $flushQuote();
            if ($listType !== 'ol') {
                $flushList();
                $listType = 'ol';
            }
            $listItems[] = $matches[1];
            continue;
        }

        $flushList();
        $flushQuote();
        $paragraph[] = $trimmed;
    }

    $flushAll();

    return implode("\n", $html);
}

function render_inline(string $text): string
{
    $tokens = [];
    $storeToken = function (string $html) use (&$tokens): string {
        $tokens[] = $html;
        return "\x01T" . (count($tokens) - 1) . "\x01";
    };

    // Inline code is protected from all other formatting.
    $text = preg_replace_callback(
        '/`([^`\n]+)`/',
        fn(array $matches): string => $storeToken('<code>' . $matches[1] . '</code>'),
        $text
    );

    // Images: ![alt](url).
    $text = preg_replace_callback(
        '/!\[([^\]]*)\]\(([^)\s]+)\)/',
        function (array $matches) use ($storeToken): string {
            $src = safe_link_url($matches[2]);
            return $storeToken('<img src="' . $src . '" alt="' . $matches[1] . '" loading="lazy">');
        },
        (string) $text
    );

    // Links: [label](url). The label may contain emphasis.
    $text = preg_replace_callback(
        '/\[([^\]]+)\]\(([^)\s]+)\)/',
        function (array $matches) use ($storeToken): string {
            $label = render_emphasis($matches[1]);
            $url = safe_link_url($matches[2]);
            return $storeToken('<a href="' . $url . '" rel="noopener">' . $label . '</a>');
        },
        (string) $text
    );

    $text = render_emphasis((string) $text);

    foreach ($tokens as $index => $html) {
        $text = str_replace("\x01T" . $index . "\x01", $html, $text);
    }

    return nl2br($text, false);
}

function render_emphasis(string $text): string
{
    $text = preg_replace('/\*\*(.+?)\*\*/s', '<strong>$1</strong>', $text);
    $text = preg_replace('/__(.+?)__/s', '<strong>$1</strong>', $text);
    $text = preg_replace('/(?<!\*)\*(?!\*)(.+?)(?<!\*)\*(?!\*)/s', '<em>$1</em>', $text);
    $text = preg_replace('/(?<!_)_(?!_)(.+?)(?<!_)_(?!_)/s', '<em>$1</em>', $text);
    return (string) $text;
}

function safe_link_url(string $url): string
{
    $url = trim($url);
    if (preg_match('~^(https?://|mailto:|/|\./|\.\./|#)~i', $url)) {
        return $url;
    }
    return '#';
}
