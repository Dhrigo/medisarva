/**
 * SigNoz Frontend Monitoring
 * Tracks frontend errors, performance, and user interactions
 */

class SigNozFrontendMonitoring {
    constructor(config = {}) {
        this.apiEndpoint = config.apiEndpoint || '/api/track-frontend-metrics';
        this.serviceName = config.serviceName || 'laravel-klinik-app-frontend';
        this.enabled = config.enabled !== false;
        this.errorQueue = [];
        this.performanceMetrics = {};
        
        if (this.enabled) {
            this.init();
        }
    }
    
    /**
     * Initialize monitoring
     */
    init() {
        this.trackPageLoad();
        this.trackErrors();
        this.trackApiCalls();
        this.trackUserInteractions();
        this.trackPerformance();
        
        console.log('SigNoz Frontend Monitoring initialized');
    }
    
    /**
     * Track page load performance
     */
    trackPageLoad() {
        window.addEventListener('load', () => {
            if (window.performance && window.performance.timing) {
                const timing = window.performance.timing;
                const metrics = {
                    event_type: 'page_load',
                    navigation_start: timing.navigationStart,
                    dom_content_loaded: timing.domContentLoadedEventEnd - timing.navigationStart,
                    page_load_time: timing.loadEventEnd - timing.navigationStart,
                    time_to_first_byte: timing.responseStart - timing.navigationStart,
                    dom_interactive: timing.domInteractive - timing.navigationStart,
                    resource_loading: timing.loadEventStart - timing.domContentLoadedEventEnd,
                };
                
                this.sendMetric(metrics);
            }
        });
    }
    
    /**
     * Track JavaScript errors
     */
    trackErrors() {
        window.addEventListener('error', (event) => {
            const errorMetric = {
                event_type: 'javascript_error',
                message: event.message,
                filename: event.filename,
                lineno: event.lineno,
                colno: event.colno,
                error_type: event.error?.name || 'Error',
                stack: event.error?.stack || '',
                url: window.location.href,
                user_agent: navigator.userAgent,
                timestamp: new Date().toISOString(),
            };
            
            this.sendMetric(errorMetric);
            this.errorQueue.push(errorMetric);
        });
        
        // Track unhandled promise rejections
        window.addEventListener('unhandledrejection', (event) => {
            const errorMetric = {
                event_type: 'unhandled_rejection',
                message: event.reason?.message || String(event.reason),
                error_type: 'PromiseRejectionError',
                url: window.location.href,
                timestamp: new Date().toISOString(),
            };
            
            this.sendMetric(errorMetric);
            this.errorQueue.push(errorMetric);
        });
    }
    
    /**
     * Track API calls
     */
    trackApiCalls() {
        const originalFetch = window.fetch;
        
        window.fetch = async (...args) => {
            const startTime = performance.now();
            const url = args[0];
            const options = args[1] || {};
            
            try {
                const response = await originalFetch.apply(window, args);
                const duration = performance.now() - startTime;
                
                const metric = {
                    event_type: 'api_call',
                    method: options.method || 'GET',
                    url: typeof url === 'string' ? url : url.url,
                    status_code: response.status,
                    duration_ms: Math.round(duration),
                    success: response.ok,
                    timestamp: new Date().toISOString(),
                };
                
                this.sendMetric(metric);
                
                return response;
            } catch (error) {
                const duration = performance.now() - startTime;
                
                const metric = {
                    event_type: 'api_call_error',
                    method: options.method || 'GET',
                    url: typeof url === 'string' ? url : url.url,
                    error: error.message,
                    duration_ms: Math.round(duration),
                    timestamp: new Date().toISOString(),
                };
                
                this.sendMetric(metric);
                
                throw error;
            }
        };
    }
    
    /**
     * Track user interactions
     */
    trackUserInteractions() {
        // Track clicks
        document.addEventListener('click', (event) => {
            const target = event.target;
            
            if (target.tagName === 'BUTTON' || target.tagName === 'A') {
                const metric = {
                    event_type: 'user_interaction',
                    interaction_type: 'click',
                    element: target.tagName,
                    element_id: target.id || '',
                    element_class: target.className || '',
                    element_text: target.textContent?.substring(0, 50) || '',
                    url: window.location.href,
                    timestamp: new Date().toISOString(),
                };
                
                this.sendMetric(metric);
            }
        });
        
        // Track form submissions
        document.addEventListener('submit', (event) => {
            const form = event.target;
            
            const metric = {
                event_type: 'user_interaction',
                interaction_type: 'form_submit',
                form_id: form.id || '',
                form_name: form.name || '',
                url: window.location.href,
                timestamp: new Date().toISOString(),
            };
            
            this.sendMetric(metric);
        });
    }
    
    /**
     * Track performance metrics
     */
    trackPerformance() {
        // Track Core Web Vitals if available
        if ('web-vital' in window) {
            // LCP (Largest Contentful Paint)
            if ('PerformanceObserver' in window) {
                try {
                    const observer = new PerformanceObserver((list) => {
                        const entries = list.getEntries();
                        const lastEntry = entries[entries.length - 1];
                        
                        const metric = {
                            event_type: 'core_web_vital',
                            metric_type: 'LCP',
                            value: Math.round(lastEntry.renderTime || lastEntry.loadTime),
                            timestamp: new Date().toISOString(),
                        };
                        
                        this.sendMetric(metric);
                    });
                    
                    observer.observe({ entryTypes: ['largest-contentful-paint'] });
                } catch (e) {
                    // LCP not supported
                }
            }
        }
        
        // Track memory usage if available
        if (performance.memory) {
            setInterval(() => {
                const metric = {
                    event_type: 'memory_usage',
                    used_mb: Math.round(performance.memory.usedJSHeapSize / (1024 * 1024)),
                    limit_mb: Math.round(performance.memory.jsHeapSizeLimit / (1024 * 1024)),
                    usage_percent: Math.round((performance.memory.usedJSHeapSize / performance.memory.jsHeapSizeLimit) * 100),
                    timestamp: new Date().toISOString(),
                };
                
                this.sendMetric(metric);
            }, 30000); // Every 30 seconds
        }
    }
    
    /**
     * Send metric to backend
     */
    sendMetric(metric) {
        const payload = {
            service_name: this.serviceName,
            metric: metric,
            user_agent: navigator.userAgent,
            url: window.location.href,
            timestamp: new Date().toISOString(),
        };
        
        // Use sendBeacon for reliability
        if (navigator.sendBeacon) {
            navigator.sendBeacon(this.apiEndpoint, JSON.stringify(payload));
        } else {
            // Fallback to fetch
            fetch(this.apiEndpoint, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': this.getCsrfToken(),
                },
                body: JSON.stringify(payload),
                keepalive: true,
            }).catch(err => console.error('Failed to send metric:', err));
        }
    }
    
    /**
     * Get CSRF token
     */
    getCsrfToken() {
        return document.querySelector('meta[name="csrf-token"]')?.content || '';
    }
    
    /**
     * Get frontend health status
     */
    getHealthStatus() {
        return {
            errors_count: this.errorQueue.length,
            last_error: this.errorQueue[this.errorQueue.length - 1] || null,
            status: this.errorQueue.length === 0 ? 'healthy' : 'degraded',
            timestamp: new Date().toISOString(),
        };
    }
}

// Initialize on document ready
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => {
        window.sigNozMonitoring = new SigNozFrontendMonitoring({
            enabled: true,
            serviceName: 'laravel-klinik-app-frontend',
        });
    });
} else {
    window.sigNozMonitoring = new SigNozFrontendMonitoring({
        enabled: true,
        serviceName: 'laravel-klinik-app-frontend',
    });
}
