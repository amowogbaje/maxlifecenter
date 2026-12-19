<?php

namespace App\Helpers;

class EditorJsParser
{
    /** Inline tags Editor.js itself can produce. Everything else is stripped. */
    private const INLINE_TAGS = '<b><strong><i><em><u><a><br><code><mark><s><sub><sup>';

    /**
     * Convert an Editor.js document into HTML.
     *
     * Output is plain semantic HTML (no CSS classes, so the frontend's
     * typography styles apply) and user text is sanitised: it is rendered with
     * dangerouslySetInnerHTML on the frontend.
     */
    public static function parse(array $body): string
    {
        if (empty($body['blocks'])) {
            return '';
        }

        $html = '';

        foreach ($body['blocks'] as $block) {
            $type = $block['type'] ?? null;
            $data = $block['data'] ?? [];

            switch ($type) {
                case 'header':
                    $level = min(6, max(1, (int) ($data['level'] ?? 2)));
                    $html .= "<h{$level}>" . self::inline($data['text'] ?? '') . "</h{$level}>";
                    break;

                case 'paragraph':
                    $html .= '<p>' . self::inline($data['text'] ?? '') . '</p>';
                    break;

                case 'quote':
                    $caption = self::inline($data['caption'] ?? '');
                    $html .= '<blockquote><p>' . self::inline($data['text'] ?? '') . '</p>'
                        . ($caption !== '' ? "<footer>{$caption}</footer>" : '')
                        . '</blockquote>';
                    break;

                case 'list':
                    $tag = ($data['style'] ?? 'unordered') === 'ordered' ? 'ol' : 'ul';
                    $html .= "<{$tag}>";
                    foreach (self::flattenListItems($data['items'] ?? []) as $item) {
                        $html .= '<li>' . self::inline($item) . '</li>';
                    }
                    $html .= "</{$tag}>";
                    break;

                case 'checklist':
                    $html .= '<ul style="list-style:none;padding-left:0">';
                    foreach ($data['items'] ?? [] as $item) {
                        $checked = ! empty($item['checked']) ? ' checked' : '';
                        $html .= "<li><input type=\"checkbox\" disabled{$checked}> "
                            . self::inline($item['text'] ?? '') . '</li>';
                    }
                    $html .= '</ul>';
                    break;

                case 'delimiter':
                    $html .= '<hr>';
                    break;

                case 'image':
                    $url = self::safeUrl($data['file']['url'] ?? '');
                    if ($url !== '') {
                        $caption = (string) ($data['caption'] ?? '');
                        $alt = e(strip_tags($caption));
                        $html .= '<figure><img src="' . e($url) . '" alt="' . $alt . '" loading="lazy">';
                        if ($caption !== '') {
                            $html .= '<figcaption>' . self::inline($caption) . '</figcaption>';
                        }
                        $html .= '</figure>';
                    }
                    break;

                default:
                    // unsupported block types are ignored
                    break;
            }
        }

        return $html;
    }

    /**
     * List items are plain strings in @editorjs/list v1 and
     * {content, items: []} objects in v2. Return a flat array of strings.
     */
    public static function flattenListItems(array $items): array
    {
        $flat = [];

        foreach ($items as $item) {
            if (is_string($item)) {
                $flat[] = $item;
            } elseif (is_array($item)) {
                $flat[] = (string) ($item['content'] ?? '');
                if (! empty($item['items']) && is_array($item['items'])) {
                    $flat = array_merge($flat, self::flattenListItems($item['items']));
                }
            }
        }

        return $flat;
    }

    private static function inline(?string $text): string
    {
        $clean = strip_tags((string) $text, self::INLINE_TAGS);

        // Drop event handlers / javascript: URLs that survive in allowed tags.
        $clean = preg_replace('/\son\w+\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $clean);
        $clean = preg_replace('/href\s*=\s*(["\']?)\s*javascript:[^"\'>\s]*\1/i', 'href="#"', $clean);

        return $clean;
    }

    private static function safeUrl(string $url): string
    {
        $url = trim($url);

        return preg_match('#^(https?:)?//#i', $url) || str_starts_with($url, '/') ? $url : '';
    }
}
