<?php

define('BASE_PATH', realpath(__DIR__ . '/..'));
define('APP_PATH', BASE_PATH . '/app');
define('PUBLIC_PATH', __DIR__);
define('STORAGE_PATH', BASE_PATH . '/storage');

require_once APP_PATH . '/bootstrap.php';

// Ensure database & seeded demo data are ready
App\Core\Database::get();

$router = new App\Core\Router();

// Public routes
$router->get('/', 'PublicController@index');
$router->get('/verify', 'PublicController@verify');
$router->get('/verify/{code}', 'PublicController@verify');
$router->get('/certificate/download/{code}', 'PublicController@download');

// Authentication routes
$router->get('/login', 'AuthController@loginForm');
$router->post('/login', 'AuthController@login');
$router->post('/logout', 'AuthController@logout');
$router->get('/forgot-password', 'AuthController@forgotForm');
$router->post('/forgot-password', 'AuthController@sendReset');
$router->get('/reset-password', 'AuthController@resetForm');
$router->post('/reset-password', 'AuthController@resetPassword');

// Admin Dashboard & Password
$router->get('/admin', 'DashboardController@index');
$router->get('/admin/password', 'AuthController@passwordForm');
$router->post('/admin/password', 'AuthController@updatePassword');
$router->post('/admin/account-email', 'AuthController@updateRecoveryEmail');

// Admin Global Settings
$router->get('/admin/settings', 'SettingsController@index');
$router->post('/admin/settings', 'SettingsController@save');
$router->post('/admin/settings/test-mail', 'SettingsController@testMail');

// Admin Programs CRUD & Live PDF Preview
$router->get('/admin/programs', 'ProgramController@index');
$router->get('/admin/programs/create', 'ProgramController@create');
$router->get('/admin/programs/{id}/edit', 'ProgramController@edit');
$router->post('/admin/programs/save', 'ProgramController@save');
$router->post('/admin/programs/{id}/delete', 'ProgramController@delete');
$router->get('/admin/programs/{id}/preview-pdf', 'ProgramController@previewPdf');

// Reusable Saved Custom Templates
$router->post('/admin/templates/save', 'ProgramController@saveCustomTemplate');
$router->post('/admin/templates/{id}/delete', 'ProgramController@deleteCustomTemplate');

// Admin Participants Management & CSV Import/Export
$router->get('/admin/programs/{id}/participants', 'ParticipantController@index');
$router->post('/admin/programs/{id}/participants/store', 'ParticipantController@store');
$router->post('/admin/programs/{id}/participants/{pid}/update', 'ParticipantController@update');
$router->post('/admin/programs/{id}/participants/{pid}/delete', 'ParticipantController@delete');
$router->post('/admin/programs/{id}/participants/import', 'ParticipantController@import');
$router->get('/admin/programs/{id}/participants/sample-csv', 'ParticipantController@sampleCsv');
$router->get('/admin/programs/{id}/participants/export', 'ParticipantController@export');

// Admin Certificates Distribution Studio
$router->get('/admin/programs/{id}/certificates', 'CertificateController@index');
$router->post('/admin/programs/{id}/certificates/approve/{pid}', 'CertificateController@approve');
$router->post('/admin/programs/{id}/certificates/revoke/{pid}', 'CertificateController@revoke');
$router->post('/admin/programs/{id}/certificates/approve-all', 'CertificateController@approveAll');
$router->post('/admin/programs/{id}/certificates/update-info/{pid}', 'CertificateController@updateInfo');
$router->get('/admin/programs/{id}/certificates/download/{pid}', 'CertificateController@download');
$router->get('/admin/programs/{id}/certificates/download-zip', 'CertificateController@downloadZip');
$router->post('/admin/programs/{id}/certificates/send-mail/{pid}', 'CertificateController@sendMail');

$router->dispatch($_SERVER['REQUEST_METHOD'] ?? 'GET', $_SERVER['REQUEST_URI'] ?? '/');
