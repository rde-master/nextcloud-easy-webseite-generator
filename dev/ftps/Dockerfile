FROM debian:trixie-slim
RUN apt-get update && apt-get install -y --no-install-recommends proftpd-core proftpd-mod-crypto openssl && rm -rf /var/lib/apt/lists/*
COPY proftpd.conf /etc/proftpd/proftpd.conf
COPY start.sh /start.sh
CMD ["sh", "/start.sh"]
