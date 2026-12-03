# CI image for the php and e2e jobs: playwright (node + chromium, ubuntu noble) with PHP 8.4 and Composer.
# Keep the tag in sync with playwright in package-lock.json. Rebuilt by the ci-image job when this file changes.
FROM mcr.microsoft.com/playwright:v1.61.1-noble
COPY .gitlab/sury-php.gpg /usr/share/keyrings/sury-php.gpg
RUN echo "deb [signed-by=/usr/share/keyrings/sury-php.gpg] https://packages.sury.org/php/ noble main" > /etc/apt/sources.list.d/sury-php.list \
 && apt-get update -qq \
 && apt-get install -yqq --no-install-recommends ca-certificates git unzip php8.4-cli php8.4-zip php8.4-intl php8.4-bcmath php8.4-sqlite3 php8.4-mbstring php8.4-xml php8.4-curl \
 && rm -rf /var/lib/apt/lists/* \
 && php -r "copy('https://getcomposer.org/installer', 'composer-setup.php');" \
 && php composer-setup.php --quiet --install-dir=/usr/local/bin --filename=composer \
 && rm composer-setup.php
