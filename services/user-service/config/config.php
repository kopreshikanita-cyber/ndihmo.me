<?php

define('SERVICE_NAME', 'user-service');
define('DB_NAME', getenv('NDIHMO_DB_USERS') ?: 'ndihmo_users');

const USER_ROLES = ['requester', 'donor', 'admin'];
const VERIFICATION_REVIEW_STATUSES = ['approved', 'rejected'];
