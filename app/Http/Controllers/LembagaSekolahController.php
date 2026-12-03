<?php

namespace App\Http\Controllers;

use App\DataTables\LembagaSekolahDataTable;
use App\Http\Requests\LembagaSekolahRequest;
use App\Services\LembagaSekolahServices;
use Illuminate\Http\Request;

class LembagaSekolahController extends Controller
{
    protected $serviceLembagaSekolah;

    public function __construct()
    {
        $this->serviceLembagaSekolah = new LembagaSekolahServices();
    }
    /**
     * Display a listing of the resource.
     */
    public function index(LembagaSekolahDataTable $dataTable, Request $request)
    {
        if ($request->ajax() && !$request->draw) {
            return $this->serviceLembagaSekolah->index();
        }
        return $dataTable->render('pages.lembaga.index');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(LembagaSekolahRequest $request)
    {
        return $this->serviceLembagaSekolah->store($request);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        return $this->serviceLembagaSekolah->edit($id);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(LembagaSekolahRequest $request, string $id)
    {
        return $this->serviceLembagaSekolah->update($request ,$id);
    }

    function display(LembagaSekolahRequest $request, string $id) 
    {
        return $this->serviceLembagaSekolah->display($request ,$id);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        return $this->serviceLembagaSekolah->destroy($id);
    }
}
