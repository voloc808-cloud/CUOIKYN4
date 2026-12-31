<?php

/** @var \Laravel\Lumen\Routing\Router $router */

/*
|--------------------------------------------------------------------------
| Application Routes
|--------------------------------------------------------------------------
|
| Here is where you can register all of the routes for an application.
| It is a breeze. Simply tell Lumen the URIs it should respond to
| and give it the Closure to call when that URI is requested.
|
*/

$router->get('/health', 'HealthController');

$router->group(['prefix' => 'api/v1', 'middleware' => ['jwt']], function () use ($router): void {
    $router->get('/prescriptions', ['middleware' => 'role:DOCTOR,PHARMACIST', 'uses' => 'PrescriptionController@index']);
    $router->get('/prescriptions/{id:[0-9]+}', ['middleware' => 'role:DOCTOR,PHARMACIST', 'uses' => 'PrescriptionController@show']);
    $router->post('/prescriptions', ['middleware' => 'role:DOCTOR', 'uses' => 'PrescriptionController@store']);
    $router->post('/prescriptions/{id:[0-9]+}/approve', ['middleware' => 'role:PHARMACIST', 'uses' => 'PrescriptionController@approve']);
    $router->post('/prescriptions/{id:[0-9]+}/reject', ['middleware' => 'role:PHARMACIST', 'uses' => 'PrescriptionController@reject']);
    $router->post('/prescriptions/{id:[0-9]+}/payment', ['middleware' => 'role:PHARMACIST', 'uses' => 'PaymentController@store']);
    $router->post('/prescriptions/{id:[0-9]+}/payment/confirm', ['middleware' => 'role:PHARMACIST', 'uses' => 'PaymentController@confirm']);
});

$router->group(['prefix' => 'internal/v1/receptions', 'middleware' => ['jwt', 'internal']], function () use ($router): void {
    $router->get('/', ['middleware' => 'role:MEDICAL_STAFF,DOCTOR', 'uses' => 'ReceptionController@index']);
    $router->get('/{id:[0-9]+}', ['middleware' => 'role:MEDICAL_STAFF,DOCTOR', 'uses' => 'ReceptionController@show']);
    $router->post('/', ['middleware' => 'role:MEDICAL_STAFF', 'uses' => 'ReceptionController@store']);
    $router->get('/patient-lookup', ['middleware' => 'role:MEDICAL_STAFF', 'uses' => 'ReceptionController@lookupPatient']);
    $router->patch('/{id:[0-9]+}/cancel', ['middleware' => 'role:MEDICAL_STAFF', 'uses' => 'ReceptionController@cancel']);
    $router->patch('/{id:[0-9]+}/correct-citizen-id', ['middleware' => 'role:MEDICAL_STAFF', 'uses' => 'ReceptionController@correctCitizenId']);
    $router->post('/{id:[0-9]+}/start', ['middleware' => 'role:DOCTOR', 'uses' => 'ReceptionController@start']);
    $router->post('/{id:[0-9]+}/complete-without-prescription', ['middleware' => 'role:DOCTOR', 'uses' => 'ReceptionController@completeWithoutPrescription']);
});

$router->group(['prefix' => 'internal/v1', 'middleware' => ['jwt', 'internal']], function () use ($router): void {
    $router->get('/patients/{patientId:[0-9]+}/history', ['middleware' => 'role:DOCTOR', 'uses' => 'PatientHistoryController@show']);
});

$router->group(['prefix' => 'internal/v1', 'middleware' => ['jwt', 'internal']], function () use ($router): void {
    $router->get('/prescriptions/{id:[0-9]+}/receipt', ['middleware' => 'role:MEDICAL_STAFF,PHARMACIST', 'uses' => 'PaymentController@receipt']);
    $router->get('/reports/prescriptions', 'ReportDataController@prescriptions');
});
