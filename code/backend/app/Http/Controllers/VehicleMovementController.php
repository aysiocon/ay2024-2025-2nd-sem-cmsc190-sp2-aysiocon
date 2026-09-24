<?php

namespace App\Http\Controllers;

use App\Events\VehicleLogAdded;
use App\Jobs\ProcessNewVehicleLog;
use App\Models\Vehicle;
use App\Models\VehicleMovement;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class VehicleMovementController extends Controller
{
    //

    public function index(){
        error_log("Fetching all vehicle movements");
        
        try {

            $vehicleMovements = VehicleMovement::with('vehicle')
                    ->orderBy('created_at', 'desc')
                    ->paginate(10);
                
            if($vehicleMovements->count() > 0){                
                return response()->json([
                    'success' => true,
                    'data' => $vehicleMovements,
                ], 200);
            } else {
                error_log("No vehicle movements found ");

                return response()->json([
                    'success' => true,
                    'vehicle_logs' => [],
                ], 200);
            }
        } catch (\Exception $e){
            error_log("Error fetching vehicle movements " . json_encode($e->getMessage()));

            return response()->json([
                'success' => false,
                'message' => 'Error fetching vehicle movement ' . $e->getMessage(), 
            ], 500);
        }
    }

    public function store(Request $request)
    {
        try {
            error_log("Adding a vehicle movement " . json_encode($request->toArray()));

            // Validate all required fields at once
            $validator = Validator::make($request->all(), [
                'license_plate_number' => 'required|string|max:255',
                'vehicle_color' => 'required|string|max:255',
                'vehicle_class' => 'required|string|max:255|in:Sedan,MPVSUV,Hatchback,Jeepney,Van,Ebike',
                'vehicle_make_model' => 'required|string|max:255|in:Ford,Honda,Hyundai,Isuzu,Mitsubishi,Nissan,Suzuki,Toyota,Kia,No Brand',
                'with_UP_sticker' => 'required|boolean',
                'timestamp' => 'required|date',
            ]);

            if ($validator->fails()) {
                error_log('Validation errors: ' . json_encode($validator->messages()->toArray()));
                return response()->json([
                    'success' => false,
                    'message' => "Validation errors",
                    'errors' => $validator->messages(),
                ], 422);
            }

            // Ensure the vehicle exists or create it
            $vehicle = Vehicle::firstOrCreate(
                ['license_plate_number' => $request->license_plate_number],
                [
                    'vehicle_color' => $request->vehicle_color,
                    'vehicle_class' => $request->vehicle_class,
                    'vehicle_make_model' => $request->vehicle_make_model,
                    'with_UP_sticker' => $request->with_UP_sticker,
                ]
            );

            $vehicleMovement = VehicleMovement::create([
                'license_plate_number' => $vehicle->license_plate_number,
                'timestamp' => Carbon::parse($request->timestamp),
            ]);

            error_log("Vehicle movement created successfully broadcasting");

            // Dispatch the event
            VehicleLogAdded::dispatch($vehicleMovement);
            ProcessNewVehicleLog::dispatch($vehicleMovement);

            return response()->json([
                'success' => true,
                'vehicle_movement' => $vehicleMovement,
            ], 200);
        } catch (\Throwable $e) {
            error_log('Exception in VehicleMovementController@store: ' . $e->getMessage() . "\n" . $e->getTraceAsString());
            return response()->json([
                'success' => false,
                'message' => 'Exception: ' . $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ], 500);
        }
    }

    public function show(Request $request){
        error_log("Fetching a vehicle movement " . json_encode($request->toArray()));

        try{

            $validator = Validator::make($request->all(),[
                'id' => 'required|exists:vehicle_movements,id',
            ]);

            if($validator->fails()){
                error_log("Validator error: " . json_encode($validator->messages()->toArray()));

                return response()->json([
                    'success' => false,
                    'message' => 'Validator errors: ' . $validator->messages(),
                ], 422);
            }
            $id = $request->input('id');
            $vehicleMovement = VehicleMovement::with('vehicle')->find($id);

            if (!$vehicleMovement) {
                error_log("Vehicle movement not found " . json_encode($id));
                
                return response()->json([
                    'success' => false,
                ], 404);

            }
            $data = $vehicleMovement->toArray();
            $vehicle = $vehicleMovement->vehicle->toArray();
            unset($data['vehicle']);
            $data = array_merge($data, [
                'vehicle_color' => $vehicle['vehicle_color'],
                'vehicle_class' => $vehicle['vehicle_class'],
                'vehicle_make_model' => $vehicle['vehicle_make_model'],
                'with_UP_sticker' => $vehicle['with_UP_sticker'],
            ]);

            return response()->json([
                'success' => true,
                'data' => $data
            ], 200);



        } catch (\Exception $e) {
            error_log('Error fetching a vehicle movement ' . json_encode($e->getMessage()));

            return response()->json([
                'success' => false,
                'message' => 'Error fetching a vehicle movement ' . $e->getMessage(),
            ], 500);
        }
    }

    public function searchByLicensePlate(Request $request)
    {
        error_log('searching for vehicle movements');

        $validator = Validator::make($request->all(), [
            'query' => 'required|string',
        ]);

        if($validator->fails()){
            return response()->json([
                'success' => false,
                'message' => 'Validation fails ' . $validator->messages(),
            ], 422);
        }
        $query = $request->input('query');  // The search term input

        // Perform a fuzzy search using LIKE and include the related vehicle model
        $results = VehicleMovement::with('vehicle')  // Assuming there's a relationship named 'vehicle'
            ->where('license_plate_number', 'ILIKE', '%' . $query . '%')
            ->orderBy('created_at', 'desc')
            ->paginate(10);

   

        // Return results as a JSON response
        return response()->json([
            'success' => true,
            'data' => $results, // Includes pagination metadata
        ]);
    }


public function getLogsByDate(Request $request)
{
    error_log("fetching logs by date" . json_encode($request->toArray()));

    try {
        $validator = Validator::make($request->all(), [
            'start_date' => 'required|date',
            'end_date' => 'nullable|date',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed: ' . $validator->messages(),
            ], 422);
        }

        $startDate = Carbon::parse($request->input('start_date'))->startOfDay();
        $endDate = Carbon::parse($request->input('end_date'))->endOfDay() ?? $startDate->endOfDay();

        $cacheKey = "logs_by_date_{$startDate->format('Y-m-d')}_{$endDate->format('Y-m-d')}";

        $logs = Cache::remember($cacheKey, 10, function () use ($startDate, $endDate) {
            return VehicleMovement::join('vehicles', 'vehicle_movements.license_plate_number', '=', 'vehicles.license_plate_number')
                ->selectRaw('TO_CHAR(vehicle_movements.timestamp, \'HH24:MI\') as time, "vehicles"."with_UP_sticker", COUNT(*) as count')
                ->whereBetween('vehicle_movements.timestamp', [
                    date('Y-m-d 00:00:00', strtotime($startDate)),
                    date('Y-m-d 23:59:59', strtotime($endDate))
                ])
                ->whereRaw('EXTRACT(HOUR FROM vehicle_movements.timestamp) BETWEEN 7 AND 20')
                ->whereRaw('"vehicles"."with_UP_sticker" IS NOT NULL')
                ->groupByRaw('TO_CHAR(vehicle_movements.timestamp, \'HH24:MI\'), "vehicles"."with_UP_sticker"')
                ->orderByRaw('TO_CHAR(vehicle_movements.timestamp, \'HH24:MI\')')
                ->get();
        });

        return response()->json([
            'success' => true,
            'data' => $logs,
        ], 200);
    } catch (\Exception $e) {
        return response()->json([
            'success' => false,
            'message' => $e->getMessage(),
        ], 500);
    }
}

    public function filterByVehicleLogs(Request $request)
    {
        error_log('Filtering by vehicle class, make model, and UP sticker');

        // Validate the request
        $validator = Validator::make($request->all(), [
            'vehicle_class' => 'nullable|array',
            'vehicle_class.*' => 'string',
            'vehicle_make_model' => 'nullable|array',
            'vehicle_make_model.*' => 'string',
            'with_UP_sticker' => 'nullable|boolean',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => "Validation errors: " . $validator->messages(),
            ], 422);
        }

        // Extract filter inputs
        $vehicle_class = $request->input('vehicle_class');
        $vehicle_make_model = $request->input('vehicle_make_model');
        $with_UP_sticker = $request->input('with_UP_sticker');

        try {
            // Build the query with filters
            $query = VehicleMovement::with('vehicle')
            ->join('vehicles', 'vehicles.license_plate_number', '=', 'vehicle_movements.license_plate_number')
            ->select('vehicle_movements.*', 'vehicles.vehicle_class', 'vehicles.vehicle_make_model', 'vehicles.with_UP_sticker');

            // Apply filters only if they are provided
            if (!empty($vehicle_class)) {
                $query->whereIn('vehicles.vehicle_class', $vehicle_class);
            }

            if (!empty($vehicle_make_model)) {
                $query->whereIn('vehicles.vehicle_make_model', $vehicle_make_model);
            }

            if (!is_null($with_UP_sticker)) {
                $query->where('vehicles.with_UP_sticker', $with_UP_sticker);
            }

            // Execute the query with pagination
            $filteredVehicleLogs = $query->orderBy('vehicle_movements.created_at', 'desc')->paginate(10);

            return response()->json([
                'success' => true,
                'data' => $filteredVehicleLogs,
            ], 200);
        } catch (\Exception $e) {
            error_log('Error filtering vehicle logs: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Error filtering vehicle logs: ' . $e->getMessage(),
            ], 500);
        }
    }



