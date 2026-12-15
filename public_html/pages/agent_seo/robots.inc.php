<?php
  include_once FS_DIR_APP . 'includes/modules/jobs/job_agent_seo.inc.php';

  list($module, $installed) = job_agent_seo::load_instance();
  $module->serve('robots', $installed);
