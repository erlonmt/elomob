# ELOMOB · Site e API (Laravel)

API REST do ELOMOB: rede de transporte do Recife, planejador de trajetos com
acessibilidade e integração tarifária, contas e favoritos. Banco PostgreSQL 16+
com PostGIS; autenticação por token com Laravel Sanctum.

## Requisitos

- PHP 8.4.1+ com as extensões `pdo_pgsql`, `mbstring`, `openssl`, `intl`, `fileinfo` e `zip`
- Composer 2
- Node.js 24 e npm
- PostgreSQL 16+ com PostGIS 3
- Para a suíte de testes, habilite também `pdo_sqlite`.

## Primeira execução

```bash
composer install
cp .env.example .env
php artisan key:generate
```

No PowerShell, use `Copy-Item .env.example .env` na primeira instalação.
Se o ambiente já estiver configurado, reutilize o `.env` e a chave existente.

No `.env`, aponte para o PostgreSQL:

```dotenv
DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=elomob
DB_USERNAME=elomob
DB_PASSWORD=
```

Para criar um banco local novo, execute o script de provisionamento como
administrador do PostgreSQL. O `psql` vai pedir a senha do novo usuário
`elomob`. Use a mesma senha em `DB_PASSWORD`.

```bash
psql -h 127.0.0.1 -p 5432 -U postgres -d postgres -f database/sql/00_create_database.sql
```

Quando o PostgreSQL estiver disponível pela porta local `55432`, use
`DB_PORT=55432` e passe `-p 55432` ao `psql`. O repositório atual não inclui um
Compose. Se usar um container externo com PostGIS, a porta publicada no host
deve corresponder a `DB_PORT` quando o Laravel roda no host. Se ambos estiverem
na mesma rede Docker, use o nome do serviço do banco e a porta interna.

Depois rode as migrations com a carga demonstrativa, que vem de
`database/sql/02_seed.sql`. Execute da raiz do repositório:

```bash
php artisan migrate --seed
npm ci
npm run build
php artisan serve
```

Abra `http://localhost:8000` para selecionar paradas e calcular itinerários. O histórico mostra as buscas feitas na conta. `GET http://localhost:8000/api/health` confirma a disponibilidade da rede.

Em bancos que já têm os dados demonstrativos, execute apenas `php artisan migrate` ao atualizar. A pasta `backend/` contém uma versão anterior da API.

Deixe `ELOMOB_SEED_SQL` vazio para usar o arquivo demonstrativo do
repositório em Windows, Linux ou macOS. Use `npm run dev` em outro terminal
para compilar o frontend durante o desenvolvimento. Para validar o projeto,
execute `php artisan test`, `php artisan route:list`, `composer audit --locked`,
`npm audit` e `npm run build`.

## Configuração em produção

- Aponte a raiz do servidor web para `public/` e use HTTPS. Mantenha `.env`, backups e logs fora de qualquer diretório servido.
- Defina `APP_ENV=production`, `APP_DEBUG=false`, `SESSION_SECURE_COOKIE=true` e `APP_URL` com a URL HTTPS. Configure uma senha exclusiva para o banco e guarde as credenciais do Google e do SMTP no ambiente de produção.
- Use um gerenciador de segredos ou variáveis injetadas no servidor. Variáveis `VITE_*` são públicas. Use uma `APP_KEY` exclusiva por ambiente e planeje a rotação com antecedência, pois ela afeta sessões e dados criptografados.
- Para PostgreSQL remoto, configure TLS com verificação do servidor quando suportado pela infraestrutura. Aplique as migrations com `php artisan migrate --force` no processo de implantação. Execute `npm ci` e `npm run build` no build de produção e agende `php artisan schedule:run` a cada minuto.
- Configure o SMTP para entregar os links de recuperação. Em desenvolvimento, `MAIL_MAILER=array` pode descartar as mensagens em memória. Exclua dos logs do servidor e do proxy os caminhos dos links de redefinição e os corpos das requisições de autenticação e busca.
- Após atualizar as variáveis de produção, execute `php artisan config:cache` e reinicie os processos persistentes.

## Entrar com Google no site

