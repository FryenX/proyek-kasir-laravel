<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Transaction;
use App\Models\TransactionDetail;
use App\Models\TempTransaction;
use App\Models\UserSale;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Yajra\DataTables\DataTables;
use Midtrans\Config as MidtransConfig;
use Midtrans\Snap as MidtransSnap;
use Mike42\Escpos\Printer;
use Mike42\Escpos\PrintConnectors\WindowsPrintConnector;
use Mike42\Escpos\CapabilityProfile;
use Exception;


class TransactionController extends Controller
{
    public function __construct()
    {
        // Set Midtrans configuration
        MidtransConfig::$serverKey = config('midtrans.server_key');
        MidtransConfig::$isProduction = config('midtrans.is_production');
        MidtransConfig::$isSanitized = config('midtrans.is_sanitized');
        MidtransConfig::$is3ds = config('midtrans.is_3ds');
    }

    // === Page Views ===
    public function index()
    {
        return view('transactions.index');
    }

    public function input()
    {
        return view('transactions.input');
    }

    public function data()
    {
        return view('transactions.data');
    }

    // === AJAX Actions ===

    public function createInvoice()
    {
        $userId = Auth::id();
        $date = date('Y-m-d');

        // Clear any leftover temp transactions for this user from previous sessions
        TempTransaction::where('user_id', $userId)->delete();

        // Generate a new invoice
        $latestInvoice = Transaction::whereDate('created_at', $date)
            ->latest('created_at')
            ->value('invoice');

        $number = 1;
        if ($latestInvoice) {
            $parts = explode('-', $latestInvoice);
            $number = (int)end($parts) + 1;
        }

        $invoice = 'INV-' . date('Ymd') . '-' . str_pad($number, 4, '0', STR_PAD_LEFT);

        return response()->json(['invoice' => $invoice]);
    }

    public function dataDetail(Request $request)
    {
        $dataDetail = TempTransaction::where('invoice', $request->invoice)
            ->where('user_id', Auth::id())
            ->with('product')
            ->get();

        return response()->json([
            'data' => view('transactions.detail_table', compact('dataDetail'))->render()
        ]);
    }

    public function sumTotal(Request $request)
    {
        $total = TempTransaction::where('invoice', $request->invoice)
            ->where('user_id', Auth::id())
            ->sum('sub_total');

        return response()->json(['total' => $total]);
    }

    public function checkCode(Request $request)
    {
        $barcode = $request->barcode;

        $product = Product::find($barcode);

        if ($product) {
            if ($product->stocks < 1) {
                return response()->json(['error' => 'stocks for this product is empty.']);
            }
            return response()->json(['success' => 'Success', 'data' => [
                'barcode' => $product->barcode,
                'product' => $product->name,
            ]]);
        }

        $products = Product::where('name', 'like', "%{$barcode}%")->get();

        if ($products->count() > 1) {
            return response()->json(['Data' => 'Many']);
        } elseif ($products->count() == 1) {
            $product = $products->first();
            if ($product->stocks < 1) {
                return response()->json(['error' => 'stocks for this product is empty.']);
            }
            return response()->json(['success' => 'Success', 'data' => [
                'barcode' => $product->barcode,
                'product' => $product->name,
            ]]);
        } else {
            return response()->json(['error' => 'Product code not found.']);
        }
    }

    public function viewProductData(Request $request)
    {
        $keyword = $request->keyword ?? '';

        return response()->json([
            'modal' => view('transactions.product_modal', compact('keyword'))->render()
        ]);
    }

    public function saveTemp(Request $request)
    {
        $product = Product::find($request->barcode);
        if (!$product) {
            return response()->json(['error' => 'Product not found.']);
        }

        $qty = (float) $request->qty;
        if ($product->stocks < $qty) {
            return response()->json(['error' => 'Insufficient stocks. Available: ' . $product->stocks]);
        }

        $tempItem = TempTransaction::where('invoice', $request->invoice)
            ->where('barcode', $request->barcode)
            ->where('user_id', Auth::id())
            ->first();

        if ($tempItem) {
            // Update Qty
            $newQty = $tempItem->qty + $qty;
            if ($product->stocks < $newQty) {
                return response()->json(['error' => 'Insufficient stocks. Available: ' . $product->stocks]);
            }
            $tempItem->qty = $newQty;
            $tempItem->sub_total = $newQty * $tempItem->sell_price;
            $tempItem->save();
        } else {
            // Create new
            TempTransaction::create([
                'invoice' => $request->invoice,
                'barcode' => $request->barcode,
                'purchase_price' => $product->purchase_price,
                'sell_price' => $product->sell_price,
                'qty' => $qty,
                'sub_total' => $qty * $product->sell_price,
                'user_id' => Auth::id(),
            ]);
        }

        return response()->json(['success' => 'Success']);
    }

