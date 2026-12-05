# Dockerfile: monta a imagem do cliente que roda no Render
# o Render faz o build nos servidores dele (não precisa de Docker na máquina)

# imagem pronta com PHP 8.4 e o FrankenPHP (servidor web que já roda PHP)
FROM dunglas/frankenphp:1-php8.4-alpine

# pasta onde o cliente fica dentro do container
WORKDIR /app

# configurações de produção do PHP (erros não aparecem na tela, só no log)
RUN cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"

# a imagem marca o frankenphp com uma permissão extra (usar as portas 80/443 sem ser root)
# o Render não deixa rodar programa com essa marca ("frankenphp: Operation not permitted")
# copiar o arquivo cria um novo, sem a marca; aqui não faz falta, porque o Render usa a porta 10000
RUN cp /usr/local/bin/frankenphp /tmp/frankenphp \
 && mv /tmp/frankenphp /usr/local/bin/frankenphp \
 && chmod 755 /usr/local/bin/frankenphp

# configuração do servidor web
COPY Caddyfile /etc/caddy/Caddyfile

# só o que o site precisa; README, DESIGN.md etc. ficam de fora
COPY *.php ./
COPY css ./css
COPY layout ./layout
COPY telas ./telas

# porta em que o servidor escuta (10000 é a padrão do Render; se ele definir PORT, vale a dele)
ENV PORT=10000

CMD ["frankenphp", "run", "--config", "/etc/caddy/Caddyfile"]
