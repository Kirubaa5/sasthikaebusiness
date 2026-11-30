<?php

namespace App\Services;

use DOMDocument;
use DOMElement;
use DOMNode;

class RichTextSanitizer
{
    private const TAGS = ['p', 'br', 'strong', 'em', 'b', 'i', 'ul', 'ol', 'li', 'h2', 'h3', 'h4', 'blockquote', 'a'];

    public function sanitize(?string $html): string
    {
        if ($html === null || $html === '') {
            return '';
        }
        $document = new DOMDocument('1.0', 'UTF-8');
        $previous = libxml_use_internal_errors(true);
        try {
            $document->loadHTML('<?xml encoding="UTF-8"><html><body>'.$html.'</body></html>', LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
            $body = $document->getElementsByTagName('body')->item(0);
            return $body ? $this->children($body) : '';
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }
    }

    public function safeUrl(?string $url): bool
    {
        if (!$url || preg_match('/[\x00-\x20\x7f\\\\]/', $url)) {
            return false;
        }
        return (str_starts_with($url, '/') && !str_starts_with($url, '//'))
            || str_starts_with($url, '#')
            || (filter_var($url, FILTER_VALIDATE_URL) !== false && in_array(strtolower(parse_url($url, PHP_URL_SCHEME) ?? ''), ['http', 'https'], true));
    }

    private function children(DOMNode $parent): string
    {
        $output = '';
        foreach ($parent->childNodes as $node) {
            if ($node->nodeType === XML_TEXT_NODE) {
                $output .= htmlspecialchars($node->textContent, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
                continue;
            }
            if (!$node instanceof DOMElement) {
                continue;
            }
            $tag = strtolower($node->tagName);
            // Drop entire unknown subtrees, including foreign namespaces and executable content.
            if (!in_array($tag, self::TAGS, true)) {
                continue;
            }
            $attributes = '';
            if ($tag === 'a' && $this->safeUrl($node->getAttribute('href'))) {
                $attributes = ' href="'.htmlspecialchars($node->getAttribute('href'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8').'" rel="nofollow noopener noreferrer"';
            }
            $output .= '<'.$tag.$attributes.'>'.($tag === 'br' ? '' : $this->children($node).'</'.$tag.'>');
        }
        return $output;
    }
}
