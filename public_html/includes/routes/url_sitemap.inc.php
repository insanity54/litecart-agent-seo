<?php

  class url_sitemap {

    function routes() {
      return [
        [
          'pattern' => '#^sitemap\.xml$#',
          'page' => 'feeds/sitemap.xml',
          'params' => '',
          'options' => [
            'redirect' => false,
          ],
        ],
      ];
    }
  }