    public function deleteItem(Request $request)
    {
        TempTransaction::where('id', $request->id)
            ->where('user_id', Auth::id())
            ->delete();

        return response()->json(['success' => 'Item has been deleted.']);
    }

    public function cancelTransaction(Request $request)
    {
        TempTransaction::where('invoice', $request->invoice)
            ->where('user_id', Auth::id())
            ->delete();

        return response()->json(['success' => 'Transaction has been cancelled.']);
    }

    // === DataTables ===

    public function productDataList(Request $request)
    {
        $query = Product::where('stocks', '>', 0);

        if ($request->filled('keyword')) {
            $keyword = $request->keyword;
            $query->where(function ($q) use ($keyword) {
                $q->where('barcode', 'like', "%{$keyword}%")
                    ->orWhere('name', 'like', "%{$keyword}%");
            });
        }

        return DataTables::of($query)
            ->addIndexColumn()
            ->addColumn('category', function ($row) {
                return $row->category->name ?? 'N/A'; // Assuming Category relationship
            })
            ->editColumn('sell_price', function ($row) {
                return 'Rp ' . number_format($row->sell_price, 0, ',', '.');
            })
            ->addColumn('action', function ($row) {
                return '<button type="button" class="btn btn-primary btn-sm" 
                                onclick="selectItem(\'' . $row->barcode . '\', \'' . $row->name . '\')">
                                <i class="fa fa-check"></i> Select
                        </button>';
            })
            ->rawColumns(['action'])
            ->make(true);
    }

    public function showTransactionsData(Request $request)
    {
        $query = Transaction::with('user');

        if ($request->filled('startDate') && $request->filled('endDate')) {
            $query->whereBetween(DB::raw('DATE(created_at)'), [$request->startDate, $request->endDate]);
        } elseif ($request->filled('startDate')) {
            $query->whereDate('created_at', $request->startDate);
        }

        return DataTables::of($query)
            ->addIndexColumn()
            ->addColumn('customer', function ($row) {
                return $row->user->name; // Changed from Customer to Cashier
            })
            ->editColumn('net_total', function ($row) {
                return 'Rp ' . number_format($row->net_total, 0, ',', '.');
            })
            ->editColumn('created_at', function ($row) {
                return $row->created_at->format('Y-m-d H:i:s');
            })
            ->addColumn('payment_method_label', function ($row) {
                if ($row->payment_method == 1) return 'Cash';
                return 'Transfer (' . $row->payment_type . ')';
            })
            ->addColumn('action', function ($row) {
                if (in_array(Auth::user()->level_info, ['Admin', 'Manager'])) {
                    return '<button type="button" class="btn btn-danger btn-sm"
                                    onclick="deleteData(\'' . $row->invoice . '\')">
                                    <i class="fa fa-trash-alt"></i>
                            </button>';
                }
                return '';
            })
            ->rawColumns(['action'])
            ->make(true);
    }

    // === Payment Flow ===

    public function payment(Request $request)
    {
        $net_total = TempTransaction::where('invoice', $request->invoice)
            ->where('user_id', Auth::id())
            ->sum('sub_total');

        if ($net_total == 0) {
            return response()->json(['error' => 'No items in cart.']);
        }

        $data = [
            'invoice' => $request->invoice,
            'invoiceDate' => $request->invoiceDate,
            'net_total' => $net_total,
            'cashier_name' => Auth::user()->name, // Changed from customer
            'cashier_id' => Auth::id(),
        ];

        return response()->json([
            'data' => view('transactions.payment_modal', $data)->render()
        ]);
    }

