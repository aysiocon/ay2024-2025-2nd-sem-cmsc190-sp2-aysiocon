<?php

namespace App\Http\Controllers;

use App\Events\ViolationLogAdded;
use App\Http\Controllers\Controller;
use App\Http\Resources\IncidentViolationResource;
use App\Http\Resources\ParkingViolationResource;
use App\Http\Resources\ViolationResource;
use App\Models\IncidentViolation;
use App\Models\ParkingViolation;
use App\Models\Vehicle;
use App\Models\Violation;
use Illuminate\Support\Facades\Validator;
use Illuminate\Http\Request;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class ViolationController extends Controller
{
    public function index()
    {
        error_log("Fetching all violations");

        $violations = Violation::get();

        if ($violations->count() > 0) {
            error_log("Violations found: " . $violations->count());

            return response()->json([
                'success' => true,
                'message' => 'Violations fetched successfully',
                'data' => ($violations),
            ], 200);
        } else {
            error_log("No violations found!");

            return response()->json([
                'success' => false,
                'message' => 'No violations found',
            ], 200);
        }
    }

    public function store(Request $request)
    {
        error_log("Creating a violation");
    
        $validator = Validator::make($request->all(), [
            'license_plate_number' => 'required|string|max:255',
            'classification' => [
                'required',
                'string',
                'in:parking,not yielding to stop sign,illegal turning,stopping on pedestrian lane',
            ],
            'snapshot' => 'required_if:classification,not yielding to stop sign,illegal turning,stopping on pedestrian lane|string',
            'location' => 'required_if:classification,not yielding to stop sign,illegal turning,stopping on pedestrian lane|string|in:main gate,raymundo,pili drive',
            'reported_by' => 'required_if:classification,parking|exists:admins,employee_id',
            'violator_classification' => 'required_if:classification,parking|in:student,alumni,visitor',
            'image_url_front' => 'required_if:classification,parking|string',
            'image_url_back' => 'required_if:classification,parking|string',
            'location_latitude' => 'required_if:classification,parking|numeric',
            'location_longitude' => 'required_if:classification,parking|numeric',
            'date_identified' => 'required_if:classification,parking',
        ]);
    
        if ($validator->fails()) {
            error_log("Validation errors: " . json_encode($validator->messages()->toArray()));
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->messages(),
            ], 422);
        }
    
        $license_plate_number = $request->input('license_plate_number');
        $vehicle = Vehicle::where('license_plate_number', $license_plate_number)->first();
    
        if (!$vehicle) {
            error_log("Vehicle does not exist, creating a new vehicle");
    
            try {
                $vehicle = Vehicle::create([
                    'license_plate_number' => $license_plate_number,
                ]);
    
                error_log("Vehicle created successfully: " . json_encode($vehicle->toArray()));
            } catch (\Exception $e) {
                error_log("Error creating vehicle: " . $e->getMessage());
                return response()->json([
                    'success' => false,
                    'message' => 'Error creating vehicle',
                    'error' => $e->getMessage(),
                ], 500);
            }
        }
    
        try {
            $classification = $request->input('classification');
    
            if ($classification === 'parking') {
                $violation = Violation::create([
                    'license_plate_number' => $request->license_plate_number,
                    'classification' => $request->classification,
                    'is_resolved' => false,
                    'date_identified' => Carbon::parse($request->date_identified),
                ]);
            } else {
                $violation = Violation::create([
                    'license_plate_number' => $request->license_plate_number,
                    'classification' => $request->classification,
                    'is_resolved' => false,
                    'date_identified' => now(),
                ]);
            }
    
            error_log("Violation created: " . json_encode($violation->toArray()));
    
            if (in_array($classification, ['not yielding to stop sign', 'illegal turning', 'stopping on pedestrian lane'])) {
                $incidentViolation = IncidentViolation::create([
                    'violation_id' => $violation->id,
                    'snapshot' => $request->snapshot,
                    'location' => $request->location,
                ]);
                error_log("Incident violation created: " . json_encode($incidentViolation->toArray()));
    
                try {
                    ViolationLogAdded::dispatch($violation);
                    error_log('ViolationLogAdded event dispatched');
                } catch (\Throwable $e) {
                    error_log('Error dispatching event: ' . $e->getMessage());
                }
    
                return response()->json([
                    'success' => true,
                    'message' => 'Violation created successfully',
                    'data' => new ViolationResource($violation),
                    'violation' => new IncidentViolationResource($incidentViolation),
                ], 200);
            } elseif ($classification === 'parking') {
                $parkingViolation = ParkingViolation::create([
                    'violation_id' => $violation->id,
                    'reported_by' => $request->reported_by,
                    'violator_classification' => $request->violator_classification,
                    'image_url_front' => $request->image_url_front,
                    'image_url_back' => $request->image_url_back,
                    'location_latitude' => $request->location_latitude,
                    'location_longitude' => $request->location_longitude,
                ]);
                error_log("Parking violation created: " . json_encode($parkingViolation->toArray()));
    
                try {
                    ViolationLogAdded::dispatch($violation);
                    error_log('ViolationLogAdded event dispatched');
                } catch (\Throwable $e) {
                    error_log('Error dispatching event: ' . $e->getMessage());
                }
    
                return response()->json([
                    'success' => true,
                    'message' => 'Violation created successfully',
                    'data' => new ViolationResource($violation),
                    'violation' => new ParkingViolationResource($parkingViolation),
                ], 200);
            }
        } catch (\Exception $e) {
            error_log('Error creating violation: ' . $e->getMessage());
    
            return response()->json([
                'success' => false,
                'message' => 'Error creating violation',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
    

    public function show($id)
    {
        error_log('Fetching a violation: ' . $id);

        $violation = Violation::find($id);

        if ($violation) {
            error_log('Violation found successfully: ' . json_encode($violation->toArray()));

            return response()->json([
                'success' => true,
                'message' => 'Violation found successfully',
                'data' => new ViolationResource($violation),
            ], 200);
        } else {
            error_log('Violation not found');
            return response()->json([
                'success' => false,
                'message' => "Violation does not exist",
            ], 404);
        }
    }

    public function update(Request $request, $id)
    {
        error_log('Updating a violation: ' . $id);

        $violation = Violation::find($id);

        if ($violation) {
            $validator = Validator::make($request->all(), [
                'classification' => 'sometimes|required',
                'date_identified' => 'sometimes|required',
            ]);

            if ($validator->fails()) {
                error_log('Validation errors: ' . json_encode($validator->messages()->toArray()));

                return response()->json([
                    'success' => false,
                    'message' => 'Validation failed',
                    'errors' => $validator->messages(),
                ], 422);
            }

            try {
                $violation->update($request->only([
                    'classification',
                    'date_identified',
                ]));

                error_log("Violation updated: " . json_encode($violation->toArray()));

                return response()->json([
                    'success' => true,
                    'message' => 'Violation updated successfully',
                    'data' => new ViolationResource($violation),
                ], 200);
            } catch (\Exception $e) {
                error_log("Error updating violation: " . $e->getMessage());
                return response()->json([
                    'success' => false,
                    'message' => 'Error updating violation',
                    'error' => $e->getMessage(),
                ], 500);
            }
        } else {
            error_log("Violation does not exist: " . $id);

            return response()->json([
                'success' => false,
                'message' => "Violation does not exist",
            ], 404);
        }
    }

    public function destroy($id)
    {
        error_log("Deleting a violation: " . $id);

        $violation = Violation::find($id);

        if ($violation) {
            $violation->delete();
            error_log("Violation deleted: " . $id);

            return response()->json([
                'success' => true,
                'message' => "Violation deleted successfully",
            ], 200);
        } else {
            error_log("Violation does not exist: " . $id);

            return response()->json([
                'success' => false,
                'message' => 'Violation does not exist',
            ], 404);
        }
    }

    public function getViolationNumPerClassification(Request $request)
{
    error_log('fetching number of violation per classification ' . json_encode($request->toArray()));

    try {
        $validator = Validator::make($request->all(), [
            'start_date' => 'required|date',
            'end_date' => 'nullable|date',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation errors: ' . $validator->messages(),
            ], 422);
        }

        $startDate = Carbon::parse($request->input('start_date'))->startOfDay();
        // If end_date is null, default to now()
        $endDate = $request->input('end_date') 
            ? Carbon::parse($request->input('end_date'))->endOfDay() 
            : Carbon::now()->endOfDay();

        $cacheKey = "violation_classification_{$startDate->format('Y-m-d')}_{$endDate->format('Y-m-d')}";

        $counts = Cache::remember($cacheKey, 10, function () use ($startDate, $endDate) {
            return Violation::select('classification', DB::raw('COUNT(*) as count'))
                ->whereBetween('date_identified', [$startDate, $endDate])
                ->groupBy('classification')
                ->pluck('count', 'classification');
        });

        error_log('violation classification counts ' . json_encode($counts->toArray()));

        return response()->json([
            'success' => true,
            'data' => [
                'parking' => $counts['parking'] ?? 0,
                'not yielding to stop sign' => $counts['not yielding to stop sign'] ?? 0,
                'illegal turning' => $counts['illegal turning'] ?? 0,
                'stopping on pedestrian lane' => $counts['stopping on pedestrian lane'] ?? 0,
            ]
        ], 200);

    } catch (\Exception $e) {
        return response()->json([
            'success' => false,
            'message' => $e->getMessage(),
        ], 500);
    }
}


    public function getViolationLogs() {
        error_log("Fetching all violation logs");
        try {
            $violations = Violation::orderBy('date_identified', 'desc')->paginate(10);
            if($violations->count() > 0){
                return response()->json([
                    'success' => true,
                    'data' => $violations,
                ], 200);
            } else {
                error_log("No violations found ");
                return response()->json([
                    'success' => true,
                    'data' => [],
                ], 200);
            }
        } catch (\Exception $e){
            error_log("Error fetching violation logs " . json_encode($e->getMessage()));
            return response()->json([
                'success' => false,
                'message' => 'Error fetching violation logs ' . $e->getMessage(), 
            ], 500);
        }
    }

    public function searchByLicensePlate(Request $request){
        error_log("Searching for violation logs " . json_encode($request->toArray()));
        try {
            $validator = Validator::make($request->all(), [
                'query' => 'required|string'
            ]);

            if($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validation errors: ' . $validator->messages(),
                ], 422);
            }
            
            $query = $request->input('query');
            $violations = Violation::where('license_plate_number', 'ILIKE', '%' . $query . "%")
                ->orderBy('date_identified', 'desc')
                ->paginate(10);
            return response()->json([
                'success' => true,
                'data' => $violations,
            ], 200);

        } catch (\Exception $e){
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    public function filterByTypeAndResolved(Request $request){
        error_log("Filtering violation logs " . json_encode($request->toArray()));
        
        try {
            
            $validator = Validator::make($request->all(), [
                'type' => 'nullable|array',
                'type.*' => 'string',
                'is_resolved' => 'nullable|boolean'
            ]);

            if($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validation errors: ' . $validator->messages(),
                ], 422);
            }
            
            $type = $request->input('type');
            $is_resolved = $request->input('is_resolved');
            $query = Violation::query();
            if (!empty($type)) {
                $query->whereIn('classification', $type);
            }
            if(!is_null($is_resolved)){
                $query = $query->where('is_resolved', $is_resolved);
            }


            $violations = $query->orderBy('date_identified', 'desc')
            ->paginate(10);

            return response()->json([
                'success' => true,
                'data' => $violations,
            ], 200);

        } catch (\Exception $e){
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    public function filterByDate(Request $request)
    {
        error_log('Fetching violations by date');

        try {
            $validator = Validator::make($request->all(), [
                'start_date' => 'required|date',
                'end_date' => 'nullable|date',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validation errors: ' . $validator->messages(),
                ], 422);
            }

            $startDate = Carbon::parse($request->input('start_date'))->startOfDay();
            $endDate = Carbon::parse($request->input('end_date'))->endOfDay();


            $violations = Violation::with('incident_violation')
                        ->whereBetween('date_identified', [$startDate, $endDate])
                        ->orderBy('date_identified', 'desc')
                        ->paginate(10);

            error_log('vehicle movements by date ' . json_encode($violations->toArray()));

            return response()->json([
                'success' => true,
                "data" =>$violations,
            ], 200);
        } catch (\Exception $e) {
            error_log('Error fetching violations by date: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Error fetching violations by date',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    public function getTop10Violatiors(Request $request){
        error_log("fetching top 10 violators");

        try {
            
            $validator = Validator::make($request->all(), [
            'start_date' => 'required|date',
            'end_date' => 'nullable|date',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validation errors: ' . $validator->messages(),
                ], 422);
            }

            $startDate = Carbon::parse($request->input('start_date'))->startOfDay();
            $endDate = $request->filled('end_date')
            ? Carbon::parse($request->input('end_date'))->endOfDay()
            : Carbon::now()->endOfDay();

            $data = Violation::select('violations.license_plate_number', DB::raw('COUNT(violations.license_plate_number) as top'))
                            ->whereBetween('date_identified', [$startDate, $endDate])
                            ->groupBy('license_plate_number')
                            ->orderByDesc('top')
                            ->limit(10)
                            ->get();

            return response()->json([
                'success' => true,
                'data' => $data,
            ], 200);
        } catch (\Exception $e){
            error_log("Error fetching top 10: " . json_encode($e->getMessage()));

            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }

    }

    public function getFrequentTimeViolation(Request $request){
        error_log("fetching the frequent time when violation occurs");

        try {
        
            $validator = Validator::make($request->all(), [
                'start_date' => 'required|date',
                'end_date' => 'nullable|date',
                ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validation errors: ' . $validator->messages(),
                ], 422);
            }

            $startDate = Carbon::parse($request->input('start_date'))->startOfDay();
            $endDate = $request->filled('end_date')
            ? Carbon::parse($request->input('end_date'))->endOfDay()
            : Carbon::now()->endOfDay();

            $data = Violation::selectRaw("TO_CHAR(date_identified, 'HH24:MI') as time, COUNT(*) as count")
                                ->whereBetween('date_identified', [$startDate, $endDate])
                                ->groupBy('time')
                                ->orderBy('time', 'asc')
                                ->get();

            return response()->json([
                'success' => true,
                'data' => $data,
            ], 200);

        } catch (\Exception $e){
            error_log("Error fetching frequent time when violation occurs " . json_encode($e->getMessage()));

            return response()->json([
                'success' => false,
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    public function getViolationsByLicensePlate(Request $request){
        error_log("fetching violations by license plate");

        try {

            $validator = Validator::make($request->all(), [
                'license_plate_number' => 'required|string'
            ]);

            if ($validator->fails()){
                return response()->json([
                    'success' => false,
                    'error' => $validator->messages(),
                ], 422);
            }

            $license_plate_number = $request->input('license_plate_number');
            $vehicle = Vehicle::where('license_plate_number', $license_plate_number)->first();

            if($vehicle) {
                $violations = Violation::where('license_plate_number', '=', $license_plate_number)
                    ->orderBy('date_identified', 'desc')
                    ->paginate(5);
                return response()->json([
                    'success' => true,
                    'data' => $violations,
                ], 200);

            } else {
                return response()->json([
                    'success' => false,
                    'error' => "Vehicle does not exists with license plate: " . $license_plate_number
                ], 422);
            }

        } catch(\Exception $e){
            error_log("Error: " . json_encode($e->getMessage()));
            return response()->json([
                'success' => false,
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    public function getNumViolationByLicensePlate(Request $request)
    {
        error_log('fetching num violation by lpr');
    
        try {
    
            $validator = Validator::make($request->all(), [
                'license_plate_number' => 'required|string',
            ]);
    
            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'error' => $validator->messages(),
                ], 422);
            }
    
            $license_plate_number = $request->input('license_plate_number');
            $vehicle = Vehicle::where('license_plate_number', $license_plate_number)->first();
    
            if ($vehicle) {
                $violations = Violation::where('license_plate_number', '=', $license_plate_number)
                    ->select('classification', DB::raw('COUNT(*) as count'))
                    ->groupBy('classification')
                    ->pluck('count', 'classification');
    
                $total = $violations->sum();
    
                return response()->json([
                    'success' => true,
                    'data' => [
                        'parking' => $violations['parking'] ?? 0,
                        'not yielding to stop sign' => $violations['not yielding to stop sign'] ?? 0,
                        'illegal turning' => $violations['illegal turning'] ?? 0,
                        'stopping on pedestrian lane' => $violations['stopping on pedestrian lane'] ?? 0,
                        'total' => $total,
                    ]
                ], 200);
    
            } else {
                return response()->json([
                    'success' => false,
                    'error' => 'Vehicle does not exist with license plate: ' . $license_plate_number,
                ], 422);
            }
    
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => $e->getMessage(),
            ], 500);
        }
    }
    
}