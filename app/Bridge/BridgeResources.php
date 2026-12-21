<?php

namespace App\Bridge;

use App\Models\Blog;
use App\Models\BrnSubmission;
use App\Models\Category;
use App\Models\ChatMessage;
use App\Models\Click;
use App\Models\ConsultationApplication;
use App\Models\ContactDraft;
use App\Models\ContactSubmission;
use App\Models\Event;
use App\Models\EventClick;
use App\Models\EventClickLog;
use App\Models\EventUpdateHistory;
use App\Models\Feedback;
use App\Models\PageVisit;
use App\Models\Payment;
use App\Models\PlaybookDownload;
use App\Models\QuizDraft;
use App\Models\QuizSubmission;
use App\Models\SalesBookDownload;
use App\Models\ScheduledSession;
use App\Models\Seat;
use App\Models\TrackedEvent;
use App\Models\UltimateFundingDownload;
use InvalidArgumentException;

/**
 * Registry of everything mirrored to the Marketing Engine
 * (sidebar "Content" + "Applications" modules only).
 *
 *  - model:        Eloquent model observed for changes
 *  - table:        source table (rows are sent raw, as stored)
 *  - push:         true = changes are pushed in real time via the outbox;
 *                  false = high-volume tracking data, pulled by the engine
 *  - files:        columns holding paths on the "public" disk; absolute
 *                  URLs are added under "_files"
 *  - translatable: content_translations are embedded under "_translations"
 *  - omit:         columns never sent (e.g. secrets such as booking tokens)
 */
final class BridgeResources
{
    public const RESOURCES = [
        // Content › Events
        'events' => ['model' => Event::class, 'table' => 'events', 'push' => true, 'files' => ['image'], 'translatable' => true],
        'seats' => ['model' => Seat::class, 'table' => 'seats', 'push' => true],
        'event_feedback' => ['model' => Feedback::class, 'table' => 'feedback', 'push' => true],
        'event_update_histories' => ['model' => EventUpdateHistory::class, 'table' => 'event_update_histories', 'push' => true],
        'event_clicks' => ['model' => EventClick::class, 'table' => 'event_clicks', 'push' => false],
        'event_click_logs' => ['model' => EventClickLog::class, 'table' => 'event_click_logs', 'push' => false],

        // Content › Resource Hub
        'blogs' => ['model' => Blog::class, 'table' => 'blogs', 'push' => true, 'files' => ['image_path', 'pdf_path'], 'translatable' => true],
        'categories' => ['model' => Category::class, 'table' => 'categories', 'push' => true, 'translatable' => true],

        // Content › Ebook downloads
        'playbook_downloads' => ['model' => PlaybookDownload::class, 'table' => 'playbook_downloads', 'push' => true],
        'sales_book_downloads' => ['model' => SalesBookDownload::class, 'table' => 'sales_book_downloads', 'push' => true],
        'ultimate_funding_downloads' => ['model' => UltimateFundingDownload::class, 'table' => 'ultimate_funding_downloads', 'push' => true],

        // Content › Contact submissions
        'contact_submissions' => ['model' => ContactSubmission::class, 'table' => 'contact_submissions', 'push' => true],

        // Applications › Consultations
        'consultation_applications' => ['model' => ConsultationApplication::class, 'table' => 'consultation_applications', 'push' => true],
        'consultation_payments' => ['model' => Payment::class, 'table' => 'payments', 'push' => true],
        'scheduled_sessions' => ['model' => ScheduledSession::class, 'table' => 'scheduled_sessions', 'push' => true],
        'chat_messages' => ['model' => ChatMessage::class, 'table' => 'chat_messages', 'push' => true],

        // Applications › BRN
        'brn_submissions' => ['model' => BrnSubmission::class, 'table' => 'brn_submissions', 'push' => true],

        // Applications › Readiness assessments
        'quiz_submissions' => ['model' => QuizSubmission::class, 'table' => 'quiz_submissions', 'push' => true, 'omit' => ['booking_token']],
        // Unfinished assessments and contact forms, saved step by step. The engine
        // lists them and turns abandoned ones with an email into CRM leads.
        'quiz_drafts' => ['model' => QuizDraft::class, 'table' => 'quiz_drafts', 'push' => true],
        'contact_drafts' => ['model' => ContactDraft::class, 'table' => 'contact_drafts', 'push' => true],

        // Applications › Click reports + Expansion guide (high volume → pull only)
        'page_visits' => ['model' => PageVisit::class, 'table' => 'page_visits', 'push' => false],
        'clicks' => ['model' => Click::class, 'table' => 'clicks', 'push' => false],
        'tracked_events' => ['model' => TrackedEvent::class, 'table' => 'tracked_events', 'push' => false],
    ];

    /**
     * @return array{model: class-string, table: string, push: bool, files?: list<string>, translatable?: bool, omit?: list<string>}
     */
    public static function get(string $resource): array
    {
        if (! isset(self::RESOURCES[$resource])) {
            throw new InvalidArgumentException("Unknown bridge resource [{$resource}].");
        }

        return self::RESOURCES[$resource];
    }

    public static function exists(string $resource): bool
    {
        return isset(self::RESOURCES[$resource]);
    }

    /**
     * @return list<string>
     */
    public static function keys(): array
    {
        return array_keys(self::RESOURCES);
    }

    public static function forModel(string $modelClass): ?string
    {
        foreach (self::RESOURCES as $key => $config) {
            if ($config['model'] === $modelClass) {
                return $key;
            }
        }

        return null;
    }

    /**
     * @return list<class-string>
     */
    public static function pushedModels(): array
    {
        return array_values(array_map(
            fn (array $config) => $config['model'],
            array_filter(self::RESOURCES, fn (array $config) => $config['push'])
        ));
    }
}
