# Production Deployment & High-Performance Scaling Architecture
## The Bridge Co. HRIS Portal

### 1. Load Balancing & High Availability (Item 24)
```nginx
# /etc/nginx/conf.d/thebridge-upstream.conf
upstream hris_backend_cluster {
    least_conn; # or ip_hash for sticky sessions if needed
    server 10.0.1.11:8000 max_fails=3 fail_timeout=10s;
    server 10.0.1.12:8000 max_fails=3 fail_timeout=10s;
    keepalive 64;
}

server {
    listen 443 ssl http2;
    server_name portal.thebridgeco.com;

    # Brotli and Gzip Compression (Item 10)
    gzip on;
    gzip_vary on;
    gzip_proxied any;
    gzip_comp_level 6;
    gzip_types text/plain text/css application/json application/javascript text/xml application/xml application/xml+rss text/javascript image/svg+xml;

    # Static Assets Caching & CDN Colocation (Items 7, 23)
    location ~* \.(?:ico|css|js|gif|jpe?g|png|woff2?|eot|ttf|svg|webp|avif)$ {
        expires 6M;
        access_log off;
        add_header Cache-Control "public, max-age=15552000, immutable";
        add_header X-Content-Type-Options "nosniff";
    }

    # Reverse Proxy to App Cluster
    location /api/ {
        proxy_pass http://hris_backend_cluster;
        proxy_http_version 1.1;
        proxy_set_header Connection "";
        proxy_set_header Host $host;
        proxy_set_header X-Real-IP $remote_addr;
        proxy_set_header X-Forwarded-For $proxy_add_x_forwarded_for;
        proxy_set_header X-Forwarded-Proto $scheme;
        proxy_connect_timeout 5s;
        proxy_read_timeout 60s;
        proxy_send_timeout 60s;
    }
}
```

### 2. High-Performance Redis & Queue Worker (Items 8, 10, 22)
```ini
# Production .env configuration
APP_ENV=production
APP_DEBUG=false
CACHE_STORE=redis
QUEUE_CONNECTION=redis
SESSION_DRIVER=redis

REDIS_CLIENT=phpredis
REDIS_HOST=127.0.0.1
REDIS_PORT=6379
REDIS_DB=0
REDIS_CACHE_DB=1

# Supervisor Queue Worker:
# command=php /var/www/portal/backend/artisan queue:work redis --sleep=3 --tries=3 --max-time=3600
```
