<?php

return [
    /*
     * Content Security Policy. Scripts may only come from this site; the
     * Google Fonts stylesheet and font files are the only outside sources.
     * Charts and colour swatches use inline style attributes, so styles allow them.
     */
    'csp' => [
        "default-src 'self'",
        "script-src 'self'",
        "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com",
        "font-src 'self' https://fonts.gstatic.com",
        "img-src 'self' data:",
        "connect-src 'self'",
        "object-src 'none'",
        "base-uri 'self'",
        "form-action 'self'",
        "frame-ancestors 'none'",
    ],
];
