<?php

namespace App\Http\Controllers;

use App\Models\Area;
use App\Models\Table;
use App\Models\Category;
use App\Models\Product;
use App\Models\Order;
use App\Models\OrderDetail;
use App\Models\InventoryLog;
use App\Models\Client;
use App\Models\Setting;
use App\Models\DocumentSeries;
use App\Services\Sunat\SunatConfig;
use App\Services\Sunat\SunatService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Carbon\Carbon;

class PosController extends Controller
{
    public function index()
    {
        $areas = Area::with(['tables' => function($q) {
            $q->with(['orders' => function($q) {
                $q->where('status', 'pending');
            }, 'reservations' => function($q) {
                $q->where('status', 'confirmed')
                  ->whereDate('reservation_time', Carbon::today())
                  ->where('reservation_time', '>=', Carbon::now()->subHours(2)) 
                  ->orderBy('reservation_time', 'asc');
            }]);
        }])->get();
        
        $currency = Setting::where('key', 'currency_symbol')->value('value') ?? 'S/';
        return view('pos.index', compact('areas', 'currency'));
    }

    public function order(Table $table)
    {
        // Filtro: Solo productos activos y vendibles
        $categories = Category::with(['products' => function($q) {
            $q->where('is_active', true)
              ->where('is_saleable', true);
        }])->where('is_active', true)->get();

        $order = Order::where('table_id', $table->id)->where('status', 'pending')->with('details.product')->first();
        if ($order) {
            Gate::authorize('view', $order);
        }
        $occupiedTableIds = Order::where('status', 'pending')->pluck('table_id');
        $freeTables = Table::whereNotIn('id', $occupiedTableIds)->where('id', '!=', $table->id)->with('area')->get();
        $clients = Client::select('id', 'name', 'document_number')->orderBy('name')->get();
        $currency = Setting::where('key', 'currency_symbol')->value('value') ?? 'S/';

        return view('pos.order', compact('table', 'categories', 'order', 'freeTables', 'clients', 'currency'));
    }

    // --- AGREGAR POR CLIC (Normal) ---
    public function addToOrder(Request $request, Table $table)
    {
        $validated = $request->validate([
            'product_id' => ['required', 'integer', 'exists:products,id'],
        ]);

        $product = Product::whereKey($validated['product_id'])
            ->where('is_active', true)
            ->where('is_saleable', true)
            ->firstOrFail();
        $this->addItemToTable($table, $product);
        return $this->getCartHtml($table);
    }

    // --- AGREGAR POR CÓDIGO DE BARRAS (Nuevo) ---
    public function addByBarcode(Request $request, Table $table)
    {
        $request->validate(['barcode' => 'required|string|max:50']);

        $product = Product::where('barcode', $request->barcode)
                          ->where('is_active', true)
                          ->where('is_saleable', true)
                          ->first();

        if (!$product) {
            return response()->json(['error' => 'Producto no encontrado'], 404);
        }

        $this->addItemToTable($table, $product);
        
        // Devolvemos el HTML actualizado
        return $this->getCartHtml($table);
    }

    // Lógica auxiliar para no repetir código al agregar
    private function addItemToTable(Table $table, Product $product)
    {
        DB::transaction(function() use ($table, $product) {
            $order = Order::firstOrCreate(
                ['table_id' => $table->id, 'status' => 'pending'], 
                ['user_id' => auth()->id() ?? 1, 'total' => 0]
            );
            Gate::authorize('update', $order);

            $detail = $order->details()->where('product_id', $product->id)->first();

            if ($detail) {
                $detail->increment('quantity');
            } else {
                $order->details()->create([
                    'product_id' => $product->id, 
                    'quantity' => 1, 
                    'price' => $product->price, 
                    'status' => 'pending'
                ]);
            }
            $this->recalculateTotal($order);
        });
    }

    // --- ACTUALIZAR CANTIDAD (Corregido para devolver HTML) ---
    public function updateQuantity(Request $request, OrderDetail $detail)
    {
        Gate::authorize('update', $detail);
        $newQty = $request->validate([
            'quantity' => ['required', 'integer', 'min:0', 'max:999'],
        ])['quantity'];
        $order = $detail->order;
        
        if ($newQty < 1) { 
            $detail->delete(); 
        } else { 
            $detail->update(['quantity' => $newQty]); 
        }
        
        $this->recalculateTotal($order);
        return $this->getCartHtml($order->table);
    }

    // --- ACTUALIZAR NOTA (Corregido para devolver HTML) ---
    public function updateNote(Request $request, OrderDetail $detail) 
    { 
        Gate::authorize('update', $detail);
        $validated = $request->validate([
            'note' => ['nullable', 'string', 'max:500'],
        ]);
        $detail->update(['note' => $validated['note']]);
        return $this->getCartHtml($detail->order->table); 
    }

