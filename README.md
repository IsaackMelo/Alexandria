# Alexandria

Plataforma de estudos de História para vestibulares e concursos (PHP, MySQL e serviço de IA em Python).
O passo a passo para rodar o sistema está no manual de implementação, entregue à parte.

## Contas de teste

Estas contas vêm em `database/dados_iniciais.sql`.

| E-mail | Senha | Tipo / plano |
|---|---|---|
| alexandria@alexandria.com | senha123 | ADM |
| camila.rodrigues@alexandria.com | camila2025 | ADM |
| marina.souza@gmail.com | marina2024 | aluno, Básico |
| joao.ferreira@hotmail.com | joaop2000 | aluno, Avançado |
| ana.lima@outlook.com | anabeatriz99 | aluno, Premium |
| rafael.costa@yahoo.com | rafael123 | aluno, Básico |
| murillo@gmail.com | Muuh!200 | aluno, sem plano |

O que cada plano libera: Básico (cursos, banco de questões e listas), Avançado (mais simulados e artigos
exclusivos) e Premium (mais a Alexandr.IA). Contas ADM veem tudo e acessam as telas de administração.

## Pagamentos de teste (Mercado Pago)

Com `ambiente` em `teste` no `config/credenciais.php`, nenhum valor é cobrado de verdade.

| Método | Dados |
|---|---|
| Cartão | Visa `4235 6477 2802 5682` (código `123`) ou Amex `3753 651535 56885` (código `1234`), validade `11/30`, CPF `12345678909` |
| Titular do cartão | `APRO` para aprovar ou `OTHE` para recusar |
| Pix e boleto | CPF `12345678909`; no teste o pagamento fica pendente, porque não é possível pagar de verdade |

## Rotas da API

Base: `http://localhost/Alexandria-main/api`. As rotas com acesso "token" pedem o cabeçalho
`Authorization: Bearer <token>`; o token vem de `POST /auth/login` com `{"email": "...", "senha": "..."}`.

| Método | Rota | Acesso |
|---|---|---|
| POST | `/auth/login`, `/auth/register`, `/auth/forgot-password`, `/auth/reset-password` | livre |
| POST | `/auth/logout` | token |
| GET/PUT/DELETE | `/me`; PUT `/me/password` | token |
| GET | `/planos`, `/planos/{id}` | livre |
| GET/DELETE | `/assinaturas/me` | token |
| POST | `/pagamentos/processar` | token |
| GET | `/pagamentos/{order_id}` | token |
| GET | `/conteudos`, `/conteudos/{id}`, `/conteudos/curso/{id}`, `/conteudos?busca=` | token, qualquer plano |
| POST/PUT/DELETE | `/conteudos`, `/questoes`; GET `/questoes` | token, ADM |
| GET | `/simulados`, `/simulados/{id}`; POST `/simulados/{id}/entregar` | token, Avançado ou Premium |
| POST | `/ia/chat`, `/ia/feedback` (`{"id_resultado": 1}`) | token, Premium |
| POST | `/contato` | livre |
