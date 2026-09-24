<?php

namespace App\Http\Controllers;

use App\Http\Resources\LogResource;
use App\Models\Log;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Validator;


class LogController extends Controller
{

public function index()
{
    error_log('Fetching all student logs');

    $logCount = Log::count();

    if ($logCount > 0) {
        try {
            // Collect all logs into an array
            $logs = Cache::remember('logs', 10, function () {
                $logs = [];
            
                Log::chunk(100, function ($chunkedLogs) use (&$logs) {
                    foreach ($chunkedLogs as $log) {
                        $logs[] = (new LogResource($log))->toArray(request());
                    }
                });
            
                return $logs;
            });

            // Return the logs as a JSON response
            return response()->json([
                'success' => true,
                'data' => $logs,
            ], 200);
        } catch (\Exception $e) {
            error_log('Error fetching logs: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Error fetching logs',
                'error' => $e->getMessage(),
            ], 500);
        }
    } else {
        error_log('No logs found');

        return response()->json([
            'success' => false,
            'message' => 'No logs found',
            'data' => [],
        ], 200);
    }
}

    public function store(Request $request)
    {
        error_log('Creating student log ' . json_encode($request->toArray()));

        $validator = Validator::make($request->all(), [
            'student_number' => 'required|string|exists:students,student_number',
            'has_id' => 'required|boolean',
            'remarks' => 'nullable|string',
            'status' => 'required|string|in:verified,unverified',
        ]);

        if ($validator->fails()) {
            error_log('Validation failed ' . json_encode($validator->messages()->toArray()));

            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->messages(),
            ], 422);
        }

        try {
            $log = Log::create([
                'student_number' => $request->student_number,
                'has_id' => $request->has_id,
                'entry_time' => now(),
                'remarks' => $request->remarks,
                'status' => $request->status,
            ]);

            if ($log) {
                error_log("Log created successfully " . json_encode($log->toArray()));

                return response()->json([
                    'success' => true,
                    'message' => 'Log created successfully',
                    'data' => new LogResource($log),
                ], 200);
            }
        } catch (\Exception $e) {
            error_log('Error creating log ' . json_encode($e->getMessage()));

            return response()->json([
                'success' => false,
                'message' => 'Error creating log',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    public function getLogsByStudent(Request $request)
    {
        error_log("Fetching logs by a student " . json_encode($request->toArray()));

        try {
            // Validate the request
            $validator = Validator::make($request->all(), [
                'student_number' => 'required|string|exists:students,student_number',
            ]);

            if ($validator->fails()) {
                error_log("Validation errors: " . json_encode($validator->messages()->toArray()));

                return response()->json([
                    'success' => false,
                    'message' => 'Validation errors',
                    'errors' => $validator->messages(),
                ], 422);
            }

            // Fetch logs for the given student number
            $student_number = $request->input('student_number');
            $cacheKey = "log_{$student_number}";
            $logs = Cache::remember($cacheKey, 10, function () use ($student_number) {
                Log::where('student_number', $student_number)->get(); // Execute the query
            } );

            if ($logs->isNotEmpty()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Logs found',
                    'data' => LogResource::collection($logs), // Use a resource for formatting
                ], 200);
            } else {
                return response()->json([
                    'success' => true,
                    'message' => 'No logs found for the given student number',
                    'data' => [],
                ], 200);
            }
        } catch (\Exception $e) {
            error_log("Error fetching logs by a student " . json_encode($e->getMessage()));

            return response()->json([
                'success' => false,
                'message' => "Error fetching logs by a student",
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    public function getRecentLogs()
    {
        error_log("Fetching recent logs");

        $startDate = Carbon::now('Asia/Manila')->subDays(7)->startOfDay();
        $endDate = Carbon::now('Asia/Manila')->endOfDay();

        try {

            $logs = Log::with(['student:student_number,student_name,enrolled'])
                        ->whereBetween('created_at', [$startDate, $endDate])
                        ->get();

         

            return response()->json([
                'success' => true,
                'data' => $logs,
            ]);
        } catch (\Exception $e) {
            error_log("Error fetching recent logs: " . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Error fetching recent logs',
            ], 500);
        }
    }
}