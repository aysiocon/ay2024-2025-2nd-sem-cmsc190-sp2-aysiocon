<?php

namespace App\Http\Controllers;

use App\Http\Resources\FaceEncodingResource;
use App\Models\FaceEncoding;
use App\Models\Student;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Validator;

class FaceEncodingController extends Controller
{
    // Fetch all face encodings with streaming
    public function index()
    {
        error_log('Fetching all face encodings');

        $faceCount = FaceEncoding::count();

        if ($faceCount > 0) {
            error_log('Fetching face encodings count > 0');

            return response()->stream(function () {
                Cache::remember("face_encoding", 10, function () {
                    FaceEncoding::chunk(100, function ($faces) {
                        foreach ($faces as $face) {
                            $faceResource = new FaceEncodingResource($face);
                            echo json_encode($faceResource->toArray(request())) . "\n";
                            flush();
                        }
                    });
                }

                );
            }, 200, [
                'Content-Type' => 'application/json',
                'Cache-Control' => 'no-cache',
                'Connection' => 'keep-alive',
            ]);
        } else {
            error_log('No face encodings found');

            return response()->json([
                'success' => false,
                'message' => 'No face encodings found',
            ], 200);
        }
    }

    // Store face encoding
    public function store(Request $request)
    {
        error_log("Creating a face encoding " . json_encode($request->toArray()));

        // Validate the request
        $validator = Validator::make($request->all(), [
            'student_number' => 'required|string',
            'encoding' => 'required|array', // Must be an array
            'encoding.*' => 'numeric', // Validate each entry
        ]);

        if ($validator->fails()) {
            error_log('Validation errors: ' . json_encode($validator->messages()->toArray()));

            return response()->json([
                'success' => false,
                'message' => 'Validation errors',
                'errors' => $validator->messages(),
            ], 422);
        }

        $student_number = $request->input('student_number');

        // Check if the student exists
        $student = Student::where('student_number', $student_number)->first();

        if (!$student) {
            // If the student does not exist, create it using StudentController
            $studentRequest = new Request([
                'student_number' => $student_number,
                'student_name' => $request->input('student_name'), 
                'enrolled' => $request->input('enrolled'),
            ]);

            $studentController = new StudentController();
            $response = $studentController->store($studentRequest);

            if($response->getStatusCode() != 200){
                return $response;
            }
        }

    // Create the face encoding
    try {
        $face = FaceEncoding::create([
            'student_number' => $student_number,
            'encoding' => $request->input('encoding'), // Will be automatically converted to JSON
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Face encoding created successfully',
            'data' => $face,
        ], 201);
    } catch (\Exception $e) {
        error_log('Error creating face encoding: ' . $e->getMessage());

        return response()->json([
            'success' => false,
            'message' => 'Error creating face encoding',
            'error' => $e->getMessage(),
        ], 500);
    }
}

    // Fetch face encoding
    public function show(Request $request)
    {
        error_log('Fetching a face encoding ' . json_encode($request->toArray()));

        $validator = Validator::make($request->all(), [
            'student_number' => 'required|string|exists:students,student_number',
        ]);

        if ($validator->fails()) {
            error_log('Validator failed ' . json_encode($validator->messages()->toArray()));

            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->messages(),
            ], 422);
        }

        $student_number = $request->input('student_number');
        $face = FaceEncoding::where('student_number', $student_number)->first();

        if ($face) {
            error_log('Face encoding found successfully ' . json_encode($face->toArray()));

            return response()->json([
                'success' => true,
                'message' => 'Face encoding found successfully',
                'data' => $face,
            ], 200);
        } else {
            error_log('Face encoding does not exist for student number ' . $student_number);

            return response()->json([
                'success' => false,
                'message' => 'Face encoding does not exist',
                'student_number' => $student_number,
            ], 404);
        }
    }

    // Compare face encoding
    public function compareFace(Request $request)
    {
        error_log('Comparing scanned face with the database: ' . json_encode($request->toArray()));

        try {

            // Validate the student_number
            $faceValidator = Validator::make($request->all(), [
                'student_number' => 'required|string',
            ]);

            if ($faceValidator->fails()) {
                error_log('Validation failed: ' . json_encode($faceValidator->messages()->toArray()));

                return response()->json([
                    'success' => false,
                    'message' => 'Validation failed',
                    'errors' => $faceValidator->messages(),
                ], 422);
            }


            $student_number = $request->input('student_number');
            
            $student = Student::where('student_number', $student_number)->first();

            if(!$student){
                return response()->json([
                    'success' => false,
                    'message' => 'Student does not exists with student number: ' . $student_number,
                ], status: 404);
            }

            $face = FaceEncoding::where('student_number', $student_number)->first();

            if ($face) {
                // Validate the scanned_face
                $validator = Validator::make($request->all(), [
                    'scanned_face' => 'required|array',
                    'scanned_face.*' => 'numeric',
                ]);

                if ($validator->fails()) {
                    error_log('Validation failed for scanned face: ' . json_encode($validator->messages()->toArray()));

                    return response()->json([
                        'success' => false,
                        'message' => 'Validation failed for scanned face',
                        'errors' => $validator->messages(),
                    ], 422);
                }

                $scanned_face = $request->input('scanned_face');
                $encoding = $face->encoding;
                
                // checks if both encodings have the same length
                if (count($encoding) !== count($scanned_face)) {
                    error_log("Mismatch in encoding lengths: encoding = " . count($encoding) . ", scanned_face = " . count($scanned_face));
                    
                    return response()->json([
                        'success' => false,
                        'message' => "Mismatch in encoding lengths: encoding = " . count($encoding) . ", scanned_face = " . count($scanned_face),
                    ], 422);
                }
                

                // calculates the euclidean distance
                $distance = 0;
                for ($i = 0; $i < count($encoding); $i++){
                    $distance += pow($encoding[$i] - $scanned_face[$i], 2);
                }

                $euclidean_distance = sqrt($distance);

                // Debugging logs
                error_log('Encoding: ' . json_encode($encoding));
                error_log('Scanned Face: ' . json_encode($scanned_face));


                $threshold = 0.45;
                $isMatch = $euclidean_distance < $threshold;

                return response()->json([
                    'success' => true,
                    'message' => 'Comparison done successfully',
                    'match' => $isMatch, 
                ], 200);
            } else {
                error_log('Face encoding does not exist for student number: ' . $student_number);

                return response()->json([
                    'success' => false,
                    'message' => 'Face encoding does not exist.',
                ], 404);
            }
        } catch (\Exception $e) {
            error_log('Error: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'An error occurred',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}