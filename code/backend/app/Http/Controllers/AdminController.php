<?php

namespace App\Http\Controllers;

use App\Http\Resources\AdminResource;
use App\Models\Admin;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Hash;

class AdminController extends Controller
{
    public function index()
    {
        error_log('Fetching user admins');
    
        $adminCount = Admin::count();
    
        if ($adminCount > 0) {
            error_log('Fetching admins in chunks');
    
            $admins = [];
            Admin::chunk(100, function ($chunk) use (&$admins) {
                foreach ($chunk as $admin) {
                    $admins[] = new AdminResource($admin); // Add each admin to the array
                }
            });
    
            return response()->json([
                'success' => true,
                'message' => 'Admins retrieved successfully',
                'data' => $admins, // Return the list of admins
            ], 200);
        } else {
            error_log('No admins found');
    
            return response()->json([
                'success' => false,
                'message' => 'No admins found',
                'data' => [],
            ], 200);
        }
    }

    public function store(Request $request)
    {
        error_log("adding an admin" . json_encode($request->all()));

        $validator = Validator::make($request->all(), [
            'employee_id' => 'required|string|unique:admins,employee_id',
            'username' => 'required|string|unique:admins,username',
            'password' => 'required|string',
            'full_name' => 'required|string|max:255',
            'email' => 'required|email|unique:admins,email',
            'role' => 'required|string|in:parking,face encoding',
        ]);

        if ($validator->fails()) {
            error_log('Validator fails ' . json_encode($validator->messages()->toArray()));

            return response()->json([
                'success' => false,
                'message' => $validator->messages(),
            ], 422);
        }

        try {
            $admin = Admin::create([
                'employee_id' => $request->employee_id,
                'username' => $request->username,
                'password' => Hash::make($request->password),
                'full_name' => $request->full_name,
                'email' => $request->email,
                'role' => $request->role,
            ]);

            error_log('Admin created ' . json_encode($admin->toArray()));

            return response()->json([
                'success' => true,
                'message' => 'Admin created successfully',
                'data' => new AdminResource($admin),
            ], 200);
        } catch (\Exception $e) {
            error_log("Error creating an admin " . json_encode($e->getMessage()));

            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    public function update(Request $request)
    {
        error_log('updating an admin ' . json_encode($request->toArray()));

        $validator = Validator::make($request->all(), [
            'employee_id' => 'required|string',
        ]);

        if ($validator->fails()) {
            error_log('Validation failed ' . json_encode($validator->messages()->toArray()));

            return response()->json([
                'success' => false,
                'message' => $validator->messages(),
            ], 422);
        }

        try {
            $employee_id = $request->input('employee_id');

            $admin = Admin::where('employee_id', $employee_id)->first();

            if ($admin) {
                error_log('Admin found successfully ' . json_encode($admin->toArray()));

                $updateValidator = Validator::make($request->all(), [
                    'username' => 'sometimes|required|string|unique:admins,username',
                    'full_name' => 'sometimes|required|string|max:255',
                ]);

                if ($updateValidator->fails()) {
                    error_log('Update validation failed ' . json_encode($updateValidator->messages()->toArray()));

                    return response()->json([
                        'success' => false,
                        'message' => $updateValidator->messages(),
                    ], 422);
                }

                $admin->update($request->only([
                    'username',
                    'full_name',
                ]));

                return response()->json([
                    'success' => true,
                    'message' => 'Admin updated successfully',
                    'data' => new AdminResource($admin),
                ], 200);
            } else {
                error_log('Admin does not exist ' . json_encode($request->toArray()));

                return response()->json([
                    'success' => false,
                    'message' => 'Admin does not exist',
                ], 404);
            }
        } catch (\Exception $e) {
            error_log('Error updating an admin ' . json_encode($e->getMessage()));

            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    public function show(Request $request)
    {
        error_log('fetching an admin ' . json_encode($request->toArray()));

        $validator = Validator::make($request->all(), [
            'employee_id' => 'required|string|exists:admins,employee_id',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed ' . $validator->errors(),
            ], 422);
        }

        $admin = Admin::where('employee_id', $request->employee_id)->first();

        if ($admin) {
            error_log('Admin found ' . json_encode($admin->toArray()));

            return response()->json([
                'success' => true,
                'message' => 'Admin found successfully',
                'data' => new AdminResource($admin),
            ], 200);
        } else {
            error_log('Admin does not exist ' . json_encode($request->toArray()));

            return response()->json([
                'success' => false,
                'message' => 'Admin does not exist',
            ], 404);
        }
    }

    public function destroy(Request $request)
    {
        error_log("Deleting an admin " . json_encode($request->toArray()));

        $admin = Admin::where('employee_id', $request->employee_id)->first();

        if ($admin) {
            error_log("Admin found successfully " . json_encode($admin->toArray()));

            $admin->delete();

            error_log("Admin deleted successfully " . json_encode($admin->toArray()));

            return response()->json([
                'success' => true,
                'message' => 'Admin deleted successfully',
            ], 200);
        } else {
            error_log('Admin does not exist ' . json_encode($request->toArray()));

            return response()->json([
                'success' => false,
                'message' => 'Admin does not exist',
            ], 404);
        }
    }

    public function getReporter(Request $request)
    {
        error_log('fetching user details of the reporter of the violation ' . json_encode($request->toArray()));

        $validator = Validator::make($request->all(), [
            'reported_by' => 'required|string',
        ]);

        if ($validator->fails()) {
            error_log('Validator failed ' . json_encode($validator->errors()));

            return response()->json([
                'success' => false,
                'message' => $validator->errors(),
            ], 422);
        }

        $employee_id = trim($request->input('reported_by'));
        $admin = Admin::where('employee_id', $employee_id)->first();

        if ($admin) {
            error_log('Reporter found ' . json_encode($admin->toArray()));

            return response()->json([
                'success' => true,
                'message' => 'Reporter found successfully',
                'data' => new AdminResource($admin),
            ], 200);
        } else {
            error_log('Reporter does not exist ' . json_encode($request->toArray()));

            return response()->json([
                'success' => false,
                'message' => 'Reporter does not exist',
            ], 404);
        }
    }

    public function getAdminByEmail(Request $request){
        error_log('fetching admin by email ' . json_encode($request->toArray()));

        $validator = Validator::make($request->all(), [
            'email' => 'required|email',
        ]);

        if($validator->fails()) {
            error_log('Validation error ' . json_encode($validator->messages()->toArray()));

            return response()->json([
                'success' => false,
                'message' => 'Validation error ' . $validator->messages(),
            ], 422);
        }
        
        $email = $request->input('email');
        $admin = Admin::where('email', $email)->first();

        if(!$admin){
            return response()->json([
                'success' => true,
                'message' => 'User with that email does not exists ' . $email,
            ], 200);
        }

        error_log('Found admin ' . json_encode($admin->toArray()));

        return response()->json([
            'success' => true,
            'data' => new AdminResource($admin),
        ], 200);
    }

    public function getParkingAdmins()
    {
        error_log('Fetching parking admins');
        try {

            $adminCount = Admin::where('role', 'parking')->count();

            $admins = [];

            if ($adminCount > 100) {
                error_log('Fetching admins in chunks');

                Admin::where('role', 'parking')->chunk(100, function ($chunk) use (&$admins) {
                    foreach ($chunk as $admin) {
                        $admins[] = new AdminResource($admin);
                    }
                });
            } elseif ($adminCount > 0) {
                $admins = Cache::remember('face_encoding_admin', 10, function () {
                    AdminResource::collection(
                        Admin::where('role', 'parking')->get());
                });
            } else {
                error_log('No admins found');

                return response()->json([
                    'success' => false,
                    'message' => 'No admins found',
                    'data' => [],
                ], 200);
            }

            return response()->json([
                'success' => true,
                'data' => $admins,
            ]);
        } catch (\Exception $e) {
            error_log('Error fetching parking admins: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Something went wrong.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    public function getFaceEncodingAdmins()
    {
        error_log('Fetching face encoding admins');
        try {

            $adminCount = Admin::where('role', 'face encoding')->count();

            $admins = [];

            if ($adminCount > 100) {
                error_log('Fetching admins in chunks');

                Admin::where('role', 'parking')->chunk(100, function ($chunk) use (&$admins) {
                    foreach ($chunk as $admin) {
                        $admins[] = new AdminResource($admin);
                    }
                });
            } elseif ($adminCount > 0) {
                $admins = Cache::remember('face_encoding_admin', 10, function () {
                    AdminResource::collection(
                        Admin::where('role', 'face encoding')->get());
                });
            } else {
                error_log('No admins found');

                return response()->json([
                    'success' => false,
                    'message' => 'No admins found',
                    'data' => [],
                ], 200);
            }

            return response()->json([
                'success' => true,
                'data' => $admins,
            ]);
        } catch (\Exception $e) {
            error_log('Error fetching face encoding admins: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Something went wrong.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

}