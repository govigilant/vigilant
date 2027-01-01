<?php

return [
    /*
     * Reverse proxies whose X-Forwarded-* headers are trusted, as a comma separated list of IP addresses or CIDR ranges.
     *
     * The default covers the private network ranges, where a proxy in front of Vigilant usually lives, such as nginx
     * on the Docker host. A client that connects from a public address cannot choose its own IP with these headers.
     * Set TRUSTED_PROXIES to your proxy's address when it connects from a public address, or "*" to trust any caller
     * when Vigilant cannot be reached except through the proxy.
     */
    'proxies' => env('TRUSTED_PROXIES') ?: '127.0.0.0/8,10.0.0.0/8,172.16.0.0/12,192.168.0.0/16,169.254.0.0/16,100.64.0.0/10,::1/128,fc00::/7,fe80::/10',
];
