<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Http\Resources\ParkingViolationResource;
use App\Models\ParkingViolation;
use App\Models\Violation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\DB;

class ParkingViolationController extends Controller
{
    public function index()
    {
        error_log("Fetching all parking violations");

        try {
            $page = request('page', 1); // Current page
            $cacheKey = "parking_violation_page_{$page}";

            $parkingViolations = Cache::remember($cacheKey, 10, function () {
                return ParkingViolation::with('violation')
                    ->orderBy(
                        Violation::select('date_identified')
                            ->whereColumn('violations.id', 'parking_violations.violation_id'),
                        'desc'
                    )
                    ->paginate(10);
            });

            $parkingViolations->getCollection()->transform(callback: function ($parkingViolation) {
                $data = $parkingViolation->toArray();
                $violation = $parkingViolation->violation->toArray();
                unset($data['violation']);
                return array_merge($data, [
                    'license_plate_number' => $violation['license_plate_number'],
                    'classification' => $violation['classification'],
                    'date_identified' => $violation['date_identified'],
                    'is_resolved' => $violation['is_resolved'],
                    'created_at' => $violation['created_at'],
                    'updated_at' => $violation['updated_at'],
                ]);
            });

            return response()->json([
                'success' => true,
                'message' => 'Parking violations fetched successfully',
                'data' => $parkingViolations,
            ], 200);
        } catch (\Exception $e) {
            error_log("Error in index: " . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Internal Server Error',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    public function store(Request $request)
    {
        error_log("Creating a parking violation " . json_encode($request->toArray()));

        $validator = Validator::make($request->all(), [
            'violation_id' => "required|string|exists:violations,id",
            'reported_by' => 'required|string|exists:admins,employee_id',
            'violator_classification' => 'required|string|in:student,alumni,visitor',
            'image_url_front' => 'required|string',
            'image_url_back' => 'required|string',
            'location_latitude' => 'required|numeric',
            'location_longitude' => 'required|numeric',
        ]);

        if ($validator->fails()) {
            error_log("Validation failed " . json_encode($validator->messages()->toArray()));

            return response()->json([
                'success' => false,
                'message' => "Validation failed",
                'error' => $validator->messages(),
            ], 422);
        }

        try {
            $parkingViolation = ParkingViolation::create([
                'violation_id' => $request->violation_id,
                'reported_by' => $request->reported_by,
                'violator_classification' => $request->violator_classification,
                'image_url_front' => $request->image_url_front,
                'image_url_back' => $request->image_url_back,
                'location_latitude' => $request->location_latitude,
                'location_longitude' => $request->location_longitude,
            ]);

            error_log("Parking violation created successfully " . json_encode($parkingViolation->toArray()));

            return response()->json([
                'success' => true,
                'message' => 'Parking violation created successfully',
                'data' => new ParkingViolationResource($parkingViolation),
            ], 200);
        } catch (\Exception $e) {
            error_log("Error creating a parking violation " . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => "Error creating a parking violation",
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    public function show(Request $request)
    {
        error_log("Fetching a parking violation " . json_encode($request->all()));

        $validator = Validator::make($request->all(), [
            'id' => 'required|string|exists:parking_violations,id',
        ]);

        if ($validator->fails()) {
            error_log("Validation errors: " . json_encode($validator->messages()->toArray()));
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'error' => $validator->messages(),
            ], 422);
        }

        $id = $request->input('id');
        $parkingViolation = ParkingViolation::with('violation')->find($id);

        if ($parkingViolation) {
            error_log("Parking violation found successfully " . json_encode($parkingViolation->toArray()));

            $data = $parkingViolation->toArray();
            if ($parkingViolation->violation) {
                $violation = $parkingViolation->violation->toArray();
                $data = array_merge($data, [
                    'license_plate_number' => $violation['license_plate_number'],
                    'classification' => $violation['classification'],
                    'date_identified' => $violation['date_identified'],
                    'is_resolved' => $violation['is_resolved'],
                    'violation_created_at' => $violation['created_at'],
                    'violation_updated_at' => $violation['updated_at'],
                ]);
                unset($data['violation']);
            }

            return response()->json([
                'success' => true,
                'message' => "Parking violation found successfully",
                'data' => $data,
            ], 200);
        } else {
            error_log("Parking violation not found " . json_encode($request->all()));

            return response()->json([
                'success' => false,
                'message' => 'Parking violation does not exist',
            ], 404);
        }
    }

    public function update(Request $request)
    {
        error_log("Updating a parking violation " . json_encode($request->toArray()));

        $validator = Validator::make($request->all(), [
            'id' => 'required|exists:parking_violations,id',
        ]);

        if($validator->fails()){
            error_log("Validation failed " . json_encode($validator->messages()->toArray()));

            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'error' => $validator->messages(),
            ], 422);
        }

        $id = $request->input('id');
        $parkingViolation = ParkingViolation::find($id);

        if ($parkingViolation) {
            error_log("Updating a parking violation ");

            $requestValidator = Validator::make($request->all(), [
                'violator_classification' => 'sometimes|required|string|in:student,alumni,visitor',
                'is_resolved' => 'sometimes|required|boolean',
            ]);

            if ($requestValidator->fails()) {
                error_log("Validation failed " . json_encode($requestValidator->messages()->toArray()));

                return response()->json([
                    'success' => false,
                    'message' => "Validation failed",
                    'error' => $requestValidator->messages(),
                ], 422);
            }

            try {
                $violation = Violation::find($parkingViolation->violation_id);
                if ($violation) {
                    $violation->update($request->only([
                        'is_resolved',
                    ]));
                }

                $parkingViolation->update($request->only([
                    'violator_classification',
                ]));

                error_log("Parking violation updated successfully " . json_encode($parkingViolation->toArray()));

                return response()->json([
                    'success' => true,
                    'message' => 'Parking violation updated successfully',
                    'data' => new ParkingViolationResource($parkingViolation),
                ], 200);
            } catch (\Exception $e) {
                error_log("Error updating a parking violation " . $e->getMessage());

                return response()->json([
                    'success' => false,
                    'message' => "Error updating a parking violation",
                    'error' => $e->getMessage(),
                ], 500);
            }
        } else {
            error_log("Parking violation not found " . $id);

            return response()->json([
                'success' => false,
                'message' => "Parking violation does not exist",
            ], 404);
        }
    }

    public function destroy(Request $request)
    {
        error_log("Deleting a parking violation " . json_encode($request->toArray()));
        $id = $request->input('id');
        $parkingViolation = ParkingViolation::find($id);

        if ($parkingViolation) {
            $violationId = $parkingViolation->violation_id;
            $parkingViolation->delete();

            $remainingViolation = Violation::where('id', $violationId)->first();

            if ($remainingViolation) {
                error_log('Deleting the violation ' . json_encode($remainingViolation->toArray()));

                $remainingViolation->delete();

                error_log("Parent violation deleted " . json_encode($remainingViolation->toArray()));
            }

            error_log("Parking violation deleted successfully " . $id);

            return response()->json([
                'success' => true,
                'message' => "Parking violation deleted successfully",
            ], 200);
        } else {
            error_log("Parking violation not found " . $id);

            return response()->json([
                'success' => false,
                'message' => 'Parking violation does not exist',
            ], 404);
        }
    }

    public function getViolationsByUser(Request $request)
    {
        error_log("Fetching violations reported by a user");

        $validator = Validator::make($request->all(), [
            'employee_id' => 'required|string',
        ]);

        if ($validator->fails()) {
            error_log("Validation errors: " . json_encode($validator->messages()->toArray()));
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'error' => $validator->messages(),
            ], 422);
        }

        $employee_id = $request->input('employee_id');

        try {
            $userExists = DB::table('admins')
                ->where('employee_id', $employee_id)
                ->exists();

            if (!$userExists) {
                return response()->json([
                    'success' => false,
                    'message' => 'User does not exist',
                ], 404);
            }
            $cacheKey = "parking_violations_{$employee_id}";
            $parkingViolations = Cache::remember($cacheKey, 10, function () use ($employee_id) {
                return ParkingViolation::with('violation')
                    ->join('violations', 'violations.id', '=', 'parking_violations.violation_id')
                    ->where('reported_by', $employee_id)
                    ->orderBy('violations.date_identified', 'desc')
                    ->get()
                    ->map(function ($parkingViolation) {
                        $data = $parkingViolation->toArray();
                        if ($parkingViolation->violation) {
                            $violation = $parkingViolation->violation->toArray();
                            $data = array_merge($data, [
                                'license_plate_number' => $violation['license_plate_number'],
                                'classification' => $violation['classification'],
                                'date_identified' => $violation['date_identified'],
                                'is_resolved' => $violation['is_resolved'],
                                'violation_created_at' => $violation['created_at'],
                                'violation_updated_at' => $violation['updated_at'],
                            ]);
                            unset($data['violation']);
                        }
                        return $data;
                    });
            });
            
            
            return response()->json([
                'success' => true,
                'data' => $parkingViolations,
            ], 200);
        } catch (\Exception $e) {
            error_log("Error fetching parking violations for user: $employee_id, " . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Error fetching parking violations',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    public function getViolationsByLicensePlate(Request $request)
    {
        error_log("Fetching violations by license plate number");
    
        $license_plate_number = $request->input('license_plate_number');
    
        $validator = Validator::make($request->all(), [
            'license_plate_number' => 'required|string',
        ]);
    
        if ($validator->fails()) {
            error_log("Validation errors: " . json_encode($validator->messages()->toArray()));
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'error' => $validator->messages(),
            ], 422);
        }
    
        try {
            // Query with select to only get the necessary columns
            $parkingViolations = ParkingViolation::join('violations', 'parking_violations.violation_id', '=', 'violations.id')
            ->where('violations.license_plate_number', 'ILIKE', '%' . $license_plate_number . '%')
            ->orderBy('violations.date_identified', 'desc')
            ->select('parking_violations.*', 'violations.license_plate_number', 'violations.classification', 'violations.date_identified', 'violations.is_resolved', 'violations.created_at', 'violations.updated_at')
            ->paginate(10);
    
            // Flatten the results
            $flattenedResults = $parkingViolations->map(function ($parkingViolation) {
                // Flatten data by merging violation fields into the parkingViolation object
                $violation = $parkingViolation->violation ? $parkingViolation->violation->toArray() : [];
                $data = $parkingViolation->toArray();
                
                // Merge violation data into parking violation data
                return array_merge($data, $violation);
            });
    
            // Return results with pagination metadata separately
            return response()->json([
                'success' => true,
                'message' => $parkingViolations->isNotEmpty() ? "Parking violations found" : "No violations found",
                'data' => $flattenedResults,  // Flattened data
                'pagination' => [
                    'total' => $parkingViolations->total(),
                    'per_page' => $parkingViolations->perPage(),
                    'current_page' => $parkingViolations->currentPage(),
                    'last_page' => $parkingViolations->lastPage(),
                    'next_page_url' => $parkingViolations->nextPageUrl(),
                    'prev_page_url' => $parkingViolations->previousPageUrl(),
                ]
            ], 200);
        } catch (\Exception $e) {
            error_log("Error fetching parking violations for license plate: $license_plate_number, " . $e->getMessage());
    
            return response()->json([
                'success' => false,
                'message' => 'Error fetching parking violations',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
    
}
