<?php

namespace App\Http\Controllers;

use App\Models\CollectionPoint;
use Illuminate\Http\Request;

class CollectionPointController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(){return view('admin.hubs',['hubs'=>CollectionPoint::latest()->paginate(20)]);}

    /**
     * Show the form for creating a new resource.
     */
    public function create(){return view('admin.hub-form',['hub'=>null]);}

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        CollectionPoint::create($this->validatedHubData($request));

        return redirect()->route('admin.hubs.index')->with('status', __('admin.hub_saved'));
    }

    /**
     * Display the specified resource.
     */
    public function show(CollectionPoint $collectionPoint)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(CollectionPoint $collectionPoint){return view('admin.hub-form',['hub'=>$collectionPoint]);}

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, CollectionPoint $collectionPoint)
    {
        $collectionPoint->update($this->validatedHubData($request));

        return redirect()->route('admin.hubs.index')->with('status', __('admin.hub_updated'));
    }

    private function validatedHubData(Request $request): array
    {
        $data = $request->validate([
            'name' => 'required|max:255',
            'city' => 'required|max:255',
            'address' => 'required|max:255',
            'phone' => 'nullable|max:20',
            'working_hours' => 'nullable|max:255',
            'latitude' => 'nullable|required_if:is_verified,1|required_with:longitude|numeric|between:-90,90',
            'longitude' => 'nullable|required_if:is_verified,1|required_with:latitude|numeric|between:-180,180',
            'is_active' => 'boolean',
            'is_demo' => 'boolean',
            'is_verified' => 'boolean',
        ]);

        return [
            ...$data,
            'is_active' => $request->boolean('is_active'),
            'is_demo' => $request->boolean('is_demo'),
            'is_verified' => $request->boolean('is_verified'),
        ];
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(CollectionPoint $collectionPoint){abort_if($collectionPoint->submissions()->exists(),422,__('admin.hub_in_use'));$collectionPoint->delete();return back()->with('status',__('admin.hub_deleted'));}
}
