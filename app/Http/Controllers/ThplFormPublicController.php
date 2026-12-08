<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\ThplForm;
use App\Models\ThplFormResponse;
use App\Mail\FormSubmissionNotification;
use Illuminate\Support\Facades\Mail;

class ThplFormPublicController extends Controller
{
    public function show($slug)
    {
        $form = ThplForm::where('slug', $slug)->firstOrFail();
        
        // Hide sensitive info if any, we just need fields_json and campaign_name
        return response()->json([
            'campaign_name' => $form->campaign_name,
            'description' => $form->description,
            'header_image' => $form->header_image,
            'header_image_url' => $form->header_image_url,
            'slug' => $form->slug,
            'fields_json' => $form->fields_json,
        ]);
    }

    public function submit(Request $request, $slug)
    {
        $form = ThplForm::where('slug', $slug)->firstOrFail();

        // Support both application/json array and multipart/form-data string
        $rawData = $request->input('data_json');
        if (is_string($rawData)) {
            $data = json_decode($rawData, true) ?: [];
        } elseif (is_array($rawData)) {
            $data = $rawData;
        } else {
            $data = [];
        }

        if (empty($data) && !$request->hasFile('file_attachments')) {
            return response()->json(['message' => 'The data json field is required.'], 422);
        }

        // Process file attachments if present
        if ($request->hasFile('file_attachments')) {
            foreach ($request->file('file_attachments') as $fieldKey => $file) {
                if ($file && $file->isValid()) {
                    // Store file in public disk under form_submissions directory
                    $path = $file->store('form_submissions', 'public');
                    $originalName = $file->getClientOriginalName();
                    $size = $file->getSize();
                    $url = str_contains(request()->getHost(), 'dpremiumhomes.com')
                        ? 'https://api.dpremiumhomes.com/storage/' . $path
                        : asset('storage/' . $path);

                    $data[$fieldKey] = [
                        'type' => 'file',
                        'name' => $originalName,
                        'path' => $path,
                        'url' => $url,
                        'size' => $size,
                    ];
                }
            }
        }

        // Save the visitor's submission
        $response = ThplFormResponse::create([
            'thpl_form_id' => $form->id,
            'data_json' => $data,
            'is_exported' => false,
        ]);

        // Find the Notification Email field
        $notificationEmails = [];

        foreach ($form->fields_json ?? [] as $field) {
            if (($field['type'] ?? null) !== 'notification_email') {
                continue;
            }

            $emails = $field['recipients'] ?? [];
            if (!is_array($emails)) {
                continue;
            }

            foreach ($emails as $email) {
                if (
                    is_string($email) &&
                    filter_var($email, FILTER_VALIDATE_EMAIL)
                ) {
                    $notificationEmails[] = $email;
                }
            }
        }

        // Remove duplicate emails
        $notificationEmails = array_values(
            array_unique($notificationEmails)
        );

        // Send notification
        if (!empty($notificationEmails)) {
            try {
                Mail::mailer('form_smtp')
                    ->to($notificationEmails)
                    ->send(
                        new FormSubmissionNotification(
                            $form,
                            $response
                        )
                    );
            } catch (\Exception $e) {
                // Log mail sending failure without breaking form submission
                \Illuminate\Support\Facades\Log::error('Form submission email failed: ' . $e->getMessage());
            }
        }

        return response()->json([
            'message' => 'Response submitted successfully',
            'response_id' => $response->id,
        ], 201);
    }
}
