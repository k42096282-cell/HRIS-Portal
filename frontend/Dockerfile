# ============================================================
# Portal HRIS — Vue 3 / Vite Frontend
# Multi-stage build: npm build → Nginx static serving
# ============================================================

# ── Stage 1: Build the Vue SPA ──────────────────────────────
FROM node:22-alpine AS builder

WORKDIR /app

# Install dependencies first (cache-friendly)
COPY package.json package-lock.json ./
RUN npm ci --frozen-lockfile

# Copy source and build
COPY . .

# VITE_API_URL is intentionally left as /api/v1 so Nginx proxies it
# Override at build time via --build-arg if needed:
#   docker build --build-arg VITE_API_URL=https://api.yourdomain.com/api/v1 .
ARG VITE_API_URL=/api/v1
ENV VITE_API_URL=${VITE_API_URL}

RUN npm run build

# ── Stage 2: Nginx serving ───────────────────────────────────
FROM nginx:1.27-alpine AS production

LABEL maintainer="The Bridge Holding Co. <it@thebridgeco.com>"
LABEL description="Portal HRIS — Vue 3 SPA served by Nginx"

# Remove default Nginx config
RUN rm /etc/nginx/conf.d/default.conf

# Custom Nginx config for SPA + reverse proxy to Laravel
COPY docker/nginx/spa.conf /etc/nginx/conf.d/app.conf

# Copy the built Vue SPA
COPY --from=builder /app/dist /usr/share/nginx/html

EXPOSE 80

CMD ["nginx", "-g", "daemon off;"]
