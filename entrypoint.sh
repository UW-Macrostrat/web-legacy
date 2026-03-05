#!/usr/bin/env sh

# Copy web data over to the target directory
echo "Copying web data to /usr/share/caddy/"
rm -rf /usr/share/caddy/*
cp -r /web-data/* /usr/share/caddy/

macrostrat_domain=${MACROSTRAT_DOMAIN:-https://macrostrat.org}
tileserver_domain=${MACROSTRAT_TILESERVER_DOMAIN}

# Append https to the macrostrat_domain if it doesn't already have a protocol
if [ ! -z "$macrostrat_domain" ] && ! echo "$macrostrat_domain" | grep -qE '^https?://'; then
  macrostrat_domain="https://${macrostrat_domain}"
fi

# Do the same for the tileserver domain
if [ ! -z "$tileserver_domain" ] && ! echo "$tileserver_domain" | grep -qE '^https?://'; then
  tileserver_domain="https://${tileserver_domain}"
fi

# Set the tileserver domain from the macrostrat domain if it's not set
if [ ! -z "$macrostrat_domain" ] && [ -z "$tileserver_domain" ]; then
  # Set macrostrat_tileserver_domain from macrostrat_domain
  # Get the domain without the protocol
  base_domain=$(echo "$macrostrat_domain" | sed -E 's#^https?://##')
  protocol=$(echo "$macrostrat_domain" | sed -E 's#^(https?://).*#\1#')
  # Re-add the protocol
  tileserver_domain="${protocol}tiles.${base_domain}"
fi

echo "Updating URLs..."
echo "MACROSTRAT_DOMAIN=$macrostrat_domain"
echo "MACROSTRAT_TILESERVER_DOMAIN=$tileserver_domain"

# Get escaped version of the URL for use in sed
escaped_macrostrat_url=$(printf '%s\n' "$macrostrat_domain" | sed -e 's/[\/&]/\\&/g')
escaped_tileserver_url=$(printf '%s\n' "$tileserver_domain" | sed -e 's/[\/&]/\\&/g')

# Find and replace macrostrat.org with dev.macrostrat.org in html, js, and css files
find /usr/share/caddy/ \
  -type f \( -name "*.html" -o -name "*.js" -o -name "*.css" \) \
  -exec sed -i "s/https:\/\/macrostrat.org/${escaped_macrostrat_url}/g" {} \;

find /usr/share/caddy/ \
  -type f \( -name "*.html" -o -name "*.js" -o -name "*.css" \) \
  -exec sed -i "s/https:\/\/tiles.macrostrat.org/${escaped_tileserver_url}/g" {} \;

# Sift uses an old signature for localhost:5000, so we also need to replace that
find /usr/share/caddy/sift \
  -type f \( -name "*.html" -o -name "*.js" -o -name "*.css" \) \
  -exec sed -i "s/http:\/\/localhost:5000/${escaped_macrostrat_url}/g" {} \;


# Find and replace MAPBOX_ACCESS_TOKEN
mapbox_token=$MAPBOX_ACCESS_TOKEN
if [ -z "$mapbox_token" ]; then
  echo "MAPBOX_ACCESS_TOKEN is not set. Please set it as an environment variable."
  exit 1
fi

echo "Replacing MAPBOX_ACCESS_TOKEN in JavaScript files..."
find /usr/share/caddy/ \
  -type f -name "*.js" \
  -exec sed -i "s/{{MAPBOX_ACCESS_TOKEN}}/${mapbox_token}/g" {} \;

echo "Starting caddy server"
# Start Caddy
caddy run --config /etc/caddy/Caddyfile --adapter caddyfile
