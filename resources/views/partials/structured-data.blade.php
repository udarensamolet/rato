@php
    /**
     * JSON-LD for search engines and answer engines.
     *
     * $schemas is assembled by the layout: the site-wide graphs plus whatever
     * the current page passed in. Null entries are dropped, so a block that had
     * insufficient data simply does not appear.
     */
    $blocks = collect($schemas ?? [])->filter()->values();

    // UNESCAPED_UNICODE keeps Bulgarian readable rather than боя;
    // UNESCAPED_SLASHES avoids https:\/\/ in every URL.
    // HEX_TAG escapes < and > so admin-entered text containing "</script>"
    // cannot break out of this block. Still valid JSON either way.
    $flags = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG;
@endphp

@foreach ($blocks as $block)
    <script type="application/ld+json">{!! json_encode($block, $flags) !!}</script>
@endforeach
