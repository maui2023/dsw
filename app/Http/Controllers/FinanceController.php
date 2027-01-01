<?php

namespace App\Http\Controllers;

use App\Models\Block;
use App\Models\BlockFeeCollection;
use App\Models\BlockFeePayment;
use App\Models\BlockFinanceEntry;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class FinanceController extends Controller
{
    private function accessibleBlocks(User $user): Collection
    {
        if ($user->isSuperadmin()) {
            return Block::with('rkat')->orderBy('rkat_id')->orderBy('code')->get();
        }

        $ids = array_unique(array_merge(
            $user->bendahariBlockIds(),
            $user->managedBlockIds()
        ));

        if (empty($ids)) {
            return collect();
        }

        return Block::with('rkat')
            ->whereIn('id', $ids)
            ->orderBy('code')
            ->get();
    }

    public function index(Request $request): View
    {
        $user = $request->user();
        $blocks = $this->accessibleBlocks($user);

        abort_if($blocks->isEmpty(), 403, 'Modul Kewangan hanya dibuka untuk Bendahari blok dan pihak pengurusan.');

        $selectedBlockId = $request->filled('block_id') ? (int) $request->input('block_id') : $blocks->first()->id;
        $block = $blocks->firstWhere('id', $selectedBlockId);
        abort_if(! $block, 403, 'Anda tidak mempunyai akses kewangan bagi blok ini.');

        $tab = $request->input('tab') === 'kutipan' ? 'kutipan' : 'ledger';
        $typeFilter = in_array($request->input('type'), ['in', 'out'], true) ? $request->input('type') : 'all';
        $monthFilter = preg_match('/^\d{4}-\d{2}$/', (string) $request->input('month')) ? (string) $request->input('month') : '';
        $search = trim((string) $request->input('q', ''));

        // Ringkasan baki keseluruhan blok (tidak dipengaruhi tapisan carian)
        $totalIn = (float) BlockFinanceEntry::where('block_id', $block->id)->where('type', 'in')->sum('amount');
        $totalOut = (float) BlockFinanceEntry::where('block_id', $block->id)->where('type', 'out')->sum('amount');
        $balance = $totalIn - $totalOut;

        $monthIn = (float) BlockFinanceEntry::where('block_id', $block->id)
            ->where('type', 'in')
            ->whereYear('entry_date', now()->year)
            ->whereMonth('entry_date', now()->month)
            ->sum('amount');

        $monthOut = (float) BlockFinanceEntry::where('block_id', $block->id)
            ->where('type', 'out')
            ->whereYear('entry_date', now()->year)
            ->whereMonth('entry_date', now()->month)
            ->sum('amount');

        $occupiedUnitsCount = Unit::where('block_id', $block->id)->where('status', 'occupied')->count();

        // Senarai rekod ledger
        $entries = BlockFinanceEntry::where('block_id', $block->id)
            ->with(['creator', 'payment.unit'])
            ->when($typeFilter !== 'all', fn ($q) => $q->where('type', $typeFilter))
            ->when($monthFilter !== '', function ($q) use ($monthFilter) {
                [$y, $m] = explode('-', $monthFilter);
                $q->whereYear('entry_date', (int) $y)->whereMonth('entry_date', (int) $m);
            })
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('title', 'like', "%{$search}%")
                        ->orWhere('category', 'like', "%{$search}%")
                        ->orWhere('reference_no', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%");
                });
            })
            ->orderByDesc('entry_date')
            ->orderByDesc('id')
            ->paginate(20, ['*'], 'ledger_page')
            ->withQueryString();

        // Senarai kutipan / yuran blok
        $collections = BlockFeeCollection::where('block_id', $block->id)
            ->withCount('payments')
            ->withSum('payments', 'amount_paid')
            ->orderByRaw("CASE WHEN status = 'active' THEN 0 ELSE 1 END")
            ->orderByDesc('id')
            ->get();

        $summary = [
            'total_in' => $totalIn,
            'total_out' => $totalOut,
            'balance' => $balance,
            'month_in' => $monthIn,
            'month_out' => $monthOut,
            'occupied_units' => $occupiedUnitsCount,
            'active_collections' => $collections->where('status', 'active')->count(),
        ];

        $categoriesIn = ['Kutipan Yuran', 'Sumbangan', 'Tajaan', 'Baki Bawa Hadapan', 'Lain-lain'];
        $categoriesOut = ['Penyelenggaraan', 'Gotong-Royong', 'Kebajikan', 'Utiliti / Peralatan', 'Jamuan / Mesyuarat', 'Keselamatan', 'Lain-lain'];

        return view('finance.index', compact(
            'user',
            'blocks',
            'block',
            'tab',
            'typeFilter',
            'monthFilter',
            'search',
            'entries',
            'collections',
            'summary',
            'categoriesIn',
            'categoriesOut'
        ));
    }

    public function storeEntry(Request $request): RedirectResponse
    {
        $user = $request->user();
        $validated = $request->validate([
            'block_id' => ['required', 'integer', 'exists:blocks,id'],
            'type' => ['required', 'in:in,out'],
            'category' => ['required', 'string', 'max:64'],
            'title' => ['required', 'string', 'max:150'],
            'amount' => ['required', 'numeric', 'min:0.01', 'max:999999.99'],
            'entry_date' => ['required', 'date', 'before_or_equal:' . now()->addDays(7)->toDateString()],
            'payment_method' => ['required', 'string', 'max:32'],
            'reference_no' => ['nullable', 'string', 'max:64'],
            'description' => ['nullable', 'string', 'max:1000'],
            'receipt' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ], [
            'amount.min' => 'Jumlah mestilah lebih daripada RM 0.00.',
            'receipt.mimes' => 'Resit mestilah dalam format PDF, JPG atau PNG sahaja.',
            'receipt.max' => 'Saiz fail resit tidak boleh melebihi 5 MB.',
        ]);

        $block = Block::findOrFail($validated['block_id']);
        abort_unless($user->canManageFinanceForBlock($block->id), 403);

        $receiptPath = $request->hasFile('receipt')
            ? $request->file('receipt')->store('finance-receipts', 'local')
            : null;

        BlockFinanceEntry::create([
            'rkat_id' => $block->rkat_id,
            'block_id' => $block->id,
            'type' => $validated['type'],
            'category' => trim($validated['category']),
            'title' => trim($validated['title']),
            'description' => ! empty($validated['description']) ? trim($validated['description']) : null,
            'amount' => round((float) $validated['amount'], 2),
            'entry_date' => $validated['entry_date'],
            'payment_method' => $validated['payment_method'],
            'reference_no' => ! empty($validated['reference_no']) ? trim($validated['reference_no']) : null,
            'receipt_path' => $receiptPath,
            'created_by' => $user->id,
        ]);

        $label = $validated['type'] === 'in' ? 'Duit Masuk' : 'Duit Keluar';

        return redirect()->route('finance.index', ['block_id' => $block->id, 'tab' => 'ledger'])
            ->with('success', "Rekod {$label} sebanyak RM " . number_format((float) $validated['amount'], 2) . ' berjaya disimpan.');
    }

    public function destroyEntry(Request $request, BlockFinanceEntry $entry): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->canManageFinanceForBlock($entry->block_id), 403);

        if ($entry->collection_payment_id !== null) {
            return back()->withErrors([
                'ledger' => 'Rekod ini dijana automatik daripada kutipan yuran penghuni. Sila batalkan bayaran di tab Kutipan supaya ledger kekal tepat.',
            ]);
        }

        if ($entry->receipt_path) {
            Storage::disk('local')->delete($entry->receipt_path);
        }

        $blockId = $entry->block_id;
        $entry->delete();

        return redirect()->route('finance.index', ['block_id' => $blockId, 'tab' => 'ledger'])
            ->with('success', 'Rekod ledger telah dipadam.');
    }

    public function downloadReceipt(Request $request, BlockFinanceEntry $entry): StreamedResponse
    {
        $user = $request->user();
        abort_unless($user->canManageFinanceForBlock($entry->block_id), 403);
        abort_if(! $entry->receipt_path || ! Storage::disk('local')->exists($entry->receipt_path), 404, 'Fail resit tidak dijumpai.');

        $ext = pathinfo($entry->receipt_path, PATHINFO_EXTENSION) ?: 'pdf';
        $safeFilename = 'resit-ledger-' . $entry->id . '.' . strtolower($ext);
        $mime = Storage::disk('local')->mimeType($entry->receipt_path) ?: 'application/octet-stream';

        return Storage::disk('local')->response($entry->receipt_path, $safeFilename, [
            'Content-Type' => $mime,
            'Content-Disposition' => 'inline; filename="' . $safeFilename . '"',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function storeCollection(Request $request): RedirectResponse
    {
        $user = $request->user();
        $validated = $request->validate([
            'block_id' => ['required', 'integer', 'exists:blocks,id'],
            'title' => ['required', 'string', 'max:150'],
            'amount_per_unit' => ['required', 'numeric', 'min:0.50', 'max:99999.99'],
            'due_date' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $block = Block::findOrFail($validated['block_id']);
        abort_unless($user->canManageFinanceForBlock($block->id), 403);

        $collection = BlockFeeCollection::create([
            'rkat_id' => $block->rkat_id,
            'block_id' => $block->id,
            'title' => trim($validated['title']),
            'amount_per_unit' => round((float) $validated['amount_per_unit'], 2),
            'due_date' => $validated['due_date'] ?? null,
            'notes' => ! empty($validated['notes']) ? trim($validated['notes']) : null,
            'status' => 'active',
            'created_by' => $user->id,
        ]);

        return redirect()->route('finance.collections.show', $collection)
            ->with('success', "Kutipan '{$collection->title}' berjaya dicipta. Anda kini boleh menanda bayaran setiap penghuni.");
    }

    public function toggleCollection(Request $request, BlockFeeCollection $collection): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->canManageFinanceForBlock($collection->block_id), 403);

        $newStatus = $collection->isActive() ? 'closed' : 'active';
        $collection->update(['status' => $newStatus]);

        return back()->with('success', $newStatus === 'active' ? 'Kutipan dibuka semula.' : 'Kutipan telah ditutup.');
    }

    public function showCollection(Request $request, BlockFeeCollection $collection): View
    {
        $user = $request->user();
        abort_unless($user->canManageFinanceForBlock($collection->block_id), 403);

        $collection->load('block.rkat');

        $filter = in_array($request->input('filter'), ['paid', 'unpaid'], true) ? $request->input('filter') : 'all';
        $search = trim((string) $request->input('q', ''));

        $allOccupiedUnits = Unit::where('block_id', $collection->block_id)
            ->where('status', 'occupied')
            ->with(['currentOccupancy.user'])
            ->orderBy('floor')
            ->orderBy('door')
            ->get();

        $paymentsByUnit = BlockFeePayment::where('collection_id', $collection->id)
            ->with(['ledgerEntry', 'recorder'])
            ->get()
            ->keyBy('unit_id');

        $totalUnits = $allOccupiedUnits->count();
        $paidCount = $allOccupiedUnits->filter(fn ($u) => $paymentsByUnit->has($u->id))->count();
        $unpaidCount = max(0, $totalUnits - $paidCount);
        $collectedTotal = (float) $paymentsByUnit->sum('amount_paid');
        $targetTotal = $totalUnits * (float) $collection->amount_per_unit;
        $remainingTotal = max(0, $targetTotal - $collectedTotal);
        $pct = $totalUnits > 0 ? round(($paidCount / $totalUnits) * 100, 1) : 0;

        $filteredUnits = $allOccupiedUnits
            ->filter(function (Unit $unit) use ($filter, $paymentsByUnit, $search) {
                $isPaid = $paymentsByUnit->has($unit->id);
                if ($filter === 'paid' && ! $isPaid) {
                    return false;
                }
                if ($filter === 'unpaid' && $isPaid) {
                    return false;
                }
                if ($search !== '') {
                    $needle = mb_strtolower($search, 'UTF-8');
                    $resName = mb_strtolower((string) ($unit->currentOccupancy?->user?->name ?? ''), 'UTF-8');
                    $code = mb_strtolower($unit->unit_code, 'UTF-8');
                    $phone = mb_strtolower((string) ($unit->currentOccupancy?->user?->phone_e164 ?? ''), 'UTF-8');
                    if (! str_contains($code, $needle) && ! str_contains($resName, $needle) && ! str_contains($phone, $needle)) {
                        return false;
                    }
                }

                return true;
            })
            ->values();

        $stats = [
            'total_units' => $totalUnits,
            'paid_count' => $paidCount,
            'unpaid_count' => $unpaidCount,
            'collected_total' => $collectedTotal,
            'target_total' => $targetTotal,
            'remaining_total' => $remainingTotal,
            'pct' => $pct,
        ];

        return view('finance.collection', compact(
            'user',
            'collection',
            'filteredUnits',
            'paymentsByUnit',
            'filter',
            'search',
            'stats'
        ));
    }

    public function recordPayment(Request $request, BlockFeeCollection $collection, Unit $unit): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->canManageFinanceForBlock($collection->block_id), 403);
        abort_unless((int) $unit->block_id === (int) $collection->block_id, 404);

        if (BlockFeePayment::where('collection_id', $collection->id)->where('unit_id', $unit->id)->exists()) {
            return back()->withErrors(['payment' => "Unit {$unit->unit_code} telah pun ditandakan sudah bayar."]);
        }

        $validated = $request->validate([
            'amount_paid' => ['required', 'numeric', 'min:0.01', 'max:99999.99'],
            'payment_method' => ['required', 'string', 'max:32'],
            'paid_at' => ['required', 'date', 'before_or_equal:' . now()->addDays(7)->toDateString()],
            'notes' => ['nullable', 'string', 'max:255'],
            'receipt' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ]);

        $receiptPath = $request->hasFile('receipt')
            ? $request->file('receipt')->store('finance-receipts', 'local')
            : null;

        $resident = $unit->currentOccupancy?->user;

        DB::transaction(function () use ($collection, $unit, $resident, $user, $validated, $receiptPath) {
            $payment = BlockFeePayment::create([
                'collection_id' => $collection->id,
                'unit_id' => $unit->id,
                'user_id' => $resident?->id,
                'amount_paid' => round((float) $validated['amount_paid'], 2),
                'payment_method' => $validated['payment_method'],
                'paid_at' => $validated['paid_at'],
                'receipt_path' => $receiptPath,
                'notes' => ! empty($validated['notes']) ? trim($validated['notes']) : null,
                'recorded_by' => $user->id,
            ]);

            BlockFinanceEntry::create([
                'rkat_id' => $collection->rkat_id,
                'block_id' => $collection->block_id,
                'type' => 'in',
                'category' => 'Kutipan Yuran',
                'title' => "{$collection->title} — {$unit->unit_code}",
                'description' => trim(($resident?->name ? "Bayaran oleh {$resident->name}. " : '') . ($validated['notes'] ?? '')),
                'amount' => round((float) $validated['amount_paid'], 2),
                'entry_date' => $validated['paid_at'],
                'payment_method' => $validated['payment_method'],
                'reference_no' => 'KUT-' . $collection->id . '-' . $unit->unit_code,
                'receipt_path' => $receiptPath,
                'collection_payment_id' => $payment->id,
                'created_by' => $user->id,
            ]);
        });

        return back()->with('success', "Bayaran unit {$unit->unit_code} direkodkan & dimasukkan ke ledger secara automatik.");
    }

    public function destroyPayment(Request $request, BlockFeePayment $payment): RedirectResponse
    {
        $payment->loadMissing(['collection', 'unit', 'ledgerEntry']);
        $user = $request->user();
        abort_unless($user->canManageFinanceForBlock($payment->collection->block_id), 403);

        $unitCode = $payment->unit?->unit_code ?? '-';
        $receiptPath = $payment->receipt_path;

        DB::transaction(function () use ($payment) {
            BlockFinanceEntry::where('collection_payment_id', $payment->id)->delete();
            $payment->delete();
        });

        if ($receiptPath) {
            Storage::disk('local')->delete($receiptPath);
        }

        return back()->with('success', "Bayaran unit {$unitCode} dibatalkan dan rekod ledger berkaitan turut dipadam.");
    }
}
