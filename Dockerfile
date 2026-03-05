FROM caddy:2.11.1-alpine

COPY ./web-data/ /web-data/
COPY ./Caddyfile /etc/caddy/Caddyfile

COPY ./entrypoint.sh ./entrypoint.sh

# Caddy runs by default on port 80
EXPOSE 80

# The entrypont file substitutes environment variables in the
# HTML, css, and js files before starting Caddy.
CMD ["./entrypoint.sh"]
