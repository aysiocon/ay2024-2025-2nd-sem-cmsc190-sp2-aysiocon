<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Http\Resources\IncidentViolationResource;
use App\Models\IncidentViolation;
use App\Models\Violation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Validator;

class IncidentViolationController extends Controller
{
    public function index()
    {
        error_log("Fetching all incidents");

        $incidentCount = IncidentViolation::count();

        if ($incidentCount > 0) {
            error_log("Getting all incidents by chunks of 100");

            return response()->stream(function () {
                
                Cache::remember('incident_violations', 10, function () {
                    IncidentViolation::with('violation')
                        ->orderBy(
                            Violation::select('created_at')
                                ->whereColumn('violations.id', 'incident_violations.violation_id'),
                            'desc'
                        )
                        ->chunk(100, function ($incidents) {
                            $incidents->transform(function ($incident) {
                                $data = $incident->toArray();
                                $violation = $incident->violation->toArray();
                                unset($data['violation']);
                                return array_merge($data, [
                                    'license_plate_number' => $violation['license_plate_number'],
                                    'classification' => $violation['classification'],
                                    'date_identified' => $violation['date_identified'],
                                    'created_at' => $violation['created_at'],
                                    'updated_at' => $violation['updated_at'],
                                ]);
                            });
                            echo json_encode($incidents);
                            ob_flush();
                            flush();
                        });
                });
            }, 200, [
                'Content-Type' => 'application/json',
                'Cache-Control' => 'no-cache',
                'Connection' => 'keep-alive',
            ]);
        } else {
            error_log("No incidents found");

            return response()->json([
                'success' => false,
                'message' => 'No incidents found',
            ], 200);
        }
    }

    public function store(Request $request)
    {
        error_log("Creating an incident violation " . json_encode($request->toArray()));

        $validator = Validator::make($request->all(), [
            'violation_id' => "required|string|exists:violations,id",
            'snapshot' => 'required|string',
            'location' => 'required|string|in:main gate,pili drive,raymundo',
        ]);

        if ($validator->fails()) {
            error_log("Validation failed " . json_encode($validator->messages()->toArray()));

            return response()->json([
                'success' => false,
                'message' => "Validation failed",
                'errors' => $validator->messages(),
            ], 422);
        }

        try {
            $incident = IncidentViolation::create([
                'violation_id' => $request->violation_id,
                'snapshot' => $request->snapshot,
                'location' => $request->location,
            ]);

            error_log("Incident created successfully " . json_encode($incident->toArray()));

            return response()->json([
                'success' => true,
                'message' => 'Incident created successfully',
                'data' => new IncidentViolationResource($incident),
            ], 200);
        } catch (\Exception $e) {
            error_log("Error creating an incident " . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => "Error creating an incident",
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    public function show(Request $request)
    {
        error_log("Fetching an incident " . json_encode($request->toArray()));

        $validator = Validator::make($request->all(), [
            'id' => 'required',
        ]);

        if ($validator->fails()) {
            error_log("Validator failed " . json_encode($validator->messages()->toArray()));

            return response()->json([
                'success' => false,
                'message' => "Validation failed",
                'errors' => $validator->messages(),
            ], 422);
        }

        $id = $request->input('id');
        $incident = IncidentViolation::with('violation')->find($id);

        if ($incident) {
            error_log("Incident found successfully " . json_encode($incident->toArray()));

            $data = $incident->toArray();
            $violation = $incident->violation->toArray();
            unset($data['violation']);
            $data = array_merge($data, [
                'license_plate_number' => $violation['license_plate_number'],
                'classification' => $violation['classification'],
                'date_identified' => $violation['date_identified'],
                'violation_created_at' => $violation['created_at'],
                'violation_updated_at' => $violation['updated_at'],
            ]);

            return response()->json([
                'success' => true,
                'message' => "Incident found successfully",
                'data' => $data,
            ], 200);
        } else {
            error_log("Incident not found " . $id);

            return response()->json([
                'success' => false,
                'message' => 'Incident does not exist',
            ], 404);
        }
    }

    public function update(Request $request)
    {
        error_log("Updating an incident " . json_encode($request->toArray()));

        $validator = Validator::make($request->all(), [
            'id' => 'required',
        ]);

        if ($validator->fails()) {
            error_log("Validator failed " . json_encode($validator->messages()));

            return response()->json([
                'success' => false,
                'message' => "Validation failed",
                'errors' => $validator->messages(),
            ], 422);
        }

        $id = $request->input('id');
        $incident = IncidentViolation::find($id);

        if ($incident) {
            error_log("Updating an incident");

            $validator = Validator::make($request->all(), [
                'classification' => 'sometimes|required|in:overspeeding,not yielding,wrong turn',
                'location' => 'sometimes|required|string|in:main gate,raymundo,pili drive',
                'is_resolved' => 'sometimes|required|boolean',
            ]);

            if ($validator->fails()) {
                error_log("Validation failed " . json_encode($validator->messages()->toArray()));

                return response()->json([
                    'success' => false,
                    'message' => "Validation failed",
                    'errors' => $validator->messages(),
                ], 422);
            }

            try {
                $violation = Violation::find($incident->violation_id);
                if ($violation) {
                    $violation->update($request->only([
                        'classification',
                        'is_resolved',
                    ]));
                }

                $incident->update($request->only([
                    'location',
                ]));

                error_log("Incident updated successfully " . json_encode($incident->toArray()));

                return response()->json([
                    'success' => true,
                    'message' => 'Incident updated successfully',
                    'data' => new IncidentViolationResource($incident),
                ], 200);
            } catch (\Exception $e) {
                error_log("Error updating an incident " . $e->getMessage());

                return response()->json([
                    'success' => false,
                    'message' => "Error updating an incident",
                    'error' => $e->getMessage(),
                ], 500);
            }
        } else {
            error_log("Incident not found " . $id);

            return response()->json([
                'success' => false,
                'message' => "Incident does not exist",
            ], 404);
        }
    }

    public function destroy($id)
    {
        error_log("Deleting an incident " . $id);

        $incident = IncidentViolation::find($id);

        if ($incident) {
            $incident->delete();

            error_log("Incident deleted successfully " . $id);

            return response()->json([
                'success' => true,
                'message' => "Incident deleted successfully",
            ], 200);
        } else {
            error_log("Incident not found " . $id);

            return response()->json([
                'success' => false,
                'message' => 'Incident does not exist',
            ], 404);
        }
    }
    
    // TODO: make this just one query
    public function getCountByLocation()
    {
        error_log("Fetching count by location");
        try {
            $mainGateCount = IncidentViolation::where('location', 'main gate')->count();
            $raymundoCount = IncidentViolation::where('location', 'raymundo')->count();
            $piliDriveCount = IncidentViolation::where('location', 'pili drive')->count();

            return response()->json([
                'success' => true,
                'message' => 'Data found successfully',
                'main_gate_count' => $mainGateCount,
                'raymundo_count' => $raymundoCount,
                'pili_drive_count' => $piliDriveCount,
            ], 200);
        } catch (\Exception $e) {
            error_log("Error fetching count by location " . json_encode($e->getMessage()));

            return response()->json([
                'success' => false,
                'message' => 'Error fetching count by location',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}