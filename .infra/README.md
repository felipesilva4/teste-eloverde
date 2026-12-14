# Docker para o desafio original

Na raiz do projeto, use `bash up.sh` para subir o Laravel, o MySQL e o MySQL Workbench. Use `bash down.sh` para derrubar os serviços e preservar os volumes. O primeiro start também instala as dependências, aplica as migrations e popula o banco.

- Laravel em `http://localhost:8089`.
- MySQL Workbench em `https://localhost:3010`, com certificado autoassinado. Conecte ao host `db`, porta `3306`, com os dados de `.infra/.env.example` ou `.infra/.env`.

Os testes originais rodam em SQLite em memória. A suíte é executada sob demanda porque a implementação do desafio ainda está em aberto.

```bash
docker compose -f .infra/compose.yaml exec -T php php artisan test
```
