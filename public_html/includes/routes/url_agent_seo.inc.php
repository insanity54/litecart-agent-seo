<?php

  class url_agent_seo {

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
        [
          'pattern' => '#^robots\.txt$#',
          'page' => 'agent_seo/robots',
          'params' => '',
          'options' => [
            'redirect' => false,
          ],
        ],
        [
          'pattern' => '#^llms\.txt$#',
          'page' => 'agent_seo/llms',
          'params' => '',
          'options' => [
            'redirect' => false,
          ],
        ],
      ];
    }
  }
