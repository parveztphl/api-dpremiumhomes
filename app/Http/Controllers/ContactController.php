<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;

class ContactController extends Controller
{
    private function getContactsPath(): string
    {
        return storage_path('app/json/contacts.json');
    }

    private function loadContacts(): array
    {
        $path = $this->getContactsPath();
        if (!File::exists($path)) return [];
        $contacts = json_decode(File::get($path), true) ?? [];
        // Normalize: ensure every entry has an integer 'id'
        $nextId = 1;
        foreach ($contacts as &$c) {
            if (!isset($c['id']) || !is_numeric($c['id'])) {
                $c['id'] = $nextId;
            }
            $c['id'] = (int) $c['id'];
            $nextId = max($nextId, $c['id']) + 1;
        }
        return $contacts;
    }

    private function saveContacts(array $contacts): void
    {
        $dir = dirname($this->getContactsPath());
        if (!File::isDirectory($dir)) File::makeDirectory($dir, 0755, true);
        File::put($this->getContactsPath(), json_encode(array_values($contacts), JSON_PRETTY_PRINT));
    }

    /**
     * GET /api/admin/get-all-contacts
     */
    public function getAllContacts(): \Illuminate\Http\JsonResponse
    {
        $contacts = $this->loadContacts();
        // Sort newest first
        usort($contacts, fn($a, $b) => strtotime($b['created_at'] ?? 0) - strtotime($a['created_at'] ?? 0));
        return response()->json(['success' => true, 'contacts' => $contacts]);
    }

    /**
     * DELETE /api/admin/delete-contact
     */
    public function deleteContact(Request $request, $id = null): \Illuminate\Http\JsonResponse
    {
        $id = $id ?? $request->input('id');
        if (!$id) return response()->json(['success' => false, 'message' => 'Contact ID required.'], 422);

        $contacts = $this->loadContacts();
        $contacts = array_filter($contacts, fn($c) => ($c['id'] ?? null) != $id);
        $this->saveContacts($contacts);

        return response()->json(['success' => true, 'message' => 'Contact deleted.']);
    }

    /**
     * POST /api/contact.php — Handle contact form submission
     */
    public function handleContact(Request $request)
    {
        $name = $request->input('name', '');
        $email = $request->input('email', '');
        $phone = $request->input('phone', '');
        $message = $request->input('message', '');
        $subject = $request->input('subject', '');
        $propertyId = $request->input('property_id', '');
        $propertyName = $request->input('property_name', '');
        $source = $request->input('source', 'contact_page');

        if (!$name || !$email || !$message) {
            return response()->json([
                "success" => false,
                "message" => "Name, email and message are required!"
            ]);
        }

        $contacts = $this->loadContacts();

        $contacts[] = [
            'id' => count($contacts) > 0 ? (int) max(array_map('intval', array_column($contacts, 'id'))) + 1 : 1,
            'name' => $name,
            'email' => $email,
            'phone' => $phone,
            'subject' => $subject,
            'message' => $message,
            'property_id' => $propertyId,
            'property_name' => $propertyName,
            'source' => $source,
            'created_at' => date('Y-m-d H:i:s'),
        ];

        $this->saveContacts($contacts);

        return response()->json([
            "success" => true,
            "message" => "Your message has been sent successfully. We will get back to you soon."
        ]);
    }
}