    // --- ELIMINAR ITEM (Corregido para devolver HTML) ---
    public function removeItem(OrderDetail $detail) 
    { 
        Gate::authorize('delete', $detail);
        $order = $detail->order; 
        $detail->delete(); 
        $this->recalculateTotal($order); 
        return $this->getCartHtml($order->table); 
    }

    // --- APLICAR DESCUENTO (Corregido para devolver HTML) ---
    public function applyDiscount(Request $request, Order $order) 
    { 
        Gate::authorize('update', $order);
        $validated = $request->validate([
            'discount' => ['nullable', 'numeric', 'min:0'],
            'tip' => ['nullable', 'numeric', 'min:0'],
        ]);
        $subtotal = $order->details()->get()->sum(fn ($detail) => $detail->price * $detail->quantity);
        if (($validated['discount'] ?? 0) > $subtotal) {
            throw ValidationException::withMessages([
                'discount' => 'El descuento no puede superar el subtotal de la orden.',
            ]);
        }
        $order->discount = $validated['discount'] ?? 0;
        $order->tip = $validated['tip'] ?? 0;
        $order->save(); 
        $this->recalculateTotal($order); 
        return $this->getCartHtml($order->table); 
    }
    
    public function moveTable(Request $request, Order $order) {
        Gate::authorize('update', $order);
        $validated = $request->validate(['target_table_id' => 'required|integer|exists:tables,id']);
        if ((int) $validated['target_table_id'] === (int) $order->table_id) {
            return redirect()->back()->with('error', 'La mesa destino debe ser diferente.');
        }
        if (Order::where('table_id', $validated['target_table_id'])->where('status', 'pending')->exists()) {
            return redirect()->back()->with('error', 'Ocupada.');
        }
        $order->update(['table_id' => $validated['target_table_id']]);
        return redirect()->route('pos.order', $validated['target_table_id']);
    }

    public function getSplitContent(Order $order) { Gate::authorize('view', $order); return view('pos.partials.split_content', compact('order')); }
    public function processSplit(Request $request, Order $order) { Gate::authorize('update', $order); return redirect()->back(); }
    public function precheck(Order $order) { Gate::authorize('view', $order); $settings = Setting::pluck('value', 'key')->toArray(); return view('sales.ticket', compact('order', 'settings')); }
    public function kitchenTicket(Order $order) { Gate::authorize('view', $order); return view('sales.kitchen_ticket', compact('order')); }

