<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Category;
use Illuminate\Http\Request;
use Yajra\DataTables\Facades\DataTables;

class CategoryController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        if ($request->ajax()) {
            $data = Category::query();

            return DataTables::of($data)
                ->addIndexColumn()
                ->addColumn('action', function ($row) {
                    $editBtn = '<button type="button" class="btn btn-primary mr-2" onclick="edit(' . $row->id . ')">
                                <i class="fas fa-edit"></i> Edit
                                </button>';
                    $deleteBtn = '<button type="button" class="btn btn-danger delete-btn" data-id="' . $row->id . '"><i class="fas fa-trash"></i> Delete</button>';
                    return $editBtn . $deleteBtn;
                })
                ->rawColumns(['action'])
                ->make(true);
        }

        return view('categories.index');
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $html = view('categories.create')->render();

        return response()->json([
            'data' => $html
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:50|unique:categories,name',
        ]);

        $category = Category::create($request->only('name'));

        if ($request->ajax()) {
            return response()->json(['success' => true, 'data' => $category]);
        }

        return redirect()->route('categories.index')->with('success', 'Category created successfully.');
    }

    /**
     * Display the specified resource.
     * (We don't need a dedicated 'show' page for this simple CRUD)
     */
    public function show(Category $category)
    {
        // Redirect to edit page
        return redirect()->route('categories.edit', $category->id);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Request $request)
    {
        $category = Category::findOrFail($request->id);
        $html = view('categories.edit', compact('category'))->render();

        return response()->json([
            'data' => $html
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Category $category)
    {
        // Validate the request, ignoring the current category's name for the unique check
        $request->validate([
            'name' => 'required|string|max:50|unique:categories,name,' . $category->id,
        ]);

        // Update the category
        $category->update($request->all());

        return redirect()->route('categories.index')
            ->with('success', 'Category updated successfully.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Category $category)
    {
        try {
            $category->delete();
            return response()->json(['success' => 'Category deleted successfully.']);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Failed to delete category.'], 500);
        }
    }
}
