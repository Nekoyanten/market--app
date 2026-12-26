FROM ubuntu:24.04

RUN apt-get update && DEBIAN_FRONTEND=noninteractive apt-get install -y --no-install-recommends \
        apache2 ca-certificates libapache2-mod-php8.3 php8.3-cli php8.3-gd php8.3-mbstring php8.3-pgsql tzdata \
    && a2enmod rewrite \
    && rm -rf /var/lib/apt/lists/*

COPY docker/market.ini /etc/php/8.3/apache2/conf.d/99-market.ini
COPY docker/market.conf /etc/apache2/sites-available/000-default.conf
RUN rm /etc/apache2/ports.conf && touch /etc/apache2/ports.conf \
    && ln -sf /dev/stderr /var/log/apache2/error.log && ln -sf /dev/stdout /var/log/apache2/access.log

WORKDIR /var/www/market
COPY . .

ENV PORT=80
CMD ["sh", "-c", "php bin/setup.php && exec apache2ctl -D FOREGROUND"]
