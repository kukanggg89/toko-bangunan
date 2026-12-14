<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Owner\Concerns\RespondsToOwnerActions;
use App\Http\Requests\Owner\BuyerIndexRequest;
use App\Http\Requests\Owner\BuyerStatusRequest;
use App\Services\Owner\OwnerBuyerService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BuyerController extends Controller
{
    use RespondsToOwnerActions;

    public function index(BuyerIndexRequest $request, OwnerBuyerService $buyers): View
    {
        $filters = $request->validated();

        return view('owner.buyers.index', [
            'buyers' => $buyers->list($filters),
            'filters' => $filters,
        ]);
    }

    public function show(OwnerBuyerService $buyers, int $id): View
    {
        $result = $buyers->detail($id);

        return view('owner.buyers.show', [
            'buyer' => $result['buyer'],
            'orders' => $result['orders'],
        ]);
    }

    public function resetPassword(Request $request, OwnerBuyerService $buyers, int $id): JsonResponse|RedirectResponse
    {
        return $this->ownerAction($request, fn (): array => [
            'message' => 'Password sementara dibuat.',
            'password' => $buyers->resetPassword($id),
        ], 'Password sementara dibuat.');
    }

    public function status(BuyerStatusRequest $request, OwnerBuyerService $buyers, int $id): JsonResponse|RedirectResponse
    {
        $isActive = (bool) $request->validated('is_active');

        return $this->ownerAction(
            $request,
            fn () => $buyers->setActive($id, $isActive),
            $isActive ? 'Akun diaktifkan lagi.' : 'Akun dinonaktifkan. Sesi pembeli diakhiri.',
        );
    }

    public function destroy(Request $request, OwnerBuyerService $buyers, int $id): JsonResponse|RedirectResponse
    {
        return $this->ownerAction(
            $request,
            function () use ($buyers, $id): array {
                $buyers->delete($id);

                return ['redirect' => route('owner.buyers.index')];
            },
            'Akun dihapus. Riwayat pesanan tetap tersimpan.',
        );
    }
}
