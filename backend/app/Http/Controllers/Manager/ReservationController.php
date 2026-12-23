<?php

namespace App\Http\Controllers\Manager;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateReservationRequest;
use App\Http\Requests\UpdateReservtionStatusRequest;
use App\Services\ReservationService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use InvalidArgumentException;

class ReservationController extends Controller
{
    public function updateStatus(UpdateReservtionStatusRequest $request, ReservationService $service, int $reservationId)
    {
        $validated = $request->validated();
        try
        {
            $reservation = $service->updateReservationStatus($reservationId, $validated['status']);
            return response()->json(
                [
                    'message' => 'Reservation status updated successfully.',
                    'reservation' => $reservation
                ]
            );
        }
        catch(InvalidArgumentException $ex)
        {
            return response()->json([
                'message' => $ex->getMessage()
            ], 422);
        }
        catch(ModelNotFoundException $ex)
        {
            return response()->json([
                'message' => 'Reservation not found.'
            ], 404);
        }
    }
}
