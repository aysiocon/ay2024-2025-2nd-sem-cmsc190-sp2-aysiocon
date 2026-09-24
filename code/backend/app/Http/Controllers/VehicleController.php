<?php

namespace App\Http\Controllers;

use App\Enums\VehicleClass;
use App\Http\Controllers\Controller;
use App\Http\Resources\VehicleResource;
use App\Models\Vehicle;
use Carbon\Carbon;
use Illuminate\Support\Facades\Validator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class VehicleController extends Controller
{
    
    // public $withinTransaction = false;
    public function index()
    {
        error_log('Fetching all vehicles');

        try {
            $vehicles = Vehicle::get();
            if ($vehicles->count() > 0) {
                error_log('Vehicles found: ' . $vehicles->count());
                return response()->json([
                    'success' => true,
                    'message' => 'Vehicles fetched successfully',
                    'data' => ($vehicles),
                ], 200);
            } else {
                error_log('No vehicles found');
                return response()->json([
                    'success' => true,
                    // 'message' => "No record available",
                    'data' => [],
                ], 200);
            }
        } catch (\Exception $e) {
            error_log('Error fetching vehicles: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error fetching vehicles',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    public function store(Request $request)
    {
        error_log('Request Data: ' . json_encode($request->all()));

        $validator = Validator::make($request->all(), [
            'license_plate_number' => 'required|string|max:255|unique:vehicles,license_plate_number',
            'vehicle_color' => 'required|string|max:255',
            'vehicle_class' => 'required|string|max:255|in:Sedan,MPVSUV,Hatchback,Jeepney,Van,Ebike',
            'vehicle_make_model' => 'required|string|max:255|in:Ford,Honda,Hyundai,Isuzu,Mitsubishi,Nissan,Suzuki,Toyota,Kia,No Brand',
            'with_UP_sticker' => 'required|boolean',
        ]);

        if ($validator->fails()) {
            Log::error('Validation Errors: ' . json_encode($validator->messages()->toArray()));
            return response()->json([
                'success' => false,
                'message' => "Validation failed",
                'errors' => $validator->messages(),
            ], 422);
        }

        try {
            $vehicle = Vehicle::create([
                'license_plate_number' => $request->license_plate_number,
                'vehicle_color' => $request->vehicle_color,
                'vehicle_class' => $request->vehicle_class,
                'vehicle_make_model' => $request->vehicle_make_model,
                'with_UP_sticker' => $request->with_UP_sticker,
            ]);

            error_log('Vehicle Created: ' . json_encode($vehicle->toArray()));

            return response()->json([
                'success' => true,
                'message' => 'Vehicle created successfully',
                'data' => new VehicleResource($vehicle),
            ], 200);
        } catch (\Throwable $e) {
            Log::error('Error Creating Vehicle: ' . $e->getMessage(), ['trace' => $e->getTraceAsString()]);
            return response()->json([
                'success' => false,
                'message' => 'Error creating vehicle',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    // TODO: make this a post request
    public function show(Request $request)
    {
        error_log('Fetching vehicle with license plate number: ' . $request);

        $validator = Validator::make($request->all(), [
            'license_plate_number' => 'required',
        ]);

        if($validator->fails()){
            error_log("Error validating: " . json_encode($validator->messages()));

            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->messages(),
            ], 422);
        }
        
        $vehicle = Vehicle::where('license_plate_number', $request->input('license_plate_number'))->first();
        
        $license_plate_number = $request->input('license_plate_number');
        if ($vehicle) {
            error_log('Vehicle found: ' . json_encode($vehicle->toArray()));
            return response()->json([
                'success' => true,
                'message' => 'Vehicle found successfully',
                'data' => new VehicleResource($vehicle),
            ], 200);
        } else {
            error_log('Vehicle does not exist with license plate number: ' . $license_plate_number);
            return response()->json([
                'success' => false,
                'message' => "Vehicle does not exist",
            ], 404);
        }
    }

    public function update(Request $request, $license_plate_number)
    {
        error_log('Fetching vehicle with license plate number: ' . $license_plate_number);

        $vehicle = Vehicle::where('license_plate_number', $license_plate_number)->first();

        if ($vehicle) {
            error_log('Request Data: ' . json_encode($request->all()));

            $validator = Validator::make($request->all(), [
                'vehicle_color' => 'sometimes|required|string|max:255',
                'vehicle_class' => 'sometimes|required|string|max:255|in:Sedan,MPVSUV,Hatchback,Jeepney,Van,Ebike',
                'vehicle_make_model' => 'sometimes|required|string|max:255|in:Ford,Honda,Hyundai,Isuzu,Mitsubishi,Nissan,Suzuki,Toyota,Kia,No Brand',
                'with_UP_sticker' => 'sometimes|required|boolean',
            ]);

            if ($validator->fails()) {
                error_log('Validation Errors: ' . json_encode($validator->messages()->toArray()));
                return response()->json([
                    'success' => false,
                    'message' => "Validation failed",
                    'errors' => $validator->messages(),
                ], 422);
            }

            try {
                $vehicle->update($request->only([
                    'vehicle_color',
                    'vehicle_class',
                    'vehicle_make_model',
                    'with_UP_sticker',
                ]));

                error_log('Vehicle Updated: ' . json_encode($vehicle->toArray()));

                return response()->json([
                    'success' => true,
                    'message' => 'Vehicle updated successfully',
                    'data' => new VehicleResource($vehicle),
                ], 200);
            } catch (\Exception $e) {
                error_log('Error Updating Vehicle: ' . $e->getMessage());
                return response()->json([
                    'success' => false,
                    'message' => 'Error updating vehicle',
                    'error' => $e->getMessage(),
                ], 500);
            }
        } else {
            error_log('Vehicle does not exist with license plate number: ' . $license_plate_number);
            return response()->json([
                'success' => false,
                'message' => "Vehicle does not exist",
            ], 404);
        }
    }

    public function destroy($license_plate_number)
    {
        error_log('Fetching vehicle with license plate number: ' . $license_plate_number);

        $vehicle = Vehicle::where('license_plate_number', $license_plate_number)->first();

        if ($vehicle) {
            $vehicle->delete();
            error_log('Vehicle deleted: ' . $license_plate_number);
            return response()->json([
                'success' => true,
                'message' => 'Vehicle deleted successfully',
            ], 200);
        } else {
            error_log('Vehicle does not exist with license plate number: ' . $license_plate_number);
            return response()->json([
                'success' => false,
                'message' => "Vehicle does not exist",
            ], 404);
        }
    }

}
