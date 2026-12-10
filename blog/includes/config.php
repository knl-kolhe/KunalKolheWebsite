<?php
declare(strict_types=1);

/*
 * Blog configuration.
 *
 * BLOG_BASE is the URL path to this folder, without a trailing slash.
 * If you move the blog, update BLOG_BASE here.
 */
const BLOG_TITLE = 'Kunal Kolhe — Blog';
const BLOG_TAGLINE = 'Notes on software, data, and the things I am learning.';
const SITE_NAME = 'Kunal Kolhe';
const BLOG_BASE = '/blog';

// Contact form: where messages are delivered and what the email appears from.
const CONTACT_EMAIL = 'knl.kolhe@gmail.com';
const CONTACT_FROM = 'no-reply@kunalkolhe.com';
const CONTACT_FROM_NAME = 'Kunal Kolhe Blog';
const CONTACT_MAX_PER_WINDOW = 3;
const CONTACT_WINDOW_MINUTES = 10;

// Admin login throttling.
const LOGIN_MAX_ATTEMPTS = 5;
const LOGIN_WINDOW_MINUTES = 15;

// Set to true while developing locally to see error details.
const BLOG_DEBUG = false;

date_default_timezone_set('Asia/Kolkata');
