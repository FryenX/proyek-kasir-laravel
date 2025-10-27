<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules;
use Illuminate\Support\Facades\Hash;
use Yajra\DataTables\DataTables;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        if ($request->ajax()) {
            $data = User::latest()->get();
            return DataTables::of($data)
                ->addIndexColumn()
                ->addColumn('level_text', fn($user) => $user->level_text)
                ->addColumn('action', function ($row) {
                    return '
                    <a href="' . route('users.edit', $row->id) . '" class="btn btn-primary"><i class="fas fa-edit"></i></a>
                    <button class="btn btn-danger delete-btn" data-id="' . $row->id . '"><i class="fas fa-trash"></i></button>
                ';
                })
                ->rawColumns(['action'])
                ->make(true);
        }

        return view('users.index');
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('users.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        // Validate the incoming request
        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'max:255', 'unique:users'],
            'password' => ['required', 'confirmed', Rules\Password::defaults()], // 'confirmed' looks for 'password_confirmation'
            'level' => ['required', 'integer', Rule::in([1, 2])], // 1: Admin, 2: Kasir
        ]);

        // Create the user
        // The 'uuid' will be added automatically by the model's 'booted' method.
        // The 'password' will be hashed automatically by the model's 'hashed' cast.
        User::create([
            'name' => $request->name,
            'username' => $request->username,
            'password' => $request->password,
            'level' => $request->level,
        ]);

        // Redirect back to the index page with a success message
        return redirect()->route('users.index')
            ->with('success', 'User created successfully.');
    }

    /**
     * Display the specified resource.
     */
    public function show(User $user)
    {
        return view('users.show', compact('user'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(User $user)
    {
        return view('users.edit', compact('user'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, User $user)
    {
        // Validate the incoming request
        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'max:255', Rule::unique('users')->ignore($user->id)],
            'password' => ['nullable', 'confirmed', Rules\Password::defaults()], // Nullable, so it's not required on update
            'level' => ['required', 'integer', Rule::in([1, 2])],
        ]);

        // Get all request data except for the password
        $data = $request->except('password');

        // If a new password was provided, add it to the data array
        // The model's 'hashed' cast will automatically hash it upon update.
        if ($request->filled('password')) {
            $data['password'] = $request->password;
        }

        // Update the user
        $user->update($data);

        // Redirect back to the index page with a success message
        return redirect()->route('users.index')
            ->with('success', 'User updated successfully.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(User $user)
    {
        // Delete the user
        $user->delete();

        // Redirect back to the index page with a success message
        return redirect()->route('users.index')
            ->with('success', 'User deleted successfully.');
    }
}
