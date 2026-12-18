<?php

define('SERVICE_NAME', 'help-request-service');
define('DB_NAME', getenv('NDIHMO_DB_REQUESTS') ?: 'ndihmo_requests');

const REQUEST_STATUSES = ['pending', 'approved', 'rejected', 'in_progress', 'fulfilled', 'closed'];
const REQUEST_URGENCIES = ['low', 'medium', 'high'];

// Ndryshimet e lejuara të statusit (nga => [tek]). "fulfilled" dhe "closed" janë përfundimtare.
const REQUEST_TRANSITIONS = [
    'pending'     => ['approved', 'rejected', 'closed'],
    'approved'    => ['in_progress', 'fulfilled', 'closed'],
    'in_progress' => ['approved', 'fulfilled', 'closed'],
    'rejected'    => ['pending', 'closed'],
    'fulfilled'   => [],
    'closed'      => [],
];

// Statuset që shihen publikisht dhe pranojnë donacione.
const PUBLIC_REQUEST_STATUSES = ['approved', 'in_progress'];

const MAX_PENDING_PER_USER = 5;
const DEFAULT_PER_PAGE = 9;
const MAX_PER_PAGE = 24;
