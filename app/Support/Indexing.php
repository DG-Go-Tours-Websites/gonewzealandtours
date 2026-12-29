<?php

namespace App\Support;

/**
 * Search engines may index only the real site. Every other address (the Hostinger staging link, local testing, a new domain
 * before launch) is "noindex" from the first request, without anyone having to remember a setting.
 *  - SITE_NOINDEX=true in .env forces noindex everywhere (e.g. while the live domain is being switched over)
 *  - SITE_NOINDEX=false in .env forces indexing everywhere
 *  - not set: indexing only on the hosts in config('nz.production_hosts')
 */
class Indexing
{
    public static function off(): bool
    {
        $force = config('nz.noindex');
        if ($force !== null) {
            return (bool) $force;
        }
        $host = strtolower(preg_replace('~^www\.~', '', request()->getHost()));

        return ! in_array($host, config('nz.production_hosts', []), true);
    }
}
