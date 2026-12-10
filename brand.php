<?php
/**
 * The single place the brand lives.
 *
 * Change the three strings below and the whole app follows: page titles, the
 * sidebar, the footer, the generated PDF and the seeded project codes. Nothing
 * else in this project hard-codes the name.
 */
function brand(): array
{
    static $brand = null;
    if ($brand === null) {
        $brand = [
            'name'      => 'Nexora',
            'full_name' => 'Nexora Systems',
            'tagline'   => 'IT infrastructure and cybersecurity delivery',
            'currency'  => 'EGP',
            'repo_url'  => 'https://github.com/ahmednassermansour/nexora', // filled in once the repository exists
            'site_url'  => 'https://ahmedismailclinicdemo.42web.io/nexora/', // filled in once the demo is deployed
        ];
    }
    return $brand;
}

function brand_name(): string { return brand()['name']; }
