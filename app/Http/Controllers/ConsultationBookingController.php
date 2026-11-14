<?php

namespace App\Http\Controllers;

use App\Models\ConsultationBooking;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class ConsultationBookingController extends Controller
{
    /**
     * Create a new consultation booking
     */
    public function createConsultancyBooking(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name'    => 'required|string|max:255',
            'phone'   => 'required|string|max:50',
            'time'    => 'required|string|max:50',
            'date'    => 'required|string|max:50',
            'email'   => 'nullable|email|max:255',
            'subject' => 'nullable|string|max:255',
            'message' => 'nullable|string',
        ]);

        $booking = ConsultationBooking::create($validated);

        return response()->json([
            'success' => true,
            'message' => 'Consultation booking created successfully.',
            'data'    => $booking,
        ], 201);
    }

    /**
     * Get consultation bookings with search filter & pagination
     */
    public function getConsultancyBooking(Request $request): JsonResponse
    {
        $query = ConsultationBooking::query();

        // Search filter (name, phone, email, subject, message)
        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('subject', 'like', "%{$search}%")
                  ->orWhere('message', 'like', "%{$search}%");
            });
        }

        // Filter by specific date if provided
        if ($date = $request->input('date')) {
            $query->where('date', $date);
        }

        $limit = (int) $request->input('limit', 10);
        $page  = (int) $request->input('page', 1);

        $total = $query->count();
        $totalPage = $limit > 0 ? (int) ceil($total / $limit) : 1;

        $bookings = $query->latest()
            ->skip(($page - 1) * $limit)
            ->take($limit)
            ->get();

        return response()->json([
            'success'   => true,
            'message'   => 'Consultation bookings retrieved successfully.',
            'data'      => $bookings,
            'total'     => $total,
            'page'      => $page,
            'limit'     => $limit,
            'totalPage' => $totalPage,
        ], 200);
    }
}