    public function checkout(Request $request, Order $order)
    {
        Gate::authorize('checkout', $order);

        $validated = $request->validate([
            'payment_method' => ['required', 'in:cash,card'],
            'received_amount' => ['nullable', 'numeric', 'min:0'],
            'client_id' => ['nullable', 'integer', 'exists:clients,id'],
            'client_name' => ['nullable', 'string', 'max:255'],
            'client_document' => ['nullable', 'string', 'max:20'],
            'document_type' => ['required', 'in:Ticket,Boleta,Factura'],
        ]);

        $order->load('details.product');
        if ($order->details->isEmpty()) {
            return redirect()->back()->with('error', 'No se puede cobrar una orden sin productos.');
        }

        $subtotal = $order->details->sum(fn ($detail) => $detail->price * $detail->quantity);
        $total = max(0, $subtotal - ($order->discount ?? 0) + ($order->tip ?? 0));
        $method = $validated['payment_method'];
        $received = $method === 'cash' ? (float) ($validated['received_amount'] ?? 0) : $total;

        if ($method === 'cash' && $received < $total) {
            throw ValidationException::withMessages([
                'received_amount' => 'El monto recibido no puede ser menor al total de la orden.',
            ]);
        }

        $change = max(0, $received - $total);
        $clientId = $validated['client_id'] ?? null;
        $client = $clientId ? Client::findOrFail($clientId) : null;
        $clientName = $client?->name ?? ($validated['client_name'] ?? 'Público');
        $documentType = $validated['document_type'];
        $clientDocument = $validated['client_document'] ?? null;

        // Validación específica para Factura (Perú): requiere RUC (11 dígitos) y razón social
        if ($documentType === 'Factura') {
            $doc = preg_replace('/\D/', '', (string) $clientDocument);
            if (strlen($doc) !== 11) {
                return redirect()->back()->with('error', 'Para emitir Factura el cliente debe tener RUC de 11 dígitos.');
            }
            if (empty(trim((string) $clientName)) || $clientName === 'Público') {
                return redirect()->back()->with('error', 'Para emitir Factura debe indicar la razón social del cliente.');
            }
        }

        DB::transaction(function() use ($order, $method, $received, $change, $clientId, $clientName, $documentType, $clientDocument, $total) {
            // 1. Calcular IGV (Perú 18%) si es comprobante electrónico
            $config = new SunatConfig();
            $igvFactor = $config->igvFactor();
            $isElectronic = in_array($documentType, ['Boleta', 'Factura'], true);

            $totalGravada = 0;
            $igv = 0;
            if ($isElectronic) {
                $totalGravada = round($total / (1 + $igvFactor), 2);
                $igv = round($total - $totalGravada, 2);
            }

            // 2. Asignar serie y correlativo si es electrónico
            $serie = null;
            $correlativo = null;
            if ($isElectronic) {
                $tipo = $documentType === 'Factura' ? 'factura' : 'boleta';
                $next = DocumentSeries::next($tipo);
                $serie = $next['serie'];
                $correlativo = $next['correlativo'];
            }

            $order->update([
                'status' => 'completed',
                'payment_method' => $method,
                'received_amount' => $received,
                'change_amount' => $change,
                'total' => $total,
                'document_type' => $documentType,
                'client_id' => $clientId,
                'client_name' => $clientName,
                'client_document' => $clientDocument,
                'cash_register_id' => Auth::user()->activeCashRegister->id ?? null,

                // SUNAT
                'serie' => $serie,
                'correlativo' => $correlativo,
                'subtotal' => $totalGravada,
                'igv' => $igv,
                'total_gravada' => $totalGravada,
                'sunat_status' => $isElectronic ? 'PENDING' : 'NOT_APPLICABLE',
            ]);

            foreach($order->details as $detail) {
                $product = Product::whereKey($detail->product_id)->lockForUpdate()->firstOrFail();
                $ingredients = $product->ingredients()->get();

                if ($ingredients->count() > 0) {
                    foreach ($ingredients as $ingredient) {
                        $qtyToDeduct = $ingredient->pivot->quantity * $detail->quantity;
                        if (!is_null($ingredient->stock) && $ingredient->stock < $qtyToDeduct) {
                            throw ValidationException::withMessages([
                                'order' => "Stock insuficiente para {$ingredient->name}.",
                            ]);
                        }
                        $oldStock = $ingredient->stock;
                        if (!is_null($ingredient->stock)) {
                            $ingredient->decrement('stock', $qtyToDeduct);
                        }
                        InventoryLog::create([
                            'product_id' => $ingredient->id,
                            'user_id' => Auth::id(),
                            'type' => 'sale',
                            'quantity' => -$qtyToDeduct,
                            'old_stock' => $oldStock,
                            'new_stock' => is_null($oldStock) ? null : $oldStock - $qtyToDeduct,
                            'note' => 'Venta: ' . $product->name . ' (Orden #' . $order->id . ')'
                        ]);
                    }
                } else {
                    if (!is_null($product->stock)) {
                        if ($product->stock < $detail->quantity) {
                            throw ValidationException::withMessages([
                                'order' => "Stock insuficiente para {$product->name}.",
                            ]);
                        }
                        $oldStock = $product->stock;
                        $product->decrement('stock', $detail->quantity);
                        InventoryLog::create([
                            'product_id' => $product->id,
                            'user_id' => Auth::id(),
                            'type' => 'sale',
                            'quantity' => -($detail->quantity),
                            'old_stock' => $oldStock,
                            'new_stock' => $oldStock - $detail->quantity,
                            'note' => 'Venta POS #' . $order->id
                        ]);
                    }
                }
            }
        });

        // 3. Envío a SUNAT (no bloqueante: si falla queda en ERROR y puede reintentarse desde Billing)
        if ($order->isElectronic()) {
            try {
                (new SunatService())->sendInvoice($order->fresh('details.product'));
            } catch (\Throwable $e) {
                Log::error('Error al enviar a SUNAT', [
                    'order_id' => $order->id,
                    'error' => $e->getMessage(),
                ]);
                // No interrumpimos la venta; queda PENDING/ERROR para reintento manual.
            }
        }

        $msg = 'Venta registrada.';
        if ($order->isElectronic()) {
            $order->refresh();
            $msg .= ' Comprobante ' . $order->full_number . ' - ' . ($order->sunat_description ?? $order->sunat_status);
        }

        return redirect()->route('pos.index')->with('success', $msg);
    }

    private function recalculateTotal(Order $order)
    {
        $subtotal = $order->details->sum(fn($d) => $d->price * $d->quantity);
        $total = ($subtotal - ($order->discount ?? 0)) + ($order->tip ?? 0);
        $order->update(['total' => max(0, $total)]);
    }

    private function getCartHtml(Table $table)
    {
        $order = Order::where('table_id', $table->id)->where('status', 'pending')->with('details.product')->first();
        $clients = Client::select('id', 'name', 'document_number')->orderBy('name')->get();
        $currency = Setting::where('key', 'currency_symbol')->value('value') ?? 'S/';
        return view('pos.partials.cart', compact('order', 'clients', 'currency'))->render();
    }
}
