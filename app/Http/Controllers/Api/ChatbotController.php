<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ChatMessageResource;
use App\Models\ChatMessage;
use App\Models\Room;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ChatbotController extends Controller
{
    private array $faqResponses = [];
    private array $roomInfo = [];

    public function __construct()
    {
        $this->faqResponses = [
            'available_rooms' => [
                'keywords' => ['available', 'vacant', 'empty', 'free'],
                'response' => 'We have several rooms available for rent. You can browse our rooms in the Rooms tab to see all available options with their prices and amenities.',
            ],
            'rental_rates' => [
                'keywords' => ['price', 'cost', 'rate', 'rent', 'monthly'],
                'response' => 'Our rental rates vary depending on the room type and amenities. You can view all available rooms with their prices in the Rooms section of the app.',
            ],
            'reservation_process' => [
                'keywords' => ['reserve', 'booking', 'reservation', 'how to book'],
                'response' => 'To reserve a room: 1) Browse available rooms, 2) Select your preferred room, 3) Click "Reserve Now", 4) Fill in your reservation details, 5) Wait for admin approval.',
            ],
            'payment_methods' => [
                'keywords' => ['payment', 'pay', 'how to pay', 'method'],
                'response' => 'You can submit your payment through the Payments tab. Upload a photo of your receipt after paying at the payment center.',
            ],
            'house_rules' => [
                'keywords' => ['rules', 'policy', 'house rules', 'regulation'],
                'response' => 'Our boarding house rules include: paying rent on time, maintaining cleanliness, no loud music after 10 PM, no smoking inside the premises, and respecting other tenants.',
            ],
            'amenities' => [
                'keywords' => ['amenities', 'facilities', 'wifi', 'water', 'electricity'],
                'response' => 'Our rooms come with various amenities including WiFi, CCTV, parking, and 24/7 security. Specific amenities vary by room.',
            ],
            'contact' => [
                'keywords' => ['contact', 'help', 'support', 'owner'],
                'response' => 'For any concerns, you can message the admin through the app or contact our office during business hours.',
            ],
            'check_in' => [
                'keywords' => ['checkin', 'check in', 'move in', '入驻'],
                'response' => 'Check-in time is from 8 AM to 6 PM daily. Please bring a valid ID and your reservation confirmation.',
            ],
            'check_out' => [
                'keywords' => ['checkout', 'check out', 'move out'],
                'response' => 'Check-out time is before 12 PM. Please settle all outstanding payments before checking out.',
            ],
            'deposit' => [
                'keywords' => ['deposit', 'security'],
                'response' => 'A security deposit equivalent to one month rent is required upon move-in. This will be refunded upon successful checkout after room inspection.',
            ],
        ];
    }

    public function sendMessage(Request $request): JsonResponse
    {
        $request->validate([
            'message' => 'required|string|max:1000',
        ]);

        $userMessage = strtolower(trim($request->message));

        ChatMessage::create([
            'user_id' => $request->user()->id,
            'message' => $request->message,
            'sender_type' => 'user',
            'is_from_bot' => false,
        ]);

        $response = $this->generateResponse($userMessage);

        $chatMessage = ChatMessage::create([
            'user_id' => $request->user()->id,
            'message' => $request->message,
            'response' => $response,
            'sender_type' => 'bot',
            'is_from_bot' => true,
        ]);

        return response()->json([
            'success' => true,
            'data' => new ChatMessageResource($chatMessage),
        ]);
    }

    public function chatHistory(Request $request): JsonResponse
    {
        $messages = ChatMessage::where('user_id', $request->user()->id)
            ->orderBy('created_at', 'asc')
            ->paginate(50);

        return response()->json([
            'success' => true,
            'data' => ChatMessageResource::collection($messages),
            'meta' => [
                'current_page' => $messages->currentPage(),
                'last_page' => $messages->lastPage(),
                'per_page' => $messages->perPage(),
                'total' => $messages->total(),
            ],
        ]);
    }

    public function clearHistory(Request $request): JsonResponse
    {
        ChatMessage::where('user_id', $request->user()->id)->delete();

        return response()->json([
            'success' => true,
            'message' => 'Chat history cleared',
        ]);
    }

    private function generateResponse(string $message): string
    {
        foreach ($this->faqResponses as $faq) {
            foreach ($faq['keywords'] as $keyword) {
                if (str_contains($message, $keyword)) {
                    return $faq['response'];
                }
            }
        }

        if (str_contains($message, 'room')) {
            $availableCount = Room::available()->count();
            if ($availableCount > 0) {
                return "We currently have {$availableCount} room(s) available. Visit the Rooms tab to see our available options!";
            }
            return "I'm sorry, all our rooms are currently occupied. Please check back soon or contact the admin for updates.";
        }

        if (str_contains($message, 'hello') || str_contains($message, 'hi') || str_contains($message, 'hey')) {
            return "Hello! I'm BoardEase Assistant. How can I help you today? You can ask me about available rooms, rental rates, reservation process, or any other concerns.";
        }

        if (str_contains($message, 'thank')) {
            return "You're welcome! Is there anything else I can help you with?";
        }

        return "I'm not sure I understand your question. You can ask me about:\n• Available rooms\n• Rental rates\n• Reservation process\n• Payment methods\n• House rules\n• Contact information";
    }

    public function quickReplies(): JsonResponse
    {
        $quickReplies = [
            'What rooms are available?',
            'What are the rental rates?',
            'How do I reserve a room?',
            'How do I pay my rent?',
            'What are the house rules?',
        ];

        return response()->json([
            'success' => true,
            'data' => $quickReplies,
        ]);
    }
}
