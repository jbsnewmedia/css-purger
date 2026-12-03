<?php

namespace JBSNewMedia\CssPurger\Vendors;

use JBSNewMedia\CssPurger\CssPurger;

/**
 * Purger for Font Awesome (all.css / all.min.css after expanding, e.g. 7.x).
 *
 * Differences to the base purger:
 * - the license header and every @font-face block are kept unchanged
 *   (they only hold declarations, the base purger would empty them);
 * - selector lists are only split at commas outside of parentheses, so
 *   ":is(.fas, .fab)::before" stays one selector;
 * - a selector is kept when every class in it is in the list; classes inside
 *   :not(...) and attribute selectors do not count, :is(...)/:where(...)
 *   match when one of their alternatives matches;
 * - selectors without classes (:root, :host, keyframe steps) are kept, so
 *   the custom properties and the animations of kept classes stay intact.
 *
 * Add classes with a leading dot, e.g. addSelectors(['.fa-solid', '.fa-phone']).
 */
class FontAwesome extends CssPurger
{

    public function prepareContent():self
    {
        $css = $this->content;
        $prefix = '';

        if (preg_match('/^\s*@charset[^;]*;/', $css, $match) === 1) {
            $prefix .= trim($match[0])."\n";
            $css = substr($css, strlen($match[0]));
        }
        if (preg_match('#^\s*/\*!.*?\*/#s', $css, $match) === 1) {
            $prefix .= trim($match[0])."\n";
            $css = substr($css, strlen($match[0]));
        }
        $css = (string)preg_replace('#/\*.*?\*/#s', '', $css);

        $css = (string)preg_replace_callback('/^\s*@font-face\s*\{[^}]*\}\s*/m', function (array $match) use (&$prefix): string {
            $prefix .= trim((string)preg_replace('/\s*\n\s*/', ' ', trim($match[0])))."\n";

            return "\n";
        }, $css);

        $this->cssBlockPrefix = $prefix;
        // the base purger drops everything before the first "\n}\n"
        // and needs a line break after the last block
        $this->content = "\n}\n".trim((string)preg_replace("/\n{2,}/", "\n", $css))."\n";

        return $this;
    }

    protected function extractSelectors(string $key): array
    {
        return $this->splitSelectorList($this->cleanSelector($key));
    }

    protected function checkSelectorToRemove(string $selector):bool
    {
        $selector = trim($selector);
        if ($selector === '') {
            return false;
        }

        // :is(...) / :where(...): matched when one of the alternatives matches
        $matched = true;
        $selector = (string)preg_replace_callback('/:(?:is|where)\(((?:[^()]++|\((?1)\))*)\)/', function (array $match) use (&$matched): string {
            foreach ($this->splitSelectorList($match[1]) as $alternative) {
                if ($this->checkSelectorToRemove($alternative)) {
                    return '';
                }
            }
            $matched = false;

            return '';
        }, $selector);
        if (!$matched) {
            return false;
        }

        // classes in :not(...), other pseudo arguments and attributes do not count
        $selector = (string)preg_replace('/\((?:[^()]++|(?R))*\)/', '', $selector);
        $selector = (string)preg_replace('/\[[^\]]*\]/', '', $selector);

        preg_match_all('/\.(-?[A-Za-z_][A-Za-z0-9_-]*)/', $selector, $match);
        foreach ($match[1] as $class) {
            if (!$this->isClassInList($class)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Is the class (without dot) used? Override for other lookups, e.g. prefixes.
     */
    protected function isClassInList(string $class):bool
    {
        return isset($this->cssSelectors['.'.$class]);
    }

    /**
     * Splits a selector list at commas outside of parentheses.
     *
     * @return string[]
     */
    protected function splitSelectorList(string $list):array
    {
        $parts = [];
        $part = '';
        $depth = 0;
        $length = strlen($list);
        for ($i = 0; $i < $length; $i++) {
            $char = $list[$i];
            if ($char === '(') {
                $depth++;
            } elseif ($char === ')') {
                $depth--;
            } elseif ($char === ',' && $depth === 0) {
                $parts[] = trim($part);
                $part = '';
                continue;
            }
            $part .= $char;
        }
        $parts[] = trim($part);

        return $parts;
    }

}
