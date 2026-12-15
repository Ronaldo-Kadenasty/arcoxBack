<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\BaseController as BaseController;
use App\Http\Resources\BillResource;
use App\Models\Bill;
use App\Models\ExpenseDetails;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Throwable;
use Validator;

class ApiBillsController extends BaseController
{
    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        $isAlmacen = is_null($request->udv_id)
            || $request->udv_id === ''
            || strtolower((string) $request->udv_id) === 'almacen';

        $rules = [
            'details' => 'required|array|min:1',
            'details.*.concept' => 'required|string|max:255',
            'details.*.description' => 'required|string',
            'details.*.amount' => 'required|numeric|min:0',
        ];

        if (!$isAlmacen) {
            $rules['udv_id'] = 'required|integer|exists:udvs,id';
        }

        $validator = Validator::make($request->all(), $rules);

        if ($validator->fails()) {
            return $this->sendError('Validation Error.', $validator->errors(), 422);
        }

        DB::beginTransaction();

        try {
            $udvId = $isAlmacen ? null : $request->udv_id;

            $bill = Bill::create([
                'total_expenses' => 0,
                'udv_id' => $udvId,
            ]);

            foreach ($request->details as $item) {
                ExpenseDetails::create([
                    'concept' => $item['concept'],
                    'description' => $item['description'],
                    'amount' => $item['amount'],
                    'bill_id' => $bill->id,
                ]);
            }

            $total_expenses = ExpenseDetails::where('bill_id', $bill->id)->sum('amount');
            $bill->total_expenses = $total_expenses;
            $bill->update();

            DB::commit();
        } catch (Throwable $th) {
            DB::rollBack();
            activity()->withProperties([
                'key' => "Error al crear un gasto",
                'component' => 'app\Http\Controllers\Api\ApiBillsController.php',
                'function' => "store",
                'error' => $th->getMessage(). ' - Linea ' .$th->getLine()
            ])->log("Error al crear un gasto");
            return $this->sendError('Error creating bill.', $th->getMessage(). ' - Linea ' .$th->getLine(), 500);
        }

        $bill->load(['details', 'udv']);

        return $this->sendResponse(new BillResource($bill), 'Bill created successfully.');
    }
}
