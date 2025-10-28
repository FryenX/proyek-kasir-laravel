<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\UserSale;
use App\Models\User;
use Yajra\DataTables\Facades\DataTables;

class UserSaleController extends Controller
{
    public function index(Request $request)
    {
        if ($request->ajax()) {
            $data = UserSale::with('user')->orderBy('date', 'desc');

            return DataTables::of($data)
                ->addIndexColumn()
                ->addColumn('user_name', function ($row) {
                    return $row->user ? $row->user->name : '-';
                })
                ->editColumn('date', function ($row) {
                    return date('d M Y', strtotime($row->date));
                })
                ->editColumn('total_sales', function ($row) {
                    return 'Rp ' . number_format($row->total_sales, 0, ',', '.');
                })
                ->editColumn('total_discounts', function ($row) {
                    return 'Rp ' . number_format($row->total_discounts, 0, ',', '.');
                })
                ->make(true);
        }

        return view('usersales.index');
    }
}