    public function paymentTransfer(Request $request)
    {
        $invoice = $request->invoice;
        $net_total = (float)str_replace(['.', ','], '', $request->net_total);
        $user = Auth::user();

        $params = [
            'transaction_details' => [
                'order_id' => $invoice . '-' . time(), // Unique Order ID
                'gross_amount' => $net_total,
            ],
            'customer_details' => [
                'first_name' => $user->name,
                'email' => $user->email,
            ],
            'enabled_payments' => ['gopay', 'shopeepay', 'qris', 'bca_va', 'bni_va', 'bri_va'],
        ];

        try {
            $snapToken = MidtransSnap::getSnapToken($params);

            // Pass back all necessary data for the callback
            return response()->json([
                'snapToken' => $snapToken,
                'invoice' => $invoice,
                'invoiceDate' => $request->invoiceDate,
                'cashier_id' => $user->id,
                'gross_total' => $request->gross_total, // Before discount
                'net_total' => $net_total,
            ]);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()]);
        }
    }

    public function saveData(Request $request)
    {
        DB::beginTransaction();
        try {
            $userId = Auth::id();
            $invoice = $request->invoice;
            $net_total = (float)str_replace(['.', ','], '', $request->net_total);
            $gross_total = (float)str_replace(['.', ','], '', $request->gross_total);

            // 1. Get temp items
            $tempItems = TempTransaction::where('invoice', $invoice)
                ->where('user_id', $userId)
                ->get();

            if ($tempItems->isEmpty()) {
                throw new \Exception('No items to save.');
            }

            // 2. Handle Payment Type (Cash vs Transfer)
            if ($request->has('cash_amount')) {
                // Cash Payment
                $payment_method = 1;
                $payment_amount = (float)str_replace(['.', ','], '', $request->cash_amount);
                $payment_change = (float)str_replace(['.', ','], '', $request->change);
                $status = 'success';
                $payment_type = 'cash';
                $va_number = null;
                $bank = null;
            } else {
                // Transfer Payment (from Midtrans callback)
                $payment_method = 2;
                $payment_amount = $net_total;
                $payment_change = 0;
                $status = $request->transaction_status;
                $payment_type = $request->payment_type;
                $va_number = $request->va_number ?? null;
                $bank = $request->bank ?? null;
            }

            // Only proceed if transaction is not pending/failed
            if (!in_array($status, ['success', 'settlement'])) {
                // If pending, just save the transaction header but don't touch stocks
                // For this example, we'll only fully process successful ones.
                // A 'pending' status would just save the Transaction header and wait for a webhook.
                // Let's assume for now 'success' (cash) and 'settlement' (midtrans) are the final states.
                if ($status == 'pending') {
                    // Just log and return
                    return response()->json(['success' => 'Success', 'status' => 'pending', 'invoice' => $invoice]);
                }
                if (in_array($status, ['error', 'expire', 'cancel'])) {
                    throw new \Exception('Payment failed or was cancelled.');
                }
            }

            // 3. Create Main Transaction
            $transaction = Transaction::create([
                'invoice' => $invoice,
                'user_id' => $userId,
                'discount_percent' => (float)$request->disc_percent ?? 0,
                'discount_idr' => (float)str_replace(['.', ','], '', $request->disc_idr) ?? 0,
                'net_total' => $net_total,
                'payment_amount' => $payment_amount,
                'payment_change' => $payment_change,
                'payment_method' => $payment_method,
                'payment_type' => $payment_type,
                'va_number' => $va_number,
                'bank' => $bank,
                'status' => $status,
                'created_at' => $request->invoiceDate
            ]);

            // 4. Move items to TransactionDetail and Update stocks
            foreach ($tempItems as $item) {
                TransactionDetail::create([
                    'invoice' => $invoice,
                    'barcode' => $item->barcode,
                    'purchase_price' => $item->purchase_price,
                    'sell_price' => $item->sell_price,
                    'qty' => $item->qty,
                    'sub_total' => $item->sub_total,
                ]);

                // Update stocks
                $product = Product::find($item->barcode);
                $product->stocks -= $item->qty;
                $product->save();
            }

            // 5. Update User Sales (Your new requirement)
            $discount_total = (float)$request->discount_idr + ($gross_total * (float)$request->disc_percent / 100);

            $userSale = UserSale::firstOrNew([
                'user_id' => $userId,
                'date' => date('Y-m-d', strtotime($request->invoiceDate))
            ]);

            $userSale->total_transactions += 1;
            $userSale->total_sales += $net_total;
            $userSale->total_discounts += $discount_total;
            $userSale->save();

            // 6. Clear Temp Table
            TempTransaction::where('invoice', $invoice)->where('user_id', $userId)->delete();

            // 7. Commit
            DB::commit();

            return response()->json(['success' => 'Success', 'invoice' => $invoice]);
        } catch (Exception $e) {
            DB::rollBack();
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    public function printInvoice(Request $request)
    {
        try {
            // 1. Get Transaction Data
            $invoice = $request->invoice;
            // Eager load relationships: details -> product
            $transaction = Transaction::with(['details.product', 'user']) // Removed .unit
                ->find($invoice);

            if (!$transaction) {
                return response()->json(['error' => 'Invoice not found.'], 404);
            }

            // 2. Set up the Printer Connector (using reference)
            $printerName = "RONGTA RPP02 Series Printer"; // From your reference
            $profile = CapabilityProfile::load("simple");
            $connector = new WindowsPrintConnector($printerName);
            $printer = new Printer($connector, $profile);

            // 3. Build the Receipt
            $printer->initialize();
            $printer->selectPrintMode(Printer::MODE_FONT_A);

            // Header
            $printer->setJustification(Printer::JUSTIFY_CENTER);
            $printer->text($this->buatBaris1Kolom("Ardi Mart"));
            $printer->text($this->buatBaris1Kolom("Tabanan, Telp 085738754536"));
            $printer->text($this->buatBaris1Kolom("Invoice: $invoice"));
            $printer->text($this->buatBaris1Kolom("Date: " . $transaction->created_at->format('Y-m-d H:i:s')));
            $printer->text($this->buatBaris1Kolom("Cashier: " . $transaction->user->name));
            $printer->text($this->buatBaris1Kolom("--------------------------------"));

            // Items
            $gross_total = 0;
            $printer->setJustification(Printer::JUSTIFY_LEFT); // Set alignment for items
            foreach ($transaction->details as $item) {
                // Fallbacks for safety (if product was deleted)
                $productName = $item->product ? $item->product->name : 'Item N/A';
                // Use the 'unit' field directly from the product
                $unitName = $item->product ? $item->product->unit : 'pcs';

                $printer->text($this->buatBaris1Kolom($productName));
                $printer->text($this->buatBaris3Kolom(
                    number_format($item->qty, 0) . ' ' . $unitName,
                    number_format($item->sell_price, 0),
                    number_format($item->sub_total, 0)
                ));

                $gross_total += $item->sub_total;
            }

            // Totals
            $printer->text($this->buatBaris1Kolom("--------------------------------"));
            $printer->text($this->buatBaris2Kolom("Gross Total:", number_format($gross_total, 0)));
            $printer->text($this->buatBaris2Kolom("Discount (%):", number_format($transaction->discount_percent, 0)));
            $printer->text($this->buatBaris2Kolom("Discount (IDR):", number_format($transaction->discount_idr, 0)));
            $printer->text($this->buatBaris2Kolom("Net Total:", number_format($transaction->net_total, 0)));
            $printer->text($this->buatBaris2Kolom("Payment:", number_format($transaction->payment_amount, 0)));
            $printer->text($this->buatBaris2Kolom("Change:", number_format($transaction->payment_change, 0)));

            // Footer
            $printer->setJustification(Printer::JUSTIFY_CENTER);
            $printer->text("\nThanks For Your Visit\n");

            $printer->feed(4);
            $printer->cut();
            $printer->close();

            // 5. Return success to the AJAX call
            return response()->json(['success' => 'Invoice printed successfully.']);
        } catch (Exception $e) {
            // 5b. Return error to the AJAX call
            return response()->json(['error' => 'Could not print: ' . $e->getMessage()], 500);
        }
    }
    
    private function buatBaris1Kolom($kolom1)
    {
        $lebar_kolom_1 = 32;
        $kolom1 = wordwrap($kolom1, $lebar_kolom_1, "\n", true);
        $kolom1Array = explode("\n", $kolom1);
        $jmlBarisTerbanyak = count($kolom1Array);
        $hasilBaris = array();
        for ($i = 0; $i < $jmlBarisTerbanyak; $i++) {
            $hasilKolom1 = str_pad((isset($kolom1Array[$i]) ? $kolom1Array[$i] : ""), $lebar_kolom_1, " ");
            $hasilBaris[] = $hasilKolom1;
        }
        return implode("\n", $hasilBaris) . "\n";
    }

    private function buatBaris2Kolom($kolom1, $kolom2)
    {
        $lebar_kolom_1 = 16;
        $lebar_kolom_2 = 14;
        $kolom1 = wordwrap($kolom1, $lebar_kolom_1, "\n", true);
        $kolom2 = wordwrap($kolom2, $lebar_kolom_2, "\n", true);
        $kolom1Array = explode("\n", $kolom1);
        $kolom2Array = explode("\n", $kolom2);
        $jmlBarisTerbanyak = max(count($kolom1Array), count($kolom2Array));
        $hasilBaris = array();
        for ($i = 0; $i < $jmlBarisTerbanyak; $i++) {
            $hasilKolom1 = str_pad((isset($kolom1Array[$i]) ? $kolom1Array[$i] : ""), $lebar_kolom_1, " ");
            $hasilKolom2 = str_pad((isset($kolom2Array[$i]) ? $kolom2Array[$i] : ""), $lebar_kolom_2, " ", STR_PAD_LEFT);
            $hasilBaris[] = $hasilKolom1 . " " . $hasilKolom2;
        }
        return implode("\n", $hasilBaris) . "\n";
    }

    private function buatBaris3Kolom($kolom1, $kolom2, $kolom3)
    {
        $lebar_kolom_1 = 11;
        $lebar_kolom_2 = 8;
        $lebar_kolom_3 = 11;
        $kolom1 = wordwrap($kolom1, $lebar_kolom_1, "\n", true);
        $kolom2 = wordwrap($kolom2, $lebar_kolom_2, "\n", true);
        $kolom3 = wordwrap($kolom3, $lebar_kolom_3, "\n", true);
        $kolom1Array = explode("\n", $kolom1);
        $kolom2Array = explode("\n", $kolom2);
        $kolom3Array = explode("\n", $kolom3);
        $jmlBarisTerbanyak = max(count($kolom1Array), count($kolom2Array), count($kolom3Array));
        $hasilBaris = array();
        for ($i = 0; $i < $jmlBarisTerbanyak; $i++) {
            $hasilKolom1 = str_pad((isset($kolom1Array[$i]) ? $kolom1Array[$i] : ""), $lebar_kolom_1, " ");
            $hasilKolom2 = str_pad((isset($kolom2Array[$i]) ? $kolom2Array[$i] : ""), $lebar_kolom_2, " ", STR_PAD_LEFT);
            $hasilKolom3 = str_pad((isset($kolom3Array[$i]) ? $kolom3Array[$i] : ""), $lebar_kolom_3, " ", STR_PAD_LEFT);
            $hasilBaris[] = $hasilKolom1 . " " . $hasilKolom2 . " " . $hasilKolom3;
        }
        return implode("\n", $hasilBaris) . "\n";
    }

    public function deleteTransaction(Request $request)
    {
        // Note: A proper delete should reverse stocks (add it back)
        // and reverse the UserSale record. This is a simple delete.
        // Using Soft Deletes on the model is recommended.

        $transaction = Transaction::find($request->invoice);
        if ($transaction && in_array(Auth::user()->level_info, ['Admin', 'Manager'])) {
            $transaction->delete();
            return response()->json(['success' => 'Transaction deleted.']);
        }
        return response()->json(['error' => 'Not authorized.'], 403);
    }

    public function exportToCSV(Request $request)
    {
        // CSV Export Logic
        $fileName = 'transactions.csv';
        $query = Transaction::with('user');

        if ($request->filled('startDate') && $request->filled('endDate')) {
            $query->whereBetween(DB::raw('DATE(created_at)'), [$request->startDate, $request->endDate]);
        }

        $transactions = $query->get();

        $headers = [
            "Content-type"        => "text/csv",
            "Content-Disposition" => "attachment; filename=$fileName",
            "Pragma"              => "no-cache",
            "Cache-Control"       => "must-revalidate, post-check=0, pre-check=0",
            "Expires"             => "0"
        ];

        $columns = ['Invoice', 'Date', 'Cashier', 'Net Total', 'Payment Method', 'Status'];

        $callback = function () use ($transactions, $columns) {
            $file = fopen('php://output', 'w');
            fputcsv($file, $columns);

            foreach ($transactions as $tx) {
                fputcsv($file, [
                    $tx->invoice,
                    $tx->created_at,
                    $tx->user->name,
                    $tx->net_total,
                    ($tx->payment_method == 1) ? 'Cash' : 'Transfer',
                    $tx->status
                ]);
            }
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }
}
