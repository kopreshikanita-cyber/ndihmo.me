<?php

define('SERVICE_NAME', 'distribution-service');
define('DB_NAME', getenv('NDIHMO_DB_DISTRIBUTION') ?: 'ndihmo_distribution');

const DISTRIBUTION_STATUSES = ['planned', 'in_transit', 'delivered', 'failed'];
