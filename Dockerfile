# Dockerfile: monta a imagem do cliente que roda no Render
# o Render faz o build nos servidores dele (não precisa de Docker na máquina)

# imagem pronta com PHP 8.4 e o FrankenPHP (servidor web que já roda PHP)
FROM dunglas/frankenphp:1-php8.4-alpine

# pasta onde o cliente fica dentro do container
WORKDIR /app

# configurações de produção do PHP (erros não aparecem na tela, só no log)
RUN cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"

# configuração do servidor web
COPY Caddyfile /etc/caddy/Caddyfile

# só o que o site precisa; README, DESIGN.md etc. ficam de fora
COPY *.php ./
COPY css ./css
COPY layout ./layout
COPY telas ./telas

# porta padrão; o Render define a variável PORT dele e o Caddyfile usa essa
ENV PORT=80

CMD ["frankenphp", "run", "--config", "/etc/caddy/Caddyfile"]
