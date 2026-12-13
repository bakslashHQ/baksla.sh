#syntax=docker/dockerfile:1.4

# Versions
FROM dunglas/frankenphp:1-php8.4 AS frankenphp_upstream
FROM composer/composer:2-bin AS composer_upstream
FROM node:26-bookworm-slim AS node_upstream


# The different stages of this Dockerfile are meant to be built into separate images
# https://docs.docker.com/develop/develop-images/multistage-build/#stop-at-a-specific-build-stage
# https://docs.docker.com/compose/compose-file/#target


# Base FrankenPHP image
FROM frankenphp_upstream AS frankenphp_base

WORKDIR /app

# persistent / runtime deps
# hadolint ignore=DL3018,DL3008
RUN apt-get update && apt-get install -y --no-install-recommends \
		acl \
		file \
		gettext \
		git \
	&& rm -rf /var/lib/apt/lists/*

RUN set -eux; \
	install-php-extensions \
		apcu \
		intl \
		opcache \
		zip \
		imagick \
	;

###> recipes ###
###< recipes ###

COPY --link frankenphp/conf.d/app.ini $PHP_INI_DIR/conf.d/
COPY --link --chmod=755 frankenphp/docker-entrypoint.sh /usr/local/bin/docker-entrypoint
COPY --link frankenphp/Caddyfile /etc/caddy/Caddyfile

ENTRYPOINT ["docker-entrypoint"]

# https://getcomposer.org/doc/03-cli.md#composer-allow-superuser
ENV COMPOSER_ALLOW_SUPERUSER=1
ENV PATH="${PATH}:/root/.composer/vendor/bin"

COPY --from=composer_upstream --link /composer /usr/bin/composer

HEALTHCHECK --start-period=60s CMD curl -f http://localhost:2019/metrics || exit 1
CMD [ "frankenphp", "run", "--config", "/etc/caddy/Caddyfile" ]

# Dev FrankenPHP image
FROM frankenphp_base AS frankenphp_dev

ENV APP_ENV=dev XDEBUG_MODE=off
VOLUME /app/var/

RUN mv "$PHP_INI_DIR/php.ini-development" "$PHP_INI_DIR/php.ini"

RUN set -eux; \
	install-php-extensions \
		xdebug \
	;

COPY --link frankenphp/conf.d/app.dev.ini $PHP_INI_DIR/conf.d/

# Node.js 26 (copy from official node:26-bookworm-slim, glibc compatible)
COPY --from=node_upstream /usr/local/bin/node /usr/local/bin/node
COPY --from=node_upstream /usr/local/lib/node_modules /usr/local/lib/node_modules
RUN ln -s /usr/local/lib/node_modules/npm/bin/npm-cli.js /usr/local/bin/npm \
	&& ln -s /usr/local/lib/node_modules/npm/bin/npx-cli.js /usr/local/bin/npx

# Corepack is no longer shipped with Node.js 26, so pnpm is installed globally
RUN npm install -g pnpm@12.3.4

CMD [ "frankenphp", "run", "--config", "/etc/caddy/Caddyfile", "--watch" ]

# Prod FrankenPHP image, before the frontend assets are built
FROM frankenphp_base AS frankenphp_prod_base

ENV APP_ENV=prod
ENV FRANKENPHP_CONFIG="import worker.Caddyfile"

RUN mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"

COPY --link frankenphp/conf.d/app.prod.ini $PHP_INI_DIR/conf.d/
COPY --link frankenphp/worker.Caddyfile /etc/caddy/worker.Caddyfile

# prevent the reinstallation of vendors at every changes in the source code
COPY --link composer.* symfony.* ./
RUN set -eux; \
	composer install --no-cache --prefer-dist --no-dev --no-autoloader --no-scripts --no-progress

# copy sources
COPY --link . ./
RUN rm -Rf frankenphp/

RUN set -eux; \
	mkdir -p var/cache var/log; \
	composer dump-autoload --classmap-authoritative --no-dev; \
	composer dump-env prod; \
	composer run-script --no-dev post-install-cmd; \
	chmod +x bin/console; \
	bin/console cache:warmup; sync;

# Frontend assets builder
FROM node_upstream AS assets_builder

WORKDIR /app

RUN npm install -g pnpm@12.3.4

COPY --link package.json pnpm-lock.yaml ./
RUN pnpm install --frozen-lockfile

COPY --link vite.config.ts ./
COPY --link assets assets/
# cache:warmup writes this stylesheet from the css() calls of the templates, and assets/styles/app.css imports it
COPY --from=frankenphp_prod_base --link /app/var/ux_css/styles.css var/ux_css/styles.css

RUN pnpm build

# Prod FrankenPHP image
FROM frankenphp_prod_base AS frankenphp_prod

COPY --from=assets_builder --link /app/public/build public/build/

# warms up again so that the entrypoints of this build get cached
RUN bin/console cache:warmup; sync;