public function getNumByVehicleClass(Request $request)
{
    error_log('Fetching number of vehicles according to their class');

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

        $cacheKey = "num_by_vehicle_class_{$startDate->format('Y-m-d')}_{$endDate->format('Y-m-d')}";

        $vehicleClassNum = Cache::remember($cacheKey, 10, function () use ($startDate, $endDate) {
            return Vehicle::select('vehicle_class', DB::raw('COUNT(*) as count'))
                ->whereNotNull('vehicle_class')
                ->join('vehicle_movements', 'vehicle_movements.license_plate_number', '=', 'vehicles.license_plate_number')
                ->whereBetween('vehicle_movements.timestamp', [$startDate, $endDate])
                ->groupBy('vehicles.vehicle_class')
                ->pluck('count', 'vehicles.vehicle_class');
        });

        error_log('vehicle class num ' . json_encode($vehicleClassNum->toArray()));

        return response()->json([
            'success' => true,
            "data" => [
                'Sedan' => $vehicleClassNum['Sedan'] ?? 0,
                'MPV/SUV' => $vehicleClassNum['MPV/SUV'] ?? 0,
                'Hatchback' => $vehicleClassNum['Hatchback'] ?? 0,
                'Jeepney' => $vehicleClassNum['Jeepney'] ?? 0,
                'Van' => $vehicleClassNum['Van'] ?? 0,
                'Ebike' => $vehicleClassNum['Ebike'] ?? 0,
            ]
        ], 200);
    } catch (\Exception $e) {
        error_log('Error fetching vehicle counts by class: ' . $e->getMessage());

        return response()->json([
            'success' => false,
            'message' => 'Error fetching vehicle counts by class',
            'error' => $e->getMessage(),
        ], 500);
    }
}



