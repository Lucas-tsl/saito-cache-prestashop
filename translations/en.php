<?php
/**
 * Textes anglais du module (format des traductions de modules PrestaShop :
 * clé = module, fichier d'origine et md5 du texte français).
 * tests/test-translations.php vérifie qu'il n'en manque aucun et donne la
 * ligne à ajouter pour chaque nouveau texte.
 */
global $_MODULE;
$_MODULE = [];

// saitocache
$_MODULE['<{saitocache}prestashop>saitocache_94210357121fc32a769cd1ac4ed00cd8'] = 'Saito Cache - page cache';
$_MODULE['<{saitocache}prestashop>saitocache_97e181ce861c1f3902db0b0b2f143e42'] = 'Saves catalog pages for visitors who are not logged in and have an empty cart, to greatly reduce server response time.';
$_MODULE['<{saitocache}prestashop>saitocache_d2564f635847b6f5550424a6da0aed91'] = 'The cache will be cleared and the module removed. Continue?';
$_MODULE['<{saitocache}prestashop>saitocache_e669ac5f104d74a67e48849463b25bed'] = 'Cache cleared.';
$_MODULE['<{saitocache}prestashop>saitocache_5992f2b349078af6752d899e9a675d35'] = 'Invalid mode.';
$_MODULE['<{saitocache}prestashop>saitocache_3440aa4436c4308e4f619a326e4856ab'] = 'The lifetime must be between 1 and 1440 minutes.';
$_MODULE['<{saitocache}prestashop>saitocache_742e3eee0988c13b623a9e33997e16c4'] = 'Settings saved, cache cleared.';
$_MODULE['<{saitocache}prestashop>saitocache_066a51dca72463379796270bbd033415'] = 'Settings';
$_MODULE['<{saitocache}prestashop>saitocache_650be61892bf690026089544abbd9d26'] = 'Mode';
$_MODULE['<{saitocache}prestashop>saitocache_2420b072676d13871d0afc391f4a20a4'] = 'Start with “Test”: only a browser with the test cookie uses the cache.';
$_MODULE['<{saitocache}prestashop>saitocache_6936b619b2c887b2f45d6841af37e096'] = 'Disabled';
$_MODULE['<{saitocache}prestashop>saitocache_b9c31df3de6f918b5589a797364cb304'] = 'Test (my browser only)';
$_MODULE['<{saitocache}prestashop>saitocache_752ddc08a91fb90d8f696796ced23d38'] = 'Active for all visitors';
$_MODULE['<{saitocache}prestashop>saitocache_fc2489b4b00e7ad20ed4f21bd7000e25'] = 'Page lifetime (minutes)';
$_MODULE['<{saitocache}prestashop>saitocache_33c2c33609be2fe6b1f750cfc6ae78d4'] = 'A page is regenerated after this delay at the latest (promotions starting or ending, back in stock…). 30 minutes recommended.';
$_MODULE['<{saitocache}prestashop>saitocache_a99076fef4a2846fde3f6b0c590896f6'] = 'Cached pages';
$_MODULE['<{saitocache}prestashop>saitocache_74fe31b598483c373e2921603105e05c'] = 'Home';
$_MODULE['<{saitocache}prestashop>saitocache_83f62264e331203b7b0b16be3a8667ca'] = 'Categories';
$_MODULE['<{saitocache}prestashop>saitocache_a00283093c242adadbc0727468fc94f0'] = 'Product pages';
$_MODULE['<{saitocache}prestashop>saitocache_678a4afeae96f3bd4ea574cef8527d9f'] = 'Content pages (CMS)';
$_MODULE['<{saitocache}prestashop>saitocache_aed88202e2432ee2a613f9120ef7486b'] = 'Save';
$_MODULE['<{saitocache}prestashop>saitocache_81a25ea6a6038f68ae76d9b54d5f0f68'] = 'Test (only browsers with the test cookie)';
$_MODULE['<{saitocache}prestashop>saitocache_d5ffc4f4be5812e67e75fe8f8c48a76e'] = 'Test mode enabled on this browser. In the shop, empty your cart and log out of your customer account to see the cache.';
$_MODULE['<{saitocache}prestashop>saitocache_8d32b75cacd7fbad39f97f1c759296e7'] = 'Test mode removed from this browser.';
$_MODULE['<{saitocache}prestashop>saitocache_fbe5ffb3e9518199a97808040127dfc2'] = 'Cache status';
$_MODULE['<{saitocache}prestashop>saitocache_fcae41c44dadf29c7ef8abe334cc1e3b'] = 'Mode:';
$_MODULE['<{saitocache}prestashop>saitocache_785694511cea702c6ee7366429f39616'] = 'Cached pages:';
$_MODULE['<{saitocache}prestashop>saitocache_c08df9bb5fb44242a6291b1eee5d09ad'] = 'MB';
$_MODULE['<{saitocache}prestashop>saitocache_b35ef0b3540a5906fced9578ea2cb9c8'] = 'Clear the cache';
$_MODULE['<{saitocache}prestashop>saitocache_4ebbdc3b5e3eb7819b6e1008aa3afe16'] = 'Enable test mode on this browser';
$_MODULE['<{saitocache}prestashop>saitocache_a2a9677eb056f5186499c5167454a9b4'] = 'Remove test mode from this browser';
$_MODULE['<{saitocache}prestashop>saitocache_55fac5ba0d47a4fd2272e0c7a95c3315'] = 'This browser:';
$_MODULE['<{saitocache}prestashop>saitocache_c6090b924a7a5ec620c177e51a53a134'] = 'test mode enabled';
$_MODULE['<{saitocache}prestashop>saitocache_72adbc24fb0056ed06b14049ebc80678'] = 'test mode not enabled';
$_MODULE['<{saitocache}prestashop>saitocache_46dc5ab6d24e7f15acc630a746dc016c'] = 'To check: open a page of the shop, then developer tools (F12) > Network > click the page > response headers. “X-Saito-Cache: MISS” = page generated then saved; “HIT” = page served from the cache; “BYPASS (reason)” = page not eligible, with the reason (visible only in test mode).';
$_MODULE['<{saitocache}prestashop>saitocache_c59805ad75f364075494dacc10830d04'] = 'The cache is never used for a visitor who is logged in or whose cart contains a product, nor for search, filters, cart, checkout and customer account. It is cleared automatically each time a product, a category, a price, a page or Creative Elements content is changed, and when a product goes out of stock. After changing shop settings or modules, click “Clear the cache”.';