1. No [Google Auth Platform](https://console.cloud.google.com/auth/clients), configure a tela de consentimento e crie um cliente OAuth do tipo **Aplicativo da Web**. Se o app estiver em teste com público externo, adicione os e-mails à lista de usuários de teste.
2. Autorize a URI `http://localhost:8000/auth/google/callback` no cliente. Utilize o mesmo host ao abrir o site e na URI configurada, pois o navegador precisa preservar a sessão que iniciou o login.
3. No `.env` da raiz, preencha `GOOGLE_CLIENT_ID` e `GOOGLE_CLIENT_SECRET` com as credenciais do cliente e defina `GOOGLE_REDIRECT_URI=http://localhost:8000/auth/google/callback`.
4. Na raiz, execute `composer install`, `php artisan migrate` e `php artisan config:clear`.
5. Em produção, autorize no Google a URL HTTPS exata do callback, com o mesmo domínio de `APP_URL`, e configure essa URL em `GOOGLE_REDIRECT_URI`.

O botão aparece nas telas de cadastro e login. Uma identidade Google nova cria uma conta quando o e-mail é verificado e está disponível. Contas já cadastradas com o mesmo e-mail continuam usando a senha ou a recuperação de acesso.

## Painel de gestão de mobilidade

Execute `php artisan migrate`. Com uma conta já cadastrada, conceda o acesso pelo terminal do servidor com `php artisan mobility:manager gestor@example.com`. Para revogar, acrescente `--revoke`. O painel fica em `/gestao`.

No painel, gestores registram embarques, lotação, viagens realizadas e meta por linha, bairro, data e hora do Recife. O formulário atualiza o registro ao repetir a mesma combinação. Passageiros autenticados enviam avaliações, reclamações e relatos de alagamento por parada em `/participacao`. Cada conta pode atualizar uma contribuição de cada tipo por dia. O painel exibe dados agregados.

O ranking de demanda usa embarques medidos. Baixa oferta compara as viagens observadas à meta informada. Registros acima da capacidade ou abaixo da meta sinalizam linhas para avaliar reforço. Os relatos de alagamento são indicações para verificação em campo. A satisfação resume as respostas voluntárias, com média e proporção de notas 4 e 5.

## Rotas inteligentes

A busca usa os dados que os passageiros e os gestores já enviam para dar avisos úteis. Os avisos de cada busca ficam na coluna `insights` de `trip_searches` (rode `php artisan migrate`).

| Recurso | Como funciona | Exemplo na tela |
| --- | --- | --- |
| Rota anti-alagamento | Evita paradas com alagamento relatado em `/participacao` hoje ou ontem (`ELOMOB_FLOOD_ALERT_DAYS`). Sem caminho seco, mostra a rota e avisa. | "Desviamos de alagamento. As rotas evitam Derby (2 relatos)." |
| Lotação prevista | Compara a lotação registrada no painel de gestão, na mesma linha e hora, nos últimos 30 dias (mínimo de 3 registros). | "Costuma lotar às 8h" |
| Melhor hora para sair | Calcula saídas a cada 10 min na hora seguinte e sugere a que economiza 5 min ou mais. | "Melhor hora para sair: 08:30. A viagem leva 20 min, 25 min a menos." |
| Linha encerrando | Avisa quando uma linha do trajeto encerra até 1 h depois do embarque. | "A linha 081 encerra às 22:30. Se atrasar, o trajeto muda." |
| Paradas perto de mim | O botão "Usar minha localização" pega o GPS do navegador e escolhe a parada mais próxima pela API `/api/stops?lat=&lng=` (PostGIS). A posição não é guardada. | "Parada mais próxima: Boa Viagem, a 78 m a pé." |
| Onde pegar o ônibus | Nos detalhes do trajeto, lista as paradas da mesma linha. "Embarcar aqui" refaz a busca a partir da parada escolhida. | "A linha 081 também passa por estas paradas." |

### Google Maps

Os links "Como chegar" abrem a rota a pé no Google Maps e não precisam de chave. O mapa embutido, na busca pela localização, só aparece com a chave da Maps Embed API no `.env`:

```dotenv
GOOGLE_MAPS_EMBED_KEY=
```

A chave fica visível no navegador, então restrinja-a ao domínio do site no Google Cloud.

### Identidade visual

A logo fica em `public/images` (horizontal, completa, ícone, nome e favicons) e é usada pelo componente `<x-brand-logo>`. Os efeitos ficam em `public/css/elomob-ui.css` (botões que "inflam" ao passar o mouse) e em `resources/views/partials/splash.blade.php` (entrada com a logo, uma vez por sessão). Quem ativa "reduzir movimento" no sistema não vê as animações.

### Tarifas da carga demonstrativa

Ônibus a R$ 4,50 (Anel A do Grande Recife, desde fevereiro de 2026) e metrô a R$ 4,25. Táxi e aplicativo são estimativas fixas. Para atualizar um banco local já populado, rode `php artisan migrate:fresh --seed`, que apaga os dados locais.

## Endpoints da API

| Método | Rota | Descrição |
| --- | --- | --- |
| GET | `/api/health` | Estado do serviço, com HTTP 200 ou 503 |
| GET | `/api/transport-modes` | Modais |
| GET | `/api/stops` | Paradas; `?lat=&lng=&radius=` ordena por distância (PostGIS), `?q=` filtra pelo nome, `?mode=` pelo modal |
| GET | `/api/stops/{id}` | Parada com as linhas que a atendem |
| GET | `/api/lines` | Linhas; `?mode=` filtra pelo modal |
| GET | `/api/lines/{id}` | Linha com as paradas atendidas |
| GET | `/api/network` | Rede inteira em GeoJSON para o mapa |
| POST | `/api/trips` | Planeja um trajeto da conta autenticada 🔒 |
| GET | `/api/trips/{id}` | Reabre uma busca da conta autenticada 🔒 |
| POST | `/api/auth/register` | Cria conta e devolve o token |
| POST | `/api/auth/login` | Devolve o token |
| POST | `/api/auth/logout` | Revoga o token atual 🔒 |
| GET · PATCH · DELETE | `/api/me` | Perfil, preferências e exclusão da conta 🔒 |
| GET | `/api/trips` | Histórico de buscas da conta 🔒 |
| GET · POST · DELETE | `/api/saved-places` | Favoritos 🔒 |

🔒 exige `Authorization: Bearer <token>`.

### Planejar um trajeto

```http
POST /api/trips
Authorization: Bearer <token>
Content-Type: application/json

{
  "origin_id": 1,
  "destination_id": 4,
  "departure_at": "2026-11-20T08:00:00-03:00",
  "modes": ["bus", "metro"],
  "accessibility_needs": ["wheelchair"]
}
```

`departure_at` vazio significa sair agora. Sem `modes` e `accessibility_needs`,
valem as preferências do perfil (com token) ou nenhuma restrição. A caminhada é
sempre permitida. A resposta traz um itinerário por critério (`fastest`,
`cheapest`, `transfers`, `sustainable`), cada um com as etapas, a espera, o tempo
de integração, a tarifa paga e a geometria GeoJSON de cada trecho. A busca e os itinerários ficam no histórico da conta autenticada.

## Como o planejador funciona

`App\Services\Planning\RoutePlanner` roda Dijkstra sobre a rede carregada por
`NetworkRepository`, que a guarda no cache sob a versão de `network_versions`.
Gatilhos no banco renovam essa versão a cada mudança na rede. O estado da busca
é a parada, a linha atual, o modal anterior e a maior tarifa paga na cadeia de
integrações, o que mantém exata a regra de pagar só a diferença.

- Seguir na mesma linha não tem espera nem nova tarifa.
- Embarcar espera metade da frequência da linha, ou até o início do serviço; depois do fim do serviço a linha não é usada.
- Uma integração soma seu tempo de troca; com `fare_integrated`, cobra só a diferença até a maior tarifa da cadeia.
- Chegar a pé ou trocar sem integração tarifária cobra a tarifa cheia.
- As necessidades de acessibilidade filtram paradas de embarque, desembarque e caminhada, trechos e integrações (ver `docs/BANCO_DE_DADOS.md`).

Buscas sem conta são apagadas uma semana depois pelo agendamento diário de
`model:prune` (`php artisan schedule:work` em desenvolvimento).
