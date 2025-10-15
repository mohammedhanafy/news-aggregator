FROM nginx:1.27

WORKDIR /workspace

ENV TZ=UTC

RUN apt-get update && apt-get install -y curl && rm -rf /var/lib/apt/lists/*

COPY ./infra/docker/nginx/*.conf /etc/nginx/conf.d/
