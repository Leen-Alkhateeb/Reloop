<?php

namespace App\Http\Controllers;

use App\Models\Category;
use Illuminate\Http\Request;

class CategoryController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(){return view('admin.categories',['categories'=>Category::with('parent')->latest()->paginate(20)]);}

    /**
     * Show the form for creating a new resource.
     */
    public function create(){return view('admin.category-form',['category'=>null,'categories'=>Category::active()->get()]);}

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request){$d=$request->validate(['name_en'=>'required|max:255','name_ar'=>'required|max:255','slug'=>'required|alpha_dash|unique:categories,slug','base_points'=>'required|integer|min:0','is_active'=>'boolean','parent_id'=>'nullable|exists:categories,id']);Category::create([...$d,'is_active'=>$request->boolean('is_active')]);return redirect()->route('admin.categories.index')->with('status',__('admin.category_saved'));}

    /**
     * Display the specified resource.
     */
    public function show(Category $category)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Category $category){return view('admin.category-form',['category'=>$category,'categories'=>Category::whereKeyNot([$category->id])->active()->get()]);}

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Category $category){$d=$request->validate(['name_en'=>'required|max:255','name_ar'=>'required|max:255','slug'=>'required|alpha_dash|unique:categories,slug,'.$category->id,'base_points'=>'required|integer|min:0','is_active'=>'boolean','parent_id'=>'nullable|exists:categories,id']);$category->update([...$d,'is_active'=>$request->boolean('is_active')]);return redirect()->route('admin.categories.index')->with('status',__('admin.category_updated'));}

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Category $category){abort_if($category->products()->exists()||$category->submissions()->exists(),422,__('admin.category_in_use'));$category->delete();return back()->with('status',__('admin.category_deleted'));}
}
