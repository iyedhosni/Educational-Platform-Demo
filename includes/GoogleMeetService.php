<?php

require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../config/config.php';

use Google\Client;
use Google\Service\Calendar;
use Google\Service\Calendar\Event;
use Google\Service\Calendar\EventDateTime;

class GoogleMeetService {
    private $client;
    private $calendar;
    private $refreshToken;
    
    public function __construct() {
        $this->client = new Client();
        $this->setupClient();
        $this->calendar = new Calendar($this->client);
    }
    
    private function setupClient() {
        $this->client->setApplicationName('Educational Platform');
        $this->client->setScopes([
            'https://www.googleapis.com/auth/calendar',
            'https://www.googleapis.com/auth/calendar.events'
        ]);
        $this->client->setAuthConfig(__DIR__ . '/../admin/assets/google-credentials.json');
        $this->client->setAccessType('offline');
        $this->client->setPrompt('select_account consent');
        
        // Set redirect URI based on current domain
        $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
        $redirectUri = $protocol . '://' . $host . '/admin/google-auth-setup.php';
        $this->client->setRedirectUri($redirectUri);
        
        // Load refresh token from database
        $this->loadRefreshToken();
    }
    
    private function loadRefreshToken() {
        global $db;
        try {
            $tokenData = $db->fetchOne("SELECT refresh_token FROM platform_settings WHERE setting_key = 'google_refresh_token'");
            if ($tokenData && $tokenData['refresh_token']) {
                $this->refreshToken = $tokenData['refresh_token'];
                $this->client->refreshToken($this->refreshToken);
            }
        } catch (Exception $e) {
            error_log("Error loading refresh token: " . $e->getMessage());
        }
    }
    
    public function isAuthenticated() {
        return !empty($this->refreshToken) && $this->client->getAccessToken();
    }
    
    public function getAuthUrl() {
        return $this->client->createAuthUrl();
    }
    
    public function authenticate($authCode) {
        try {
            $accessToken = $this->client->fetchAccessTokenWithAuthCode($authCode);
            
            if (array_key_exists('error', $accessToken)) {
                throw new Exception($accessToken['error_description']);
            }
            
            $this->client->setAccessToken($accessToken);
            
            // Store refresh token in database
            if (isset($accessToken['refresh_token'])) {
                $this->storeRefreshToken($accessToken['refresh_token']);
            }
            
            return true;
        } catch (Exception $e) {
            error_log("Authentication error: " . $e->getMessage());
            throw $e;
        }
    }
    
    private function storeRefreshToken($refreshToken) {
        global $db;
        try {
            $this->refreshToken = $refreshToken;
            $db->query("INSERT INTO platform_settings (setting_key, setting_value, description) VALUES ('google_refresh_token', ?, 'Google OAuth refresh token')
                       ON DUPLICATE KEY UPDATE setting_value = ?, updated_at = NOW()", 
                       [$refreshToken, $refreshToken]);
        } catch (Exception $e) {
            error_log("Error storing refresh token: " . $e->getMessage());
        }
    }
    
    public function createMeetingEvent($title, $description, $startTime, $durationMinutes, $levelId = null, $subjectId = null) {
        try {
            $startDateTime = new EventDateTime();
            $startDateTime->setDateTime($startTime);
            $startDateTime->setTimeZone('UTC');
            
            $endDateTime = new EventDateTime();
            $endDateTime->setDateTime(date('c', strtotime($startTime) + ($durationMinutes * 60)));
            $endDateTime->setTimeZone('UTC');
            
            $event = new Event([
                'summary' => $title,
                'description' => $description,
                'start' => $startDateTime,
                'end' => $endDateTime,
                'conferenceData' => [
                    'createRequest' => [
                        'requestId' => uniqid('meet_'),
                        'conferenceSolutionKey' => [
                            'type' => 'hangoutsMeet'
                        ]
                    ]
                ],
                'reminders' => [
                    'useDefault' => false,
                    'overrides' => [
                        ['method' => 'email', 'minutes' => 24 * 60], // 1 day before
                        ['method' => 'popup', 'minutes' => 60] // 1 hour before
                    ]
                ]
            ]);
            
            $createdEvent = $this->calendar->events->insert('primary', $event, [
                'conferenceDataVersion' => 1,
                'sendUpdates' => 'none'
            ]);
            
            return [
                'event_id' => $createdEvent->getId(),
                'meet_link' => $createdEvent->getConferenceData()->getEntryPoints()[0]->getUri(),
                'calendar_id' => 'primary'
            ];
            
        } catch (Exception $e) {
            error_log("Error creating meeting event: " . $e->getMessage());
            throw new Exception("Failed to create Google Meet event: " . $e->getMessage());
        }
    }
    
    public function updateMeetingEvent($eventId, $data) {
        try {
            $event = $this->calendar->events->get('primary', $eventId);
            
            if (isset($data['title'])) {
                $event->setSummary($data['title']);
            }
            
            if (isset($data['description'])) {
                $event->setDescription($data['description']);
            }
            
            if (isset($data['startTime'])) {
                $startDateTime = new EventDateTime();
                $startDateTime->setDateTime($data['startTime']);
                $startDateTime->setTimeZone('UTC');
                $event->setStart($startDateTime);
                
                if (isset($data['durationMinutes'])) {
                    $endDateTime = new EventDateTime();
                    $endDateTime->setDateTime(date('c', strtotime($data['startTime']) + ($data['durationMinutes'] * 60)));
                    $endDateTime->setTimeZone('UTC');
                    $event->setEnd($endDateTime);
                }
            }
            
            $updatedEvent = $this->calendar->events->update('primary', $eventId, $event);
            
            return [
                'event_id' => $updatedEvent->getId(),
                'meet_link' => $updatedEvent->getConferenceData() ? 
                    $updatedEvent->getConferenceData()->getEntryPoints()[0]->getUri() : null
            ];
            
        } catch (Exception $e) {
            error_log("Error updating meeting event: " . $e->getMessage());
            throw new Exception("Failed to update Google Meet event: " . $e->getMessage());
        }
    }
    
    public function cancelMeeting($eventId) {
        try {
            $this->calendar->events->delete('primary', $eventId);
            return true;
        } catch (Exception $e) {
            error_log("Error canceling meeting: " . $e->getMessage());
            throw new Exception("Failed to cancel Google Meet: " . $e->getMessage());
        }
    }
    
    public function getMeetingDetails($eventId) {
        try {
            $event = $this->calendar->events->get('primary', $eventId);
            
            return [
                'event_id' => $event->getId(),
                'title' => $event->getSummary(),
                'description' => $event->getDescription(),
                'meet_link' => $event->getConferenceData() ? 
                    $event->getConferenceData()->getEntryPoints()[0]->getUri() : null,
                'start_time' => $event->getStart()->getDateTime(),
                'end_time' => $event->getEnd()->getDateTime(),
                'status' => $event->getStatus()
            ];
            
        } catch (Exception $e) {
            error_log("Error getting meeting details: " . $e->getMessage());
            throw new Exception("Failed to get meeting details: " . $e->getMessage());
        }
    }
    
    public function generateAccessCode() {
        return bin2hex(random_bytes(16));
    }
}
