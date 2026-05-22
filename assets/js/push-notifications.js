/**
 * Push Notifications Manager
 * Handles subscription, permission, and notification management
 */

class PushNotificationManager {
    constructor() {
        this.vapidPublicKey = null;
        this.subscription = null;
        this.isSupported = 'serviceWorker' in navigator && 'PushManager' in window;
        this.permissionStatus = Notification.permission;
    }
    
    // Initialize push notifications
    async init() {
        if (!this.isSupported) {
            console.warn('🔔 Push notifications not supported');
            return false;
        }
        
        console.log('🔔 Initializing push notifications...');
        
        // Get VAPID public key from server
        await this.fetchVapidKey();
        
        // Check existing subscription
        await this.checkSubscription();
        
        return true;
    }
    
    // Fetch VAPID public key
    async fetchVapidKey() {
        try {
            const response = await fetch('/api/push-config.php');
            const data = await response.json();
            
            if (data.success && data.vapid_public_key) {
                this.vapidPublicKey = data.vapid_public_key;
                console.log('✅ VAPID key loaded');
            } else {
                console.warn('⚠️ VAPID key not configured');
            }
        } catch (error) {
            console.error('❌ Failed to fetch VAPID key:', error);
        }
    }
    
    // Check existing subscription
    async checkSubscription() {
        if (!this.isSupported) return;
        
        try {
            const registration = await navigator.serviceWorker.ready;
            const subscription = await registration.pushManager.getSubscription();
            
            if (subscription) {
                this.subscription = subscription;
                console.log('📫 Existing subscription found');
                
                // Sync with server
                await this.syncSubscription(subscription);
            } else {
                console.log('📭 No subscription found');
            }
        } catch (error) {
            console.error('❌ Failed to check subscription:', error);
        }
    }
    
    // Request notification permission
    async requestPermission() {
        if (!this.isSupported) {
            alert('Push notifications are not supported in your browser');
            return false;
        }
        
        if (this.permissionStatus === 'granted') {
            console.log('✅ Permission already granted');
            return true;
        }
        
        if (this.permissionStatus === 'denied') {
            alert('Notification permission was denied. Please enable it in your browser settings.');
            return false;
        }
        
        try {
            const permission = await Notification.requestPermission();
            this.permissionStatus = permission;
            
            if (permission === 'granted') {
                console.log('✅ Notification permission granted');
                return true;
            } else {
                console.log('❌ Notification permission denied');
                return false;
            }
        } catch (error) {
            console.error('❌ Permission request failed:', error);
            return false;
        }
    }
    
    // Subscribe to push notifications
    async subscribe() {
        if (!this.isSupported) return null;
        
        if (!this.vapidPublicKey) {
            console.error('❌ VAPID key not available');
            return null;
        }
        
        // Request permission first
        const hasPermission = await this.requestPermission();
        if (!hasPermission) return null;
        
        try {
            const registration = await navigator.serviceWorker.ready;
            
            // Subscribe to push manager
            const subscription = await registration.pushManager.subscribe({
                userVisibleOnly: true,
                applicationServerKey: this.urlBase64ToUint8Array(this.vapidPublicKey)
            });
            
            this.subscription = subscription;
            console.log('✅ Subscribed to push notifications');
            
            // Save subscription to server
            await this.saveSubscription(subscription);
            
            return subscription;
        } catch (error) {
            console.error('❌ Subscription failed:', error);
            return null;
        }
    }
    
    // Unsubscribe from push notifications
    async unsubscribe() {
        if (!this.subscription) {
            console.log('📭 No active subscription');
            return true;
        }
        
        try {
            // Unsubscribe from push manager
            await this.subscription.unsubscribe();
            
            // Delete from server
            await this.deleteSubscription();
            
            this.subscription = null;
            console.log('✅ Unsubscribed successfully');
            return true;
        } catch (error) {
            console.error('❌ Unsubscribe failed:', error);
            return false;
        }
    }
    
    // Save subscription to server
    async saveSubscription(subscription) {
        try {
            const response = await fetch('/api/push-subscription.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify({
                    action: 'subscribe',
                    subscription: subscription.toJSON(),
                    device: this.getDeviceInfo()
                })
            });
            
            const data = await response.json();
            
            if (data.success) {
                console.log('✅ Subscription saved to server');
                return true;
            } else {
                console.error('❌ Failed to save subscription:', data.message);
                return false;
            }
        } catch (error) {
            console.error('❌ Save subscription failed:', error);
            return false;
        }
    }
    
    // Sync subscription with server
    async syncSubscription(subscription) {
        try {
            const response = await fetch('/api/push-subscription.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify({
                    action: 'sync',
                    subscription: subscription.toJSON()
                })
            });
            
            const data = await response.json();
            
            if (data.success) {
                console.log('✅ Subscription synced');
            }
        } catch (error) {
            console.warn('⚠️ Sync failed:', error);
        }
    }
    
    // Delete subscription from server
    async deleteSubscription() {
        try {
            const response = await fetch('/api/push-subscription.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify({
                    action: 'unsubscribe',
                    endpoint: this.subscription.endpoint
                })
            });
            
            const data = await response.json();
            
            if (data.success) {
                console.log('✅ Subscription deleted from server');
            }
        } catch (error) {
            console.warn('⚠️ Delete failed:', error);
        }
    }
    
    // Get device information
    getDeviceInfo() {
        const ua = navigator.userAgent;
        let deviceType = 'desktop';
        
        if (/mobile/i.test(ua)) {
            deviceType = 'mobile';
        } else if (/tablet|ipad/i.test(ua)) {
            deviceType = 'tablet';
        }
        
        let browser = 'Unknown';
        if (/chrome/i.test(ua) && !/edge/i.test(ua)) {
            browser = 'Chrome';
        } else if (/firefox/i.test(ua)) {
            browser = 'Firefox';
        } else if (/safari/i.test(ua) && !/chrome/i.test(ua)) {
            browser = 'Safari';
        } else if (/edge/i.test(ua)) {
            browser = 'Edge';
        }
        
        return {
            name: `${browser} on ${deviceType}`,
            type: deviceType,
            browser: browser,
            userAgent: ua
        };
    }
    
    // Convert VAPID key
    urlBase64ToUint8Array(base64String) {
        const padding = '='.repeat((4 - base64String.length % 4) % 4);
        const base64 = (base64String + padding)
            .replace(/\-/g, '+')
            .replace(/_/g, '/');
        
        const rawData = window.atob(base64);
        const outputArray = new Uint8Array(rawData.length);
        
        for (let i = 0; i < rawData.length; ++i) {
            outputArray[i] = rawData.charCodeAt(i);
        }
        return outputArray;
    }
    
    // Test notification
    async testNotification() {
        if (!this.subscription) {
            alert('Please subscribe to notifications first');
            return;
        }
        
        try {
            const response = await fetch('/api/push-send.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify({
                    action: 'test',
                    endpoint: this.subscription.endpoint
                })
            });
            
            const data = await response.json();
            
            if (data.success) {
                console.log('✅ Test notification sent');
            } else {
                console.error('❌ Test failed:', data.message);
            }
        } catch (error) {
            console.error('❌ Test notification failed:', error);
        }
    }
}

// Create global instance
window.pushManager = new PushNotificationManager();

// Auto-initialize when page loads
window.addEventListener('load', () => {
    window.pushManager.init();
});

