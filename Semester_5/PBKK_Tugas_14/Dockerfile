FROM php:8.3-apache
RUN apt-get update && apt-get install -y --no-install-recommends libicu-dev libzip-dev libpng-dev libjpeg62-turbo-dev libfreetype6-dev mariadb-client \
 && docker-php-ext-configure gd --with-freetype --with-jpeg \
 && docker-php-ext-install intl mysqli gd zip \
 && a2enmod rewrite \
 && sed -ri 's!/var/www/html!/var/www/html/public!g' /etc/apache2/sites-available/000-default.conf \
 && sed -ri 's/AllowOverride None/AllowOverride All/' /etc/apache2/apache2.conf \
 && printf 'upload_max_filesize=4M\npost_max_size=8M\ndate.timezone=Asia/Jakarta\n' > /usr/local/etc/php/conf.d/tiketin.ini \
 && rm -rf /var/lib/apt/lists/*
COPY docker/entrypoint.sh /usr/local/bin/tiketin-entrypoint
WORKDIR /var/www/html
ENTRYPOINT ["tiketin-entrypoint"]
CMD ["apache2-foreground"]
