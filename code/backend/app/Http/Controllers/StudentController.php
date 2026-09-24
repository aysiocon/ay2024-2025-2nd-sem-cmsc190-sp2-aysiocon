<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Http\Resources\StudentResource;
use App\Models\Student;
use Illuminate\Support\Facades\Validator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class StudentController extends Controller
{
    public function index()
    {
        error_log("Fetching all students");

        $students = Cache::remember('all_students', 10, function () {
            error_log("Caching all students");
            return StudentResource::collection(Student::all())->resolve();
        });

        if (empty($students)) {
            error_log('No students found');
            return response()->json([
                'success' => false,
                'message' => 'No student found',
            ], 200);
        }

        return response()->json([
            'success' => true,
            'students' => $students,
        ], 200);
}

    public function store(Request $request)
    {
        error_log("Storing a student " . json_encode($request->all()));

        $validator = Validator::make($request->all(), [
            'student_number' => "required|string|unique:students,student_number",
            'student_name' => 'required|string',
            'enrolled' => 'required|boolean',
        ]);

        if ($validator->fails()) {
            error_log("Error validating " . json_encode($validator->messages()->toArray()));

            return response()->json([
                'success' => false,
                'message' => "All fields are required",
                'errors' => $validator->messages(),
            ], 422);
        }

        try {
            $student = Student::create([
                "student_number" => $request->student_number,
                "student_name" => $request->student_name,
                "enrolled" => $request->enrolled,
            ]);

            error_log("Student created successfully " . json_encode($student->toArray()));

            return response()->json([
                'success' => true,
                'message' => "Student created successfully",
                "data" => new StudentResource($student),
            ], 200);
        } catch (\Exception $e) {
            error_log("Error creating student " . $e->getMessage());

            return response()->json([
                'success' => false,
                "message" => "Error creating student",
                "error" => $e->getMessage(),
            ], 500);
        }
    }

    public function show(Request $request)
    {
        error_log("Fetching a student " . json_encode($request->toArray()));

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
        $student = Student::where('student_number', $student_number)->first();

        if ($student) {
            error_log("Student found successfully " . $student_number);

            return response()->json([
                'success' => true,
                "message" => "Student found successfully",
                "data" => new StudentResource($student),
            ], 200);
        } else {
            error_log("Student not found " . $student_number);

            return response()->json([
                'success' => false,
                "message" => "Student does not exist",
            ], 404);
        }
    }

    public function update(Request $request)
    {
        error_log("Updating a student " . json_encode($request->toArray()));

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
        $student = Student::where('student_number', $student_number)->first();

        if ($student) {
            $updateValidator = Validator::make($request->all(), [
                'student_name' => 'sometimes|required|string',
                'enrolled' => 'sometimes|required|boolean',
            ]);

            if ($updateValidator->fails()) {
                error_log("Error validating " . json_encode($updateValidator->messages()->toArray()));

                return response()->json([
                    'success' => false,
                    'message' => "Validation failed",
                    'errors' => $updateValidator->messages(),
                ], 422);
            }

            try {
                $student->update($request->only([
                    'student_name',
                    'enrolled',
                ]));

                error_log("Student updated successfully " . json_encode($student->toArray()));

                return response()->json([
                    'success' => true,
                    'message' => "Student updated successfully",
                    'data' => new StudentResource($student),
                ], 200);
            } catch (\Exception $e) {
                error_log("Error updating student " . $e->getMessage());

                return response()->json([
                    'success' => false,
                    'message' => "Error updating student",
                    'error' => $e->getMessage(),
                ], 500);
            }
        } else {
            error_log("Student not found " . $student_number);

            return response()->json([
                'success' => false,
                'message' => "Student does not exist",
            ], 404);
        }
    }

    public function destroy($student_number)
    {
        error_log("Deleting a student " . $student_number);

        $student = Student::where('student_number', $student_number)->first();

        if ($student) {
            $student->delete();

            error_log("Student deleted successfully " . $student_number);

            return response()->json([
                'success' => true,
                'message' => 'Student deleted successfully',
            ], 200);
        } else {
            error_log("Student not found " . $student_number);

            return response()->json([
                'success' => false,
                'message' => "Student does not exist",
            ], 404);
        }
    }
}