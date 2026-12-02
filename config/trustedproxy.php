<?php

return [

    /*
    | Proxies whose X-Forwarded-* headers are trusted (comma-separated IPs/CIDRs,
    | or "*" to trust the immediate caller). Defaults to private network ranges
    | so in-cluster ingress/sidecar proxies are trusted but clients on the
    | internet can't spoof their IP address, host or scheme.
    */
    'proxies' => env(
        'TRUSTED_PROXIES',
        '127.0.0.1,::1,10.0.0.0/8,172.16.0.0/12,192.168.0.0/16,100.64.0.0/10,fc00::/7'
    ),

];
