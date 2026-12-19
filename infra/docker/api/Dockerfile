# Image de développement de l'API Laravel (PHP 8.4).
FROM php:8.4-cli-bookworm

RUN apt-get update \
    && apt-get install -y --no-install-recommends git unzip libpq-dev libicu-dev libzip-dev \
    && docker-php-ext-install pdo_pgsql pgsql intl zip bcmath pcntl opcache \
    && pecl install redis \
    && docker-php-ext-enable redis \
    && rm -rf /var/lib/apt/lists/*

# OPcache aussi pour le serveur intégré : sous Windows/macOS, relire les fichiers PHP
# à chaque requête depuis le dossier partagé coûte plusieurs secondes.
RUN { echo 'opcache.enable=1'; echo 'opcache.enable_cli=1'; echo 'opcache.validate_timestamps=1'; \
      echo 'opcache.revalidate_freq=1'; echo 'opcache.max_accelerated_files=20000'; \
      echo 'opcache.memory_consumption=192'; } > /usr/local/etc/php/conf.d/opcache-dev.ini

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /app
