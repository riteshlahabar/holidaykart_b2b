<?php

namespace Modules\Admin\Support;

use DOMDocument;
use DOMElement;
use DOMNode;

/** Cleans editor HTML before it is saved, because public pages print it without escaping. */
final class HtmlCleaner
{
    private const TAGS = [
        'p', 'br', 'strong', 'b', 'em', 'i', 'u', 's', 'ul', 'ol', 'li', 'a', 'span', 'div', 'blockquote', 'hr',
        'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'table', 'thead', 'tbody', 'tr', 'th', 'td', 'code', 'pre', 'sub', 'sup',
    ];

    private const DROP_WITH_CONTENT = ['script', 'style', 'iframe', 'object', 'embed', 'template', 'noscript', 'svg', 'math'];

    private const ATTRIBUTES = ['href', 'title', 'target', 'rel', 'class', 'style', 'colspan', 'rowspan'];

    public function clean(?string $html): string
    {
        $html = trim((string) $html);

        if (! preg_match('/<[a-z!\/]/i', $html)) {
            return $html;
        }

        $document = new DOMDocument;
        $previous = libxml_use_internal_errors(true);
        $document->loadHTML('<?xml encoding="UTF-8"><div>'.$html.'</div>', LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $root = $document->getElementsByTagName('div')->item(0);
        $this->cleanChildren($root);

        $clean = '';
        foreach ($root->childNodes as $child) {
            $clean .= $document->saveHTML($child);
        }

        return trim($clean);
    }

    private function cleanChildren(DOMNode $parent): void
    {
        foreach (iterator_to_array($parent->childNodes) as $node) {
            if ($node->nodeType === XML_TEXT_NODE) {
                continue;
            }

            if (! $node instanceof DOMElement || in_array(strtolower($node->nodeName), self::DROP_WITH_CONTENT, true)) {
                $parent->removeChild($node);

                continue;
            }

            $this->cleanChildren($node);

            if (in_array(strtolower($node->nodeName), self::TAGS, true)) {
                $this->cleanAttributes($node);

                continue;
            }

            while ($node->firstChild) {
                $parent->insertBefore($node->firstChild, $node);
            }
            $parent->removeChild($node);
        }
    }

    private function cleanAttributes(DOMElement $element): void
    {
        foreach (iterator_to_array($element->attributes) as $attribute) {
            $name = strtolower($attribute->nodeName);

            if (! in_array($name, self::ATTRIBUTES, true) || ($name === 'href' && ! SafeLink::allows($attribute->nodeValue))) {
                $element->removeAttribute($attribute->nodeName);
            }
        }
    }
}