public function getNumWithUPSticker(Request $request)
{
    error_log('fetching number of vehicles w/ and without UP sticker');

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

    $cacheKey = "num_with_up_sticker_{$startDate->format('Y-m-d')}_{$endDate->format('Y-m-d')}";

    $stickerNum = Cache::remember($cacheKey, 10, function () use ($startDate, $endDate) {
        return Vehicle::select('with_UP_sticker', DB::raw('COUNT(*) as count'))
            ->whereNotNull('with_UP_sticker')
            ->join('vehicle_movements', 'vehicle_movements.license_plate_number', '=', 'vehicles.license_plate_number')
            ->whereBetween('vehicle_movements.timestamp', [$startDate, $endDate])
            ->groupBy('vehicles.with_UP_sticker')
            ->pluck('count', 'vehicles.with_UP_sticker');
    });

    error_log('sticker num ' . json_encode($stickerNum->toArray()));

    return response()->json([
        'success' => true,
        'data' => [
            'with UP sticker' => $stickerNum[true] ?? 0,
            'without UP sticker' => $stickerNum[false] ?? 0,
        ],
    ], 200);
}


    public function getTop10(Request $request){
        error_log("Fetching top 10 vehicles without sticker");

        try {

            $validator = Validator::make($request->all(), [
                'start_date' => 'required|date',
                'end_date' => 'nullable|date',
            ]);

            if($validator->fails()){
                return response()->json([
                    'success' => false,
                    'message' => 'Validation errors: ' . $validator->messages(),
                ], 422);
            }

            $startDate = Carbon::parse($request->input('start_date'))->startOfDay();
            $endDate = Carbon::parse($request->input('end_date'))->endOfDay();
    
            $cacheKey = "top10_{$startDate->format('Y-m-d')}_{$endDate->format('Y-m-d')}";
            $vehicles = Cache::remember($cacheKey, 10, function () use ($startDate, $endDate) {
                return VehicleMovement::select('vehicle_movements.license_plate_number', DB::raw('COUNT(vehicle_movements.license_plate_number) as top'))
                    ->join('vehicles', 'vehicles.license_plate_number', '=', 'vehicle_movements.license_plate_number')
                    ->where('vehicles.with_UP_sticker', false)
                    ->whereBetween('vehicle_movements.timestamp', [$startDate, $endDate])
                    ->groupBy('vehicle_movements.license_plate_number')
                    ->orderByDesc('top')
                    ->limit(10)
                    ->get();
            });


            return response()->json([
                'success' => true,
                'data' => $vehicles,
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
    error_log('Fetching vehicle  movements by date');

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


        $vehicles = VehicleMovement::with('vehicle')
                    ->whereBetween('timestamp', [$startDate, $endDate])
                    ->orderBy('timestamp', 'desc')
                    ->paginate(10);

        error_log('vehicle movements by date ' . json_encode($vehicles->toArray()));

        return response()->json([
            'success' => true,
            "data" =>$vehicles,
        ], 200);
    } catch (\Exception $e) {
        error_log('Error fetching vehicle movements by date: ' . $e->getMessage());

        return response()->json([
            'success' => false,
            'message' => 'Error fetching vehicle movements by date',
            'error' => $e->getMessage(),
        ], 500);
    }
}

    public function getVehicleLogsByLicensePlate(Request $request){
        error_log("Fetching vehicle logs by lpr");

        try {
            
            $validator = Validator::make($request->all(), [
                'license_plate_number' => 'required|string',
            ]);

            if($validator->fails()){
                return response()->json([
                    'success' => false,
                    'error' => $validator->messages(),
                ], 422);
            }
            
            $license_plate_number = $request->input('license_plate_number');
            $vehicle = Vehicle::where('license_plate_number', $license_plate_number)->first();

            if($vehicle){

                $logs = VehicleMovement::with('vehicle')
                                    ->where('license_plate_number', '=', $license_plate_number)
                                    ->orderByDesc('timestamp')
                                    ->paginate(5);

                return response()->json([
                    'success' => true,
                    'data' => $logs,
                ], 200);

            } else {
                return response()->json([
                    'success' => false,
                    'error' => 'Vehicle does not exists with license plate: ' . $license_plate_number,
                ], 422);
            }

        } catch (\Exception $e){
            return response()->json([
                'success' => false,
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}
