<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\FaceEncodingController;
use App\Http\Controllers\IncidentViolationController;
use App\Http\Controllers\LogController;
use App\Http\Controllers\ParkingViolationController;
use App\Http\Controllers\StudentController;
use App\Http\Controllers\VehicleController;
use App\Http\Controllers\VehicleMovementController;
use App\Http\Controllers\ViolationController;
use Illuminate\Support\Facades\Route;

use App\Http\Middleware\VerifyAPIKey;
use Illuminate\Http\Request;

Route::middleware([VerifyAPIKey::class, 'throttle:60,1'])->group(function () {
  
    Route::apiResource('vehicles', VehicleController::class)->except(['show']);
    Route::apiResource('violations', ViolationController::class)->except(['show']);
    Route::apiResource('students', StudentController::class)->except(['show', 'update']);
    Route::apiResource('incident_violations', IncidentViolationController::class)->except(['show', 'update']);
    Route::apiResource('parking_violations', ParkingViolationController::class)->except(['show', 'update', 'destroy']);
    Route::apiResource('admins', AdminController::class)->except(['show', 'update', 'destroy']);
    Route::apiResource('face_encodings', FaceEncodingController::class)->except(['show']);
    Route::apiResource('logs', LogController::class)->except(['show']);
    Route::apiResource('vehicle_movements', VehicleMovementController::class)->except(['show']);
    
    // PARKING VIOLATIONS
    Route::post('parking_violations/show', [ParkingViolationController::class, 'show']);
    Route::patch('parking_violations/update', [ParkingViolationController::class, 'update']);
    Route::post('parking_violations/destroy', [ParkingViolationController::class, 'destroy']);
    Route::post('parking_violations/user', [ParkingViolationController::class, 'getViolationsByUser']);
    Route::post('parking_violations/license_plate', [ParkingViolationController::class, 'getViolationsByLicensePlate']);
    
    
    // INCIDENT VIOLATIONS
    Route::post('incident_violations/show', [IncidentViolationController::class, 'show']);
    Route::get('incident_violations/count_by_location', [IncidentViolationController::class, 'getCountByLocation']);
    Route::patch('incident_violations/update', [IncidentViolationController::class, 'update']);
    
    // ADMINS
    Route::post('admins/show', [AdminController::class, 'show']);
    Route::patch('admins/update', [AdminController::class, 'update']);
    Route::delete('admins/destroy', [AdminController::class, 'destroy']);
    Route::post('admins/reporter', [AdminController::class, 'getReporter']);
    Route::post('admins/by_email', [AdminController::class, 'getAdminByEmail']);
    Route::get('admins/parking', [AdminController::class, 'getParkingAdmins']);
    Route::get('admins/face_encoding', [AdminController::class, 'getFaceEncodingAdmins']);
    
    // STUDENT
    Route::post('students/show', [StudentController::class, 'show']);
    Route::patch('students/update', [StudentController::class, 'update']);
    
    // FACE ENCODING
    Route::post('face_encodings/show', [FaceEncodingController::class, 'show']);
    Route::post('face_encodings/recognize', [FaceEncodingController::class, 'compareFace']);

    // LOGS
    Route::post('logs/history', [LogController::class, 'getLogsByStudent']);
    Route::get('logs/recent', [LogController::class, 'getRecentLogs']);

    // VEHICLE MOVEMENT
    Route::post('vehicle_movements/show', [VehicleMovementController::class, 'show']);
    Route::post('vehicle_movements/search', [VehicleMovementController::class, 'searchByLicensePlate']);
    Route::post('vehicle_movements/num_by_date', [VehicleMovementController::class, 'getLogsByDate']);
    Route::post('vehicle_movements/filter', [VehicleMovementController::class, 'filterByVehicleLogs']);
    Route::post('vehicle_movements/num_by_vehicle_class', [VehicleMovementController::class, 'getNumByVehicleClass']);
    Route::post('vehicle_movements/num_by_sticker', [VehicleMovementController::class, 'getNumWithUPSticker']);
    Route::post('vehicle_movements/top10', [VehicleMovementController::class, 'getTop10']);
    Route::post('vehicle_movements/filter_by_date', [VehicleMovementController::class, 'filterByDate']);
    Route::post('vehicle_movements/vehicle', [VehicleMovementController::class, 'getVehicleLogsByLicensePlate']);

    // VIOLATION
    Route::post('violations/num_per_classification', [ViolationController::class, 'getViolationNumPerClassification']);
    Route::get('violations/logs', [ViolationController::class, 'getViolationLogs']);
    Route::post('violations/search', [ViolationController::class, 'searchByLicensePlate']);
    Route::post('violations/filter_type_is_resolved', [ViolationController::class, 'filterByTypeAndResolved']);
    Route::post('violations/filter_by_date', [ViolationController::class, 'filterByDate']);
    Route::post('violations/top10_violators', [ViolationController::class, 'getTop10Violatiors']);
    Route::post('violations/frequent_time', [ViolationController::class, 'getFrequentTimeViolation']);
    Route::post('violations/vehicle', [ViolationController::class, 'getViolationsByLicensePlate']);
    Route::post('violations/num_by_vehicle', [ViolationController::class, 'getNumViolationByLicensePlate']);
    
    // VEHICLE
    Route::post('vehicles/show', [VehicleController::class, 'show']);


});    


Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::post('/register', [AuthController::class, 'register']);
Route::middleware('auth:sanctum')->post('/logout', [AuthController::class, 'diffLogout']);


