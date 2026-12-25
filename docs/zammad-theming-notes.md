# Zammad Branding & Safe CSS Override Notes

> **Repository scope note:** This repository contains the standalone **KIoT Campus Student Help Desk** application (Laravel 12 API + Vue 3 SPA). It does **not** include a Zammad instance, `docker-compose.yml`, or Nginx configuration. The palette (`#0B1622`, `#F5B800`, `#FFFFFF`, `#F4F6F8`) and landing layout are applied directly to the Vue portal (`frontend/`).

If you also run Zammad separately via Docker Compose + Nginx, use the safe override options below so Zammad core remains untouched across upgrades:

## 1. Built-in Branding (Preferred — No Code Changes)

In Zammad, go to **Admin → Settings → Branding** to set:
- **Product Name** (shown in browser tabs and header)
- **Organization** (shown inside the UI and email footers)
- **Logo** (replaces the login page logo)

Click **Submit** to persist changes inside the database (survives container restarts and upgrades).

## 2. Why Direct CSS Volume Mounts Need Care in Docker

Official Zammad Docker images ship with **precompiled assets** (`assets:precompile`) baked into the image. Simply adding files under `app/assets/stylesheets/custom/` inside a running container will **not** take effect unless you rebuild a custom image that runs asset precompilation.

## 3. Safe External CSS Injection via Nginx Proxy

For lightweight palette tweaks (matching `#0B1622` / `#F5B800` / `#FFFFFF` / `#F4F6F8`) without modifying Zammad core:

```nginx
location / {
    proxy_pass http://zammad-railsserver:3000;
    proxy_set_header Accept-Encoding ""; # required for sub_filter on proxied HTML
    sub_filter '</head>' '<link rel="stylesheet" href="/portal-theme.css"></head>';
    sub_filter_once on;
}

location = /portal-theme.css {
    alias /etc/nginx/conf.d/portal-theme.css;
    add_header Content-Type text/css;
}
```

Example `/etc/nginx/conf.d/portal-theme.css`:

```css
:root {
  --kiot-navy: #0B1622;
  --kiot-amber: #F5B800;
  --kiot-slate: #F4F6F8;
  --kiot-white: #FFFFFF;
}

body {
  background-color: var(--kiot-slate);
  font-size: 16px;
  line-height: 1.6;
}

.btn--primary {
  background-color: var(--kiot-amber) !important;
  color: var(--kiot-navy) !important;
}
```

Also ensure `client_max_body_size 50M;` is configured on the Nginx server block if users upload large logos or attachments.

## 4. Layout / Template Overrides (Advanced)

If you must override an ERB template (for example, the Knowledge Base layout), bind-mount it **read-only** in `docker-compose.yml` under `zammad-railsserver` and re-check compatibility whenever upgrading Zammad versions.

## References
- Zammad Admin Documentation — Settings → Branding: https://admin-docs.zammad.org/en/latest/settings/branding.html
- Zammad Docker Compose Repository: https://github.com/zammad/zammad-docker-compose
