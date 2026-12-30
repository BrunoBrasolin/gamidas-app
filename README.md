# Maggie Castle

Aplicação de Maggie Castle e pessoais para Bruno e Letícia, substituindo as planilhas de Excel. Interface em português (pt-BR), valores em Real (`R$ 1.234,56`) e fuso horário `America/Sao_Paulo`.

Construída sobre o **Laravel React Starter Kit** (Laravel 13, Inertia v3, React 19, TypeScript, Tailwind CSS 4, shadcn/ui, Fortify, Wayfinder).

## Funcionalidades

- **Painel** do mês: saldo entre os dois membros, total da casa, parte de cada membro, renda combinada e proporções, pagas × pendentes, vencidas, próximos vencimentos, composição (fixas, extras temporárias, avulsas), resumo pessoal e próximos eventos da agenda.
- **Agenda** (`/dashboard/calendar`): eventos da casa em visão de calendário mensal ou lista, com título, data, horário opcional, descrição, cor e ícone; eventos recorrentes (diários, semanais, mensais, anuais ou personalizados); criação clicando no dia e impressão do mês em paisagem.
- **Despesas da casa** (`/expenses`): tabela mensal com total, parte de cada membro, vencimento, criador, confirmação de pagamento e situação; filtros por mês, criador, situação e origem; **saldo entre os dois** no mês, com um acerto único que paga tudo; uma despesa da casa pendente pode ser movida para as suas despesas pessoais. A aba **Recorrentes** (`/expenses/recurring`) cadastra as fixas (sem prazo ou até um mês final) e as extras temporárias (valor mensal por N meses), com geração mensal idempotente.
- **Open Finance (Pluggy)** (`/bank`, privado de cada usuário): conta corrente, cartão de crédito (com faturas) e investimentos conectados pelo Open Finance via [Pluggy](https://pluggy.ai). As movimentações — PIX, compras no cartão (inclusive parceladas), transferências, boletos — chegam sozinhas (webhook + busca agendada) numa **caixa de entrada** (`/bank/inbox`) onde cada uma vira despesa da casa, despesa pessoal, receita, investimento, é vinculada a uma despesa já existente (o aluguel do mês, a conta de luz, uma parcela cadastrada à mão) ou ignorada. Cada escolha vira uma **regra** por contraparte ou descrição (`/bank/rules`), que sugere a mesma classificação nas próximas transações (ou cataloga sozinha).
- **Finanças pessoais** (privadas): receitas, despesas e investimentos (lançamentos: um valor numa data); resumo mensal e anual com fluxo líquido e saldo disponível.
- **Investimentos** (`/investments`, privado de cada usuário): as posições dos bancos conectados pela Pluggy com valor aplicado, saldo, valor líquido para resgate e rendimento (R$ e %); totais, divisão por tipo (renda fixa, fundos, ações…), evolução do patrimônio dia a dia e aportes por mês (os investimentos lançados em Finanças pessoais).
- **Relatórios** anuais da casa e pessoais.
- **Configurações da casa** (no menu do usuário, junto de Minha conta): salários (com histórico) e membros.
- **Tempo** (`/time`, privado de cada usuário): categorias (um trabalho ou cliente por categoria), planilha de horas por dia × categoria (semana e mês) com tempo em h:mm:ss e nota em Markdown em cada célula, e relatórios de tempo registrado.
- **Base de Conhecimento** (`/knowledge`, privado de cada usuário): matérias em forma de livros (capa, cor, fixar, arquivar, ordem manual), categorias opcionais com subcategorias, páginas escritas num editor rico (atalhos de Markdown e barra de formatação, tabelas, imagens entre parágrafos e arquivos anexados — PDF, PowerPoint, Word, Excel), anexos da própria matéria (slides de aula, apostilas) e uma lista de todos os arquivos com a matéria de cada um (`/knowledge/files`), leitor embutido de PDF, apresentações e documentos do Word que retoma na página onde você parou, salvamento automático, modo de leitura com sumário, tamanho de letra e largura ajustáveis, marcadores, status de estudo e busca no texto das páginas.
- **Horas complementares** (`/complementary-hours`, privado de cada usuário): meta de horas exigida pelo curso, atividades com título, data, horas e vários anexos (certificado, relatório e outros), mais a marcação de relatório preenchido; progresso, horas que faltam e quais atividades ainda estão com o relatório pendente.
- **Shows** (`/shows`, compartilhado pela casa): shows que vocês foram, com banda, nome da tour, local, data, setlist, shows de abertura (cada um com seu setlist) link do álbum do Google Fotos e link da playlist do Spotify; lista por ano com busca e totais de shows, bandas, locais e músicas; **tier list** (`/shows/tiers`) de cada membro, de S a F, com link público opcional.
- **Jogo da Atenção** (`/attention`, compartilhado pela casa; jogo público em `/jogo/{código}`): quiz prático para o fim de uma apresentação sobre atenção. Os colegas entram pelo celular (link ou QR Code, só com apelido) e jogam 5 desafios — seletiva, sustentada, dividida, alternada e voluntária —, dizendo em cada um qual tipo de atenção usaram. Telão com QR Code e ranking ao vivo; relatório com acertos, erros, omissões, tempos, reação, reconhecimento de cada conceito, confusões entre conceitos, ranking e exportação em planilha.
- **Decisões** (`/decisions`, compartilhada pela casa): prós e contras de cada decisão em forma de árvore, com o nome no topo, os prós de um lado e os contras do outro. Cada item tem título e um comentário opcional.
- **Roleta** (`/roulette`, compartilhada pela casa): sorteio animado para decidir onde comer, com as categorias Almoço, Sobremesa e Jantar. Qualquer pessoa da casa adiciona e remove lugares (só o nome) em cada categoria; ao escolher uma categoria, a roleta gira e para num lugar sorteado ao acaso. Cada lugar tem um peso de 1 a 10: a fatia dele na roda é proporcional ao peso, então peso 3 tem 3× mais chance que peso 1.
- **Assistidos** (`/watched`, compartilhado pela casa): filmes, episódios e vídeos terminados no Jellyfin por qualquer pessoa da casa, registrados automaticamente pelo plugin Webhook, com quem assistiu; "Continuar assistindo" (onde cada pessoa parou e o que está passando agora), séries em andamento, página de cada item com pôster, sinopse, gêneros e elenco do TMDB, e lista por ano e mês com busca e totais de filmes, episódios, séries e tempo assistido.
- **Filmes** (`/movies`, privado de cada usuário): os filmes que cada pessoa já viu, em qualquer lugar (não só no Jellyfin): busca em todo o catálogo do TMDB, "Já vi" ou direto na letra do tier, filmes da casa no Jellyfin que faltam marcar; **tier list** (`/movies/tiers`), de S a F, com link público opcional.
- **Jogos** (`/games`, privado de cada usuário): a biblioteca da Steam de cada pessoa, que conecta a própria conta ("Entrar com a Steam" ou o link do perfil): perfil com nível, XP, insígnias, banimentos e o que está jogando; totais de jogos (jogados e nunca jogados), tempo de jogo (total, últimas 2 semanas e por plataforma — Windows, Linux, Steam Deck, macOS) e conquistas desbloqueadas; jogados recentemente, mais jogados, tempo por mês e por dia e a biblioteca inteira com busca, filtros e ordenação; página de cada jogo com o tempo jogado, as estatísticas que o próprio jogo guarda (abates, vitórias…), as conquistas numa linha que abre a lista (raridade entre todos os jogadores, data de desbloqueio, ocultas com spoiler escondido) e a página da loja (descrição, gêneros, desenvolvedora, lançamento, Metacritic, preço, plataformas e capturas de tela); **lista de desejos** (`/games/wishlist`) na ordem da Steam, com preço, desconto, lançamento e análises, busca, filtros, total da lista e economia nas promoções; **amigos** (`/games/friends`) com quem está online e o que está jogando agora; **tier list** (`/games/tiers`) dos jogos que você jogou, de S a F, arrastando os jogos ou tocando no jogo e no tier, com link público opcional; e a lista **para zerar** (`/games/backlog`), com a fila em ordem, o que está jogando e os zerados com a data.

## Requisitos

| Componente     | Versão                                            |
| -------------- | ------------------------------------------------- |
| PHP            | 8.3+ com `pdo_mysql`, `pdo_sqlite` ou `pdo_pgsql` |
| Composer       | 2.x                                               |
| Node.js        | 22+ (testado com 24)                              |
| Banco de dados | MySQL 8, PostgreSQL ou SQLite                     |

Nenhuma extensão de precisão (`bcmath`, `intl`) é necessária: valores monetários são inteiros em centavos.

## Instalação

```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
```

### Configuração do ambiente (`.env`)

```dotenv
APP_NAME="Maggie Castle"
APP_LOCALE=pt_BR
APP_TIMEZONE=America/Sao_Paulo

# SQLite (padrão do starter kit; exige a extensão pdo_sqlite)
DB_CONNECTION=sqlite

# ou MySQL
# DB_CONNECTION=mysql
# DB_HOST=127.0.0.1
# DB_PORT=3306
# DB_DATABASE=financas
# DB_USERNAME=...
# DB_PASSWORD=...
```

Em produção use `APP_ENV=production`, `APP_DEBUG=false` e HTTPS. Nesse ambiente as senhas exigem 12+ caracteres, maiúsculas, minúsculas, números e símbolos, e não podem constar em vazamentos conhecidos.

Trocar a senha encerra as outras sessões e os "Lembrar de mim" da conta e remove as passkeys, a menos que o usuário marque **Manter minhas passkeys**; redefini-la pelo link do e-mail encerra todas as sessões e remove todas as passkeys. Trocar o e-mail da conta exige a senha atual, porque é ele que recebe esse link.

### Banco de dados

```bash
php artisan migrate
```

O `DatabaseSeeder` é propositalmente vazio: nenhum dado financeiro fictício ou senha é semeado.

## Criação da residência e das contas

O cadastro público está **desativado** (removido pelo `install:features` do starter kit). As contas são criadas no servidor com comandos Artisan; a senha é lida por um prompt oculto e nunca aparece no histórico do shell nem em argumentos de processo.

```bash
php artisan household:create --name="Casa Bruno & Letícia"
php artisan household:add-member 1   # Bruno: tratamento "pelo", salário 8000.00
php artisan household:add-member 1   # Letícia: tratamento "pela", salário 2000.00
```

O comando `household:add-member` pergunta nome, e-mail, senha (duas vezes), o tratamento usado no botão de pagamento (`pelo`/`pela`/`por`, para formar "Pago pelo Bruno" e "Pago pela Letícia") e o salário mensal. O e-mail já fica verificado. Novos membros podem ser adicionados depois da mesma forma.

Cada membro pode ativar autenticação em dois fatores e chaves de acesso (passkeys) em **Minha conta › Segurança**.

## Executando localmente

```bash
composer dev        # servidor, fila, logs e Vite
```

Ou, separadamente, `php artisan serve` e `npm run dev`. Acesse `http://localhost:8000`.

## Tarefas agendadas

Despesas fixas sem prazo são geradas até `FINANCE_GENERATION_MONTHS_AHEAD` meses à frente (padrão 2). O comando é agendado diariamente às 00:20:

```bash
php artisan expenses:generate                 # manual, idempotente
php artisan expenses:generate --through=2027-06
```

Anexos da Base de Conhecimento removidos do texto de uma página ficam guardados por `KNOWLEDGE_PRUNE_AFTER_HOURS` horas (padrão 24, para o "desfazer" do editor) e depois são apagados por `knowledge:prune-attachments`, agendado diariamente às 03:20. O mesmo comando apaga arquivos da pasta `knowledge/` sem registro no banco.

As conexões bancárias (Pluggy) são buscadas por `bank:sync`, agendado a cada 20 minutos: sincroniza as conexões que receberam webhook e não terminaram, as nunca sincronizadas e as sem busca há `BANK_STALE_HOURS` horas (padrão 6). Sem chamadas quando a Pluggy não está configurada.

```bash
php artisan bank:sync          # pendentes ou desatualizadas
php artisan bank:sync --all    # todas
php artisan bank:webhook       # registra/atualiza o webhook da Pluggy (uma vez, após configurar)
```

As contas Steam são lidas por `steam:sync`, agendado a cada 20 minutos: perfil, nível e biblioteca das contas sem leitura há 55 minutos, e as conquistas de até 40 jogos por conta jogados desde a última busca. Sem chamadas quando `STEAM_API_KEY` não está configurada.

```bash
php artisan steam:sync          # desatualizadas + conquistas pendentes
php artisan steam:sync --all    # todas as contas
```

Configure o agendador no servidor para rodar a cada 20 minutos (economiza conexões no MySQL da hospedagem compartilhada). Os horários das tarefas precisam cair nessa grade (`:00`, `:20`, `:40`):

```cron
*/20 * * * * cd /caminho/do/projeto && php artisan schedule:run >> /dev/null 2>&1
```

Mesmo sem o agendador, abrir um mês no painel ou na lista de despesas gera os meses que faltarem (até 24 meses à frente), de forma idempotente.

## Testes e build

```bash
php artisan test        # PHPUnit
composer test           # Pint (verificação), Larastan e PHPUnit
npm run types:check     # TypeScript
npm run check           # lint e formatação (vite-plus)
npm run build           # build do frontend
```

Os testes de páginas precisam do build do frontend (`public/build/manifest.json`), como no CI. Por padrão os testes usam SQLite em memória (`phpunit.xml`); para rodar em outro banco, defina as variáveis antes do comando, por exemplo `DB_CONNECTION=mysql DB_DATABASE=testes php artisan test`.

## Deploy (Hostinger)

O workflow `.github/workflows/deploy.yml` roda a cada push na `main` (ou manualmente). Primeiro executa os testes (`tests.yml`); se passarem, gera o release no GitHub Actions (`composer install --no-dev` e `npm run build`), envia um tarball por SCP e o sincroniza no servidor com `rsync`. O servidor não precisa de acesso ao GitHub, Composer nem Node.

No servidor, o deploy coloca a aplicação em manutenção, sincroniza os arquivos e roda `migrate --force` e `optimize`. Ficam preservados `.env`, `storage/`, `public/storage`, bancos SQLite em `database/` e os arquivos `.htaccess` / `.user.ini` da raiz.

### Configuração no GitHub

Em **Settings › Secrets and variables › Actions**:

| Tipo     | Nome           | Exemplo                                 |
| -------- | -------------- | --------------------------------------- |
| Secret   | `SSH_HOST`     | IP do servidor (hPanel › SSH Access)    |
| Secret   | `SSH_PORT`     | `65002`                                 |
| Secret   | `SSH_USER`     | `u123456789`                            |
| Secret   | `SSH_PASSWORD` | senha do SSH                            |
| Variable | `DEPLOY_PATH`  | `domains/seudominio.com.br/public_html` |

`DEPLOY_PATH` é relativo à home do usuário SSH.

### Preparação do servidor (uma vez)

1. Ative o SSH no hPanel e selecione PHP 8.3 para o domínio. O workflow usa `/opt/alt/php83/usr/bin/php`.
2. Crie o banco MySQL no hPanel e o `.env` de produção em `$DEPLOY_PATH/.env` (`APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://...`, `DB_CONNECTION=mysql` etc.). Gere a chave com `php -r "echo 'base64:'.base64_encode(random_bytes(32)).PHP_EOL;"` e preencha `APP_KEY`. O deploy falha se o `.env` não existir.
3. Como a aplicação fica dentro do `public_html`, crie `$DEPLOY_PATH/.htaccess` para servir apenas a pasta `public/` (assim `.env`, `vendor/` etc. ficam inacessíveis):

    ```apache
    <IfModule mod_rewrite.c>
        RewriteEngine On
        RewriteRule ^(.*)$ public/$1 [L]
    </IfModule>
    ```

4. Depois do primeiro deploy, crie a residência e as contas pelo SSH (veja [Criação da residência e das contas](#criação-da-residência-e-das-contas)), usando `/opt/alt/php83/usr/bin/php artisan ...`.
5. Em hPanel › Avançado › Configuração do PHP, deixe `upload_max_filesize` e `post_max_size` pelo menos do tamanho do maior anexo da Base de Conhecimento (`KNOWLEDGE_MAX_FILE_KB`, padrão 30 MB).
6. Em hPanel › Avançado › Cron Jobs, agende a cada 20 minutos (`*/20 * * * *`):

    ```cron
    /opt/alt/php83/usr/bin/php /home/<usuario>/<DEPLOY_PATH>/artisan schedule:run >> /dev/null 2>&1
    ```

## Regras de negócio

### Dinheiro

- Todos os valores são armazenados como **inteiros em centavos** (`BIGINT UNSIGNED`); não há aritmética de ponto flutuante em cálculos.
- Os formulários enviam valores decimais normalizados (`1234.56`), convertidos para centavos no servidor por manipulação de texto.
- Limites: R$ 9.999.999,99 por lançamento e R$ 999.999,99 de salário mensal.

### Divisão proporcional

- `parte do membro = valor × salário do membro / soma dos salários`, sempre a partir dos salários configurados (não há percentuais digitados).
- Cada membro recebe o valor arredondado para baixo; os centavos que sobram (menos que o número de membros) vão um a um para quem tem a **maior fração** (desempate: maior salário, depois ordem de entrada na residência). A soma das partes é sempre exatamente o valor da conta.
- **Renda combinada zero**: a conta é dividida igualmente e o painel avisa para configurar os salários.
- As partes ficam gravadas por despesa (`expense_shares`), junto com os salários usados no cálculo.

### Alteração de salário

- Em uma única transação: os salários são atualizados, **todas as despesas da casa pendentes** são recalculadas e gravadas, e a alteração é registrada na auditoria (antes, depois e quantidade recalculada).
- Despesas **pagas** mantêm as partes do momento do pagamento; valor, data e responsável pelo pagamento não mudam.
- Ao entrar um novo membro, as despesas pendentes passam a incluí-lo.

### Despesas recorrentes e ocorrências

- Modelos (`recurring_expenses`) são separados das ocorrências mensais (`expense_occurrences`). Os totais somam **apenas ocorrências**; modelos nunca são somados, evitando contagem dupla.
- Um índice único `(recurring_expense_id, billing_month)` impede meses duplicados; a geração ignora meses existentes e trata corridas concorrentes.
- Editar um modelo pede o mês **"aplicar a partir de"** (padrão: mês atual). Só mudam ocorrências **pendentes**, **não ajustadas individualmente** e a partir desse mês. Meses pagos e anteriores ficam intactos.
- Editar um mês individualmente o marca como **ajustado**; edições futuras do modelo não o sobrescrevem.
- Remover um mês de uma recorrência é uma exclusão lógica (soft delete) que reserva a vaga, para que o mês não seja gerado de novo.
- **Encerrar** define o último mês: meses pendentes posteriores são removidos e os pagos permanecem. Não é possível encerrar antes de um mês já pago (reabra-o primeiro) nem excluir um modelo com meses pagos.
- **Extras temporárias**: valor mensal por N meses; o mês final é calculado e exibido, e nada é gerado depois dele.
- Dia de vencimento 29–31 cai no último dia de meses mais curtos.
- **Valor variável** (ex.: conta de luz): o modelo não tem valor; cada mês é gerado com R$ 0,00 e aparece em Despesas como **"Valor a definir"** (filtro próprio e aviso no painel) até alguém informar o valor do mês — o que o marca como ajustado. Um mês sem valor não pode ser confirmado como pago. Editar o modelo para variável (ou de volta para valor fixo) segue a regra do "aplicar a partir de".

### Despesas avulsas e parcelas

- O **mês de referência é sempre o mês do vencimento**: vencendo em 02/10/2026, a despesa entra em outubro/2026. Editar o vencimento de uma despesa avulsa a move para o mês da nova data; o mês de uma recorrência é fixo, então o vencimento editado precisa ficar dentro dele.
- Uma despesa avulsa pode ser cadastrada em **N parcelas** (até 120): informa-se o valor de cada parcela e o formulário mostra o valor total (parcela × N).
- Cada parcela é uma ocorrência própria (`Parcela 2/3`), com o mesmo valor, vencimento no mesmo dia dos meses seguintes (29–31 cai no último dia de meses mais curtos) e pagamento, edição e exclusão independentes.

### Confirmação de pagamento

- Uma despesa da casa é confirmada pelo **outro membro**: se Letícia cadastrou, o botão é "Pago pelo Bruno" e só Bruno pode usá-lo, e vice-versa. O servidor impõe a regra (política `confirmPayment`); o botão apenas a reflete.
- Ocorrências geradas por recorrência herdam como criador quem cadastrou o modelo; parcelas, quem cadastrou a despesa.
- A confirmação grava situação, data/hora e quem confirmou, além de um evento no histórico de pagamentos e na auditoria.
- Uma despesa paga não pode ser editada nem excluída. Ela só pode ser **reaberta** por quem confirmou o pagamento, com motivo obrigatório; o histórico anterior é mantido e a despesa volta a seguir os salários atuais.
- **Exceção — acerto da casa** (veja [Open Finance](#open-finance-pluggy)): quando uma transferência entre os dois membros paga a parte de várias despesas de uma vez, quem a vê no próprio extrato registra o pagamento, mesmo sendo o criador. A prova é o dinheiro do outro membro entrando no banco, não a palavra de quem cadastrou: o servidor só aceita um PIX ou transferência em que o banco mostra o nome do outro membro e cujo valor cobre as partes escolhidas (com até R$ 1,00 de arredondamento). O pagamento fica em nome de quem devia a parte ("Pago pela Letícia") e só é reaberto desfazendo o acerto na caixa de entrada.
- **Saldo e acerto do mês** (numa casa de **dois membros**, no topo de Despesas): quem cadastra uma despesa pagou a conta, então o outro lhe deve a própria parte. O saldo junta os dois sentidos num valor só, com todas as despesas pendentes do mês que têm valor, sem olhar os filtros da tela: se Letícia deve R$ 20,00 nas contas do Bruno e ele deve R$ 40,00 nas dela, ele paga R$ 20,00 e ela nada. O mês passado em aberto (contado a partir de hoje, não do mês na tela) aparece como link, com o próprio saldo; meses mais antigos não são lembrados, mas continuam podendo ser abertos e acertados. Os **próximos vencimentos** do painel seguem o mesmo corte: só despesas do mês passado em diante.
    - **Registrar acerto** marca de uma vez todas essas despesas como pagas, cada uma em nome de quem devia a parte. **Só quem paga a diferença** pode registrar (com saldo zero, qualquer um dos dois). É a mesma confirmação recíproca: essa pessoa confirma o que ela devia, e o que o outro devia a ela é pago pelo desconto, nunca só pela palavra de quem cadastrou. O servidor confere o sentido e recusa se o saldo mudou desde que a página foi aberta. Tudo ou nada, com um evento por despesa no histórico, uma linha em `household_settlements` e a auditoria `settlement.created`.
    - Despesas de um acerto não são reabertas uma a uma: **Desfazer** (só quem registrou; auditoria `settlement.undone`) reabre todas, menos as que um PIX na caixa de entrada também cobre.
    - O PIX do acerto, quando chega ao banco de qualquer um dos dois, é sugerido como acerto da casa e só **vincula** as despesas, sem pagar de novo (até 45 dias depois do acerto).
- **Pagar tudo** (no total do mês em Despesas, só em casas que não têm exatamente dois membros; com dois, o acerto do mês fica no lugar dele) confirma de uma vez todas as despesas pendentes do mês, respeitando os filtros da tela, que o usuário pode confirmar: as da casa cadastradas por ele continuam aguardando o outro membro, e meses sem valor ficam de fora. Cada despesa ganha seu próprio evento no histórico e na auditoria, e a operação é tudo ou nada.
- Uma despesa pendente só fica **vencida** depois que termina o mês do vencimento: vencendo em 10/10, passa a constar como vencida a partir de 01/11.

### Finanças pessoais

- Lançamentos pessoais (receitas, despesas e investimentos) são visíveis e editáveis **somente pelo dono**.
- Um lançamento é só um valor numa data, como o que vem da caixa de entrada. Não há vencimento, situação de pagamento nem recorrência nas finanças pessoais: isso é só das despesas da casa.
- **Sem contas pessoais**: as antigas contas pessoais (Finanças pessoais › Contas, com vencimento, pagamento e recorrentes próprias) foram fundidas nos lançamentos de despesa. Cada conta com valor virou uma despesa lançada do dono, com o mesmo título, observações e valor, na data do vencimento (ou no dia 1º do mês de referência, se o vencimento caía em outro mês), então os totais não mudaram; as sem valor ("valor a definir") e os meses já removidos foram descartados. Transações do banco catalogadas como (ou vinculadas a) uma conta pessoal passaram a apontar para a despesa lançada, como "Despesa pessoal"; regras de catalogação que vinculavam a uma recorrência pessoal viraram regras de "Despesa pessoal" com o título dela. As recorrências pessoais e o histórico de pagamento delas foram apagados. Links antigos (`/personal/bills`, `/personal/bills/recurring`, `/expenses?scope=personal`) levam a Finanças pessoais › Despesas, e `/recurring-expenses` a Despesas da casa › Recorrentes. A coluna `scope` de `expense_occurrences` e `recurring_expenses` continua existindo, sempre `household`.
- Modelo de cálculo (regime de competência, pelo mês de referência, pago ou não):
    - **Despesas** = despesas lançadas + **sua parte nas despesas da casa** (calculada automaticamente).
    - **Investimentos** são uma saída separada e nunca contam como despesa.
    - **Fluxo líquido** = receitas − despesas − investimentos.
    - **Saldo disponível** = fluxo líquido acumulado de todos os meses até o fim do período.
- Como a parte da casa entra automaticamente, a contribuição para a casa **não deve** ser lançada manualmente como despesa pessoal (a interface avisa isso).
- **Mover para pessoais** (botão da carteira em Despesas da casa): qualquer membro pode levar uma despesa da casa **pendente** para as **próprias** finanças pessoais — nunca para as do outro, porque registros pessoais só são escritos pelo dono. Ela vira um lançamento em Finanças pessoais › Despesas de quem a moveu, com o mesmo título, observações e valor inteiro, na data do vencimento (dentro do mês de referência), e sai da casa. Despesas pagas precisam ser reabertas antes, e uma despesa sem valor ("valor a definir") precisa do valor do mês antes.
    - A despesa da casa é removida como na exclusão: só aquela avulsa, aquela parcela ou aquele mês de recorrência (a vaga fica reservada e não é gerada de novo). As outras parcelas e os outros meses continuam na casa.
    - Transações do banco catalogadas como (ou vinculadas à) despesa vão junto, como "Despesa pessoal" apontando para o lançamento (as partes de uma transação dividida também); **Desfazer** apaga o lançamento. Por isso, uma despesa vinculada ao extrato do outro membro só pode ser movida por ele. As regras de catalogação não mudam: a próxima parcela que chegar do banco segue a regra dela (ajuste-a em `/bank/rules`, se for o caso).
    - Fica na auditoria (`expense.moved_to_personal`, com o id do lançamento).

### Agenda

- Os eventos pertencem à residência: todos os membros veem, editam e excluem qualquer evento; quem criou e quem editou por último ficam registrados.
- Eventos sem horário valem para o dia todo e aparecem antes dos com horário no mesmo dia.
- O painel lista os eventos de hoje até 30 dias à frente (no máximo 6).
- Cores e ícones são opções fixas (`App\Enums\EventColor` / `EventIcon`), espelhadas em `resources/js/lib/calendar.ts`.
- **Eventos recorrentes**: a série guarda só a regra (frequência diária, semanal, mensal ou anual, intervalo "a cada N", dias da semana quando semanal, data de início e término opcional). As ocorrências são calculadas ao abrir a agenda ou o painel (`App\Services\CalendarService`), sem gerar registros nem depender do agendador.
    - Semanal sem dias escolhidos repete no dia da semana da data de início; a data de início sempre faz parte da série.
    - Mensal e anual usam o dia da data de início; em meses mais curtos caem no último dia (31 → 30/04, 29/02 → 28/02).
    - Editar ou excluir **somente este evento** grava uma exceção (`calendar_event_exceptions`) pela data original da ocorrência; a ocorrência alterada pode mudar de data e deixa de acompanhar edições da série.
    - Editar **toda a série** mantém as exceções, a menos que mude a data de início, a frequência, o intervalo ou os dias da semana — aí elas são descartadas. Encurtar o término descarta só as exceções depois da nova data. Excluir a série exclui todas as ocorrências.

### Tempo

- Categorias e lançamentos pertencem a **um usuário** e são invisíveis para os demais, inclusive para o outro membro da casa. Políticas respondem **404** para categorias alheias, e IDs de categoria enviados pelo navegador só são aceitos se forem do próprio usuário.
- **Categorias** (`time_categories`): um nome por trabalho ou cliente (ex.: MegaZap, Find Motors), único por usuário. Renomear não altera o histórico (os lançamentos apontam pelo id). Arquivar esconde a coluna da planilha sem apagar o histórico; categorias arquivadas só aceitam edição de células já existentes. Só é possível **excluir** uma categoria sem nenhum lançamento. Cada categoria pode ter uma **meta diária** opcional (`daily_goal_seconds`, 1 a 86.400 s): na planilha, a célula do dia fica **verde** se o tempo atinge a meta e **vermelha** se fica abaixo; dias futuros não são coloridos.
- **Células** (`time_logs`): uma por categoria e dia (índice único), com duração em **segundos** (0 a 86.400) e uma nota em Markdown opcional (até 200.000 caracteres), editáveis quando quiser. Digita-se `7:42:14`, `1:30` (horas e minutos), `1h30`, `45m` ou `1,5h`. Uma célula sem tempo e sem nota é removida; salvar só o tempo mantém a nota. A data é local (`Y-m-d`, sem conversão de fuso), de 2000 a 2100.
- **Cronômetros** (`time_timers`): cada categoria ativa tem no máximo um cronômetro (índice único por categoria), com iniciar, pausar, zerar e "lançar na planilha de hoje" (soma o tempo decorrido à célula de hoje, preservando a nota, e zera). O relógio é do servidor (`started_at` + segundos acumulados), então o tempo segue contando ao recarregar a página ou em outro aparelho. Iniciar um cronômetro já ativo não faz nada; categorias arquivadas não iniciam cronômetro.
- A planilha mostra semana (segunda a domingo) ou mês, uma coluna por categoria ativa mais as arquivadas com lançamentos no período, totais por dia e por categoria. Os relatórios somam as mesmas células (total, médias, comparação com o período anterior, tempo por dia e por categoria, mapa de calor).
- **Meta nos relatórios**: a meta é avaliada só em **dias úteis** (segunda a sexta, exceto feriados nacionais: fixos, Sexta-feira Santa e Consciência Negra a partir de 2024; Carnaval e Corpus Christi são ponto facultativo e contam como úteis). Um dia útil atinge a meta quando **cada** categoria com meta chega à sua; a meta de uma categoria vale do dia em que foi criada (ou de um dia anterior com tempo lançado nela) até a véspera do arquivamento, usando a meta atual. Hoje fica "em andamento" até atingir, sem contar como falha; dias futuros não têm veredito. O relatório mostra dias atingidos × abaixo da meta (taxa, quanto faltou, sequência atual e melhor sequência), um calendário colorido e as listas de dias abaixo da meta e de **fins de semana e feriados trabalhados**.
- A renderização do Markdown (`react-markdown` + GFM) descarta HTML bruto, neutraliza links `javascript:` e não carrega imagens externas.

### Shows

- Shows (`shows`) e aberturas (`show_opening_acts`) pertencem à **residência**: todos os membros veem, editam e excluem qualquer show; shows de outra residência respondem **404**. Fica registrado quem cadastrou (`created_by_user_id`, vazio nos importados).
- Obrigatórios: banda, local e data (`Y-m-d`, de 2000 a 2100). Nome da tour, setlist, aberturas e álbum são opcionais.
- O **setlist** é digitado com uma música por linha, na ordem tocada, e guardado como lista JSON; linhas em branco e numeração no início (`1.`, `2)`, `3 -`) são descartadas. Até 200 músicas por setlist e 10 aberturas por show, na ordem em que tocaram. Editar um show substitui todas as aberturas.
- Os links do álbum e da playlist precisam ser `https` (ex.: o link de compartilhamento do Google Fotos / do Spotify) e abrem em nova aba.
- Nos totais, bandas contam atrações principais e aberturas uma vez cada, ignorando maiúsculas e acentos; locais idem.
- **Importação do site antigo**: `php artisan shows:import [residência] [--from=url-ou-arquivo] [--dry-run]` lê a página do GitHub Pages (padrão `https://brunobrasolin.github.io/shows/`) e importa para a residência informada (sem id: a única que existe, ou escolhida numa lista): cada `h1` "Banda | Tour" é um show, com `Data: dd/mm/aaaa`, `Local:` e o setlist; cada título menor seguinte ("Banda | Show Abertura") é uma abertura. Shows que a residência já tem (mesma banda e data) são pulados, então dá para rodar de novo. Se o servidor não alcançar o site, passe um arquivo HTML salvo em `--from`.

- **Tier list** (`show_tier_entries`). A lista de shows é da casa, mas o ranking é **de cada membro**: cada um coloca os shows em S, A, B, C, D ou F, na ordem que quiser, arrastando ou tocando no show e na letra; a página do show também define o tier. Só entram shows **a partir do dia em que acontecem** (um show já classificado continua na lista se a data for adiada); shows repetidos ou de outra residência são recusados. Excluir o show o tira das tier lists. A lista de shows mostra a letra de cada um.

### Tier lists públicas

- Cada tier list (jogos, shows e filmes) fica privada até o dono usar **Compartilhar › Criar link público** (`tier_list_shares`, uma por usuário e tipo). A página `/tier-list/{token}` abre **sem conta**, só para leitura, e mostra a versão atual da lista; roda sem sessão, aceita até 120 leituras por minuto por IP e pede aos buscadores que não a indexem. O link tem título, descrição e (nos jogos e filmes) imagem para a prévia nos aplicativos de mensagem.
- Aparecem **só** o primeiro nome do dono e o que identifica cada item: o nome e a capa do jogo (sem tempo de jogo), ou a banda, a tour, o local e a data do show (sem setlist, aberturas, álbum ou playlist), ou o título, o ano e o pôster do filme. Itens sem tier não aparecem.
- **Desativar link** tira a página do ar (**404**); criar de novo gera um link diferente.

### Horas complementares

- A meta (`complementary_hours_goals`, uma por usuário) e as atividades (`complementary_activities`) pertencem a **um usuário**: cada pessoa vê só as próprias; atividades e anexos alheios respondem **404**.
- Durações são guardadas em **minutos inteiros** (`App\Support\Hours`) e digitadas como `4`, `1,5`, `1.5`, `1:30` ou `1h30`; mínimo 1 minuto, máximo 9999 h. Feitas = soma das atividades; faltam = meta − feitas (nunca negativo). Sem meta, as horas feitas aparecem mesmo assim.
- Obrigatórios: título (até 160 caracteres), horas e ao menos um certificado. A data é opcional; a lista vem da mais recente para a mais antiga, sem data por último.
- **Anexos** (`complementary_activity_attachments`): cada arquivo tem um tipo — **certificado**, **relatório** (o documento padrão da faculdade, preenchido) ou **outro**. Certificados são PDF ou imagem (JPEG, PNG, WebP, GIF); relatório e outros também aceitam Word, Excel e PowerPoint. O tipo do arquivo é detectado pelo conteúdo como na Base de Conhecimento. Até `COMPLEMENTARY_HOURS_MAX_ATTACHMENT_KB` (padrão 10 MB) por arquivo, 10 arquivos por envio e 20 por atividade. Ficam no disco privado (`complementary-hours/<usuário>/`, nome aleatório) e só são servidos pela rota autenticada da própria atividade, com `nosniff`.
- Na edição dá para adicionar arquivos e remover os existentes (o arquivo é apagado depois que a alteração é salva), mas a atividade nunca fica sem certificado. Excluir a atividade apaga todos os arquivos.
- **Relatório preenchido**: só uma marcação (`report_done`), independente dos anexos; a lista e o resumo mostram quais atividades ainda estão com o relatório pendente. Anexar um arquivo do tipo relatório marca a opção no formulário (dá para desmarcar).
- Relatórios escritos em Markdown antes dessa mudança viraram anexos `.md` do tipo relatório, com a atividade marcada como relatório preenchido.

### Jogo da Atenção

- Salas (`attention_games`) pertencem à **casa**: todo membro vê, encerra, reabre, exporta e exclui; salas de outra casa respondem **404**. Cada sala tem um código de 5 caracteres sem letras ambíguas (sem I, O, 0, 1); o link aceita o código em minúsculas.
- O jogo (`/jogo/{código}`) é **público**, sem conta. O jogador entra com um apelido (2–24 caracteres, único na sala ignorando maiúsculas) e recebe um token aleatório de 40 caracteres guardado no celular (só o SHA-256 fica no banco), que permite continuar depois de recarregar a página. Nada além do apelido é registrado. Uma sala aceita até 300 jogadores; os limites de requisição são por IP e altos, porque a turma toda costuma estar no mesmo Wi-Fi.
- Os 5 desafios são jogados nesta ordem e cada um conta **uma única vez** por jogador; o jogador termina ao responder o último. Sala encerrada não aceita novos jogadores nem respostas.
- Pontos por desafio (máximo 1000, total 5000), calculados no servidor a partir das medidas enviadas pelo celular: **desempenho** = precisão × 5 (até 500); **rapidez** = até 300 só se o desafio foi feito certo, caindo linearmente até zero no limite do desafio (20 s na seletiva, 10 s para responder a sustentada, 15 s a dividida, 30 s a voluntária; na alternada vale o tempo médio de reação aos alvos, limite 800 ms); **conceito** = 200 por acertar qual tipo de atenção o desafio usou.
- “Feito certo”: seletiva = achou os 5 Q sem tocar em O; sustentada = contagem exata; dividida = as duas contagens exatas; alternada = ao menos 90% de respostas certas (toques em alvos e não-toques nos demais); voluntária = seguiu as 6 instruções. Na alternada, tocar no círculo depois da troca de regra conta como erro e como **perseveração**.
- Ranking: maior pontuação; empate → quem terminou, e quem terminou mais rápido. As medidas vêm do navegador, então o jogo é uma demonstração didática, não um teste psicológico validado nem à prova de trapaça.

### Roleta

- Os lugares (`roulette_places`) pertencem à **residência**: todos os membros veem, adicionam e removem qualquer lugar; lugares de outra residência respondem **404**. Fica registrado quem adicionou (`created_by_user_id`).
- Categorias fixas (`RouletteCategory`): Almoço, Sobremesa e Jantar. O nome tem até 80 caracteres, espaços repetidos são normalizados e o mesmo nome (ignorando maiúsculas) não entra duas vezes na mesma categoria, embora possa estar em categorias diferentes.
- Cada lugar tem um **peso** inteiro de 1 a 10 (padrão 1), definido ao adicionar e alterável por qualquer membro na lista. A chance de sair é `peso ÷ soma dos pesos da categoria`, e a fatia na roda tem esse mesmo tamanho; a lista mostra a chance em %.
- O sorteio acontece no navegador (sorteio por bilhetes ponderados pelo peso, com `crypto.getRandomValues`): a roleta precisa de pelo menos 2 lugares na categoria para girar e a animação termina exatamente na fatia sorteada. O resultado não é guardado.

### Decisões

- As decisões (`decisions`) e seus itens (`decision_items`) pertencem à **residência**: todos os membros veem, criam, editam e excluem; as de outra residência respondem **404**. Fica registrado quem criou cada decisão e cada item (`created_by_user_id`).
- Cada item é um **pró** ou um **contra** (`DecisionSide`), com título obrigatório (até 120 caracteres) e comentário opcional (até 1.000), que entra no fim do seu lado; qualquer membro arrasta para mudar a ordem dentro do lado (`sort_order`). Ao editar, dá para passá-lo para o outro lado, onde vai para o fim.
- A ordem da lista (`sort_order`) é da casa: qualquer membro arrasta os cartões e todos veem a mesma ordem. Decisão nova entra no topo. No celular, arrasta-se pela alça do cartão; no teclado, com a alça em foco, as setas movem. A barra compara só a **quantidade** de prós e contras: o app não sugere o que escolher.
- Excluir uma decisão remove todos os seus itens.

### Filmes

- Os filmes marcados (`user_movies`) pertencem a **um usuário**: cada pessoa tem os próprios, separados do histórico do Jellyfin da casa. Cada filme é identificado pelo id do TMDB e guarda título, título original, ano e pôster do momento em que foi marcado, então as listas não dependem do TMDB para abrir.
- **Busca** (`/movies/search`): qualquer filme do TMDB, sem conteúdo adulto, 20 por vez; resultados em cache por 1 hora e até 120 buscas por minuto por usuário (`movie-search`). Precisa de `TMDB_TOKEN`; sem ele a página mostra só os já marcados. Se o TMDB falhar, a busca avisa e nada é marcado.
- **Já vi** marca o filme como assistido, sem tier; tocar numa **letra** marca e classifica de uma vez (vai para o fim do tier; o mesmo tier mantém o lugar). Tocar de novo na letra tira o tier, e o filme continua assistido. Desmarcar tira o filme também da tier list, com opção de desfazer.
- **Vistos no Jellyfin**: os filmes que alguém da casa terminou no Jellyfin e o usuário ainda não marcou, com quem assistiu. Nada é marcado sozinho, já que o histórico é da casa inteira.
- **Tier list** (`PUT /movies/tiers`): cada mudança salva a lista inteira; só entram filmes marcados, sem repetição, e os que ficam de fora continuam assistidos, em "Para classificar". Compartilhar segue as regras das tier lists públicas.

### Assistidos (Jellyfin)

- Itens assistidos (`watched_items`) e a conexão com o Jellyfin (`jellyfin_connections`, uma por casa) pertencem à **residência**: todos os membros veem o histórico, removem itens e geram ou revogam o token; itens de outra residência respondem **404**. Cada item guarda quem assistiu (`viewer`, o usuário do Jellyfin em `NotificationUsername`).
- O Jellyfin roda na rede de casa e **envia** os eventos para o Gamidas (o servidor nunca acessa o Jellyfin). Em `/watched`, "Gerar token" cria um token de 48 caracteres mostrado **uma única vez**; só o SHA-256 dele fica no banco. Gerar outro invalida o anterior; "Desconectar" apaga a conexão, mas não o histórico.
- No Jellyfin: instalar o plugin **Webhook**, criar um **Generic Destination** com a URL `https://<domínio>/api/webhooks/jellyfin`, marcar só **Playback Start** e **Playback Stop**, deixar o **User Filter** vazio (um único destino conta todos os usuários do Jellyfin), tipos Movies, Episodes e Videos, marcar **Send All Properties** e adicionar o header `X-Gamidas-Token: <token>` (também aceita `Authorization: Bearer <token>`).
- O endpoint (`routes/api.php`) não usa sessão nem CSRF, é limitado a 120 requisições por minuto por IP e responde: **401** para token ausente ou inválido; **422** quando o corpo não é um evento do Jellyfin (sem `NotificationType`, por exemplo com "Send All Properties" desligado) ou falta `ItemId`/`Name`; **200** com `recorded`, `duplicate`, `tracked` (andamento atualizado) ou `ignored`. Qualquer evento autenticado atualiza "último evento recebido".
- Só contam filmes, episódios e vídeos (`Video`, `MusicVideo`); música, audiolivros e outros eventos são ignorados. Valores podem vir como JSON ou texto (template próprio).
- **Histórico**: `PlaybackStop` com `PlayedToCompletion` (o Jellyfin marca ao passar do ponto de "assistido") registra o item e apaga o andamento dele daquela pessoa.
- **Continuar assistindo** (`watch_progress`, uma linha por residência + pessoa + item): `PlaybackStart` marca o item como "assistindo agora" (com a posição de `PlaybackPositionTicks`); `PlaybackStop` antes do fim guarda onde parou e quando. Parar antes de **1 minuto** não conta: some da lista, a menos que uma sessão anterior tenha ido além (aí só deixa de estar "assistindo agora"). Se o evento de parada se perder, o item deixa de aparecer como "assistindo agora" depois da duração dele + 30 min (4 h quando a duração é desconhecida). A lista mostra os 12 mais recentes; qualquer membro pode tirar um item dela, e ele volta se alguém retomar.
- **Séries em andamento**: o último episódio assistido de cada série nos últimos 6 meses (até 12 séries), comparando nomes sem maiúsculas e acentos.
- O horário vem de `UtcTimestamp` convertido para `America/Sao_Paulo` (ausente, ilegível ou no futuro: agora). Um item conta **uma vez por dia local para a casa** (índice único residência + item + dia), então eventos repetidos — ou duas pessoas assistindo o mesmo item no mesmo dia — não duplicam (fica quem terminou primeiro); assistir de novo em outro dia registra outra vez.
- A duração vem de `RunTimeTicks` (ou `RunTime` "hh:mm:ss"); o tempo assistido nos totais soma a duração dos itens, não o tempo real de tela. Séries contam uma vez cada, ignorando maiúsculas e acentos.
- **Detalhes do TMDB** (`/watched/{id}` e `/watched/progress/{id}`): com `TMDB_TOKEN` (o "API Read Access Token" de uma conta do themoviedb.org) no `.env` do servidor, a página mostra pôster, fundo, sinopse, slogan, gêneros, nota, direção (filmes) ou criação e temporadas (séries), elenco principal (12) e, em episódios, o episódio (imagem, sinopse, data). Os ids externos do item vêm do webhook (`Provider_tmdb`, `Provider_imdb`, `Provider_tvdb`… guardados em `provider_ids`): filmes pelo id do TMDB ou do IMDb; episódios pelo IMDb/TVDB do episódio (o TMDB devolve a série, temporada e número); sem ids, busca pelo título (filmes) ou nome da série e ano, tentando de novo sem o ano. Textos em `TMDB_LANGUAGE` (padrão `pt-BR`). A busca do item fica em cache por 30 dias e os detalhes por 7; falhas do TMDB não são guardadas, a página mostra só o que veio do Jellyfin e tenta de novo na próxima visita. Sem token, nada é consultado. Imagens são carregadas direto de `image.tmdb.org`; a página traz o aviso de atribuição exigido pelo TMDB.
- Eventos enviados com o site fora do ar (por exemplo durante o deploy) se perdem: o plugin não reenvia. Um item pode ser removido do histórico manualmente.

### Jogos (Steam)

- **Configuração.** Gere uma chave da Web API em `steamcommunity.com/dev/apikey` (qualquer conta Steam serve) e defina `STEAM_API_KEY` no `.env` do servidor; a chave nunca vai para o repositório nem para o log (ela vai na URL das chamadas, então URLs e erros de conexão não são registrados). Textos em `STEAM_LANGUAGE` (padrão `brazilian`) e preços na moeda de `STEAM_COUNTRY` (padrão `br`). Sem chave, a página explica como configurar e nada é consultado.
- **Uma conta por usuário, privada.** Conta (`steam_accounts`), jogos (`steam_games`), conquistas (`steam_achievements`) e tempo por dia (`steam_playtime_days`) pertencem a **quem conectou**; jogos de outra pessoa respondem **404** e a página de cada membro só mostra a própria conta. Uma conta Steam só pode estar conectada a um usuário; conectar outra conta substitui a anterior e apaga o que veio dela. **Desconectar** apaga a conta e tudo o que foi sincronizado (inclusive o histórico por dia).
- **Conectar.** "Entrar com a Steam" usa o login OpenID 2.0 da própria Steam: o usuário entra em `steamcommunity.com` e volta com o SteamID64, que o servidor confirma com a Steam (`check_authentication`) — a senha nunca passa pelo Gamidas. O retorno só é aceito com o `state` de uso único guardado na sessão, a identidade em `https://steamcommunity.com/openid/id/<SteamID64>`, a URL de retorno exata e identidade, retorno e nonce cobertos pela assinatura. Alternativamente, o perfil pode ser informado como SteamID64 (17 dígitos), link `/profiles/<id>`, link `/id/<nome>` ou só o nome do link personalizado (resolvido por `ResolveVanityURL`); o perfil precisa existir.
- **Privacidade do perfil.** A biblioteca só é lida com **Detalhes do jogo** públicos no perfil Steam. Com os detalhes privados, o perfil é atualizado, a biblioteca fica como estava e a página mostra o motivo; conquistas de perfil privado também dão erro explicado.
- **Sincronização.** Ao conectar e em "Sincronizar", lê-se na hora o perfil (`GetPlayerSummaries`: nome, avatar, status, o que está jogando, criação da conta), nível/XP/insígnias (`GetBadges`), banimentos (`GetPlayerBans`: VAC, em jogos, da comunidade e de trocas — o perfil mostra "Sem banimentos" ou quantos e há quantos dias o último), a biblioteca (`GetOwnedGames`, com jogos gratuitos jogados: tempo total, últimas 2 semanas, por plataforma e último jogo) e a lista de desejos; as conquistas e estatísticas ficam com o `steam:sync` agendado e com a página de cada jogo, então o botão nunca espera por elas. Jogos que saem da biblioteca (reembolso) ficam marcados como fora dela e somem da lista, mas mantêm o histórico; voltam se reaparecerem.
- **Histórico por dia.** A Steam só informa o total de cada jogo, então o tempo de cada dia é o **crescimento do total entre duas leituras**, creditado ao dia em que o jogo foi jogado por último (se estiver entre as duas leituras) ou ao dia da leitura, e nunca maior que o tempo decorrido entre elas (mais 5 minutos). A primeira leitura só marca o ponto de partida; um jogo que aparece depois dela (comprado e jogado entre duas leituras) conta as horas que já tem, dentro do mesmo limite. Os gráficos mostram os últimos 12 meses e 30 dias.
- **Conquistas e estatísticas.** Por jogo: o esquema (`GetSchemaForGame`: nome, descrição e ícones das conquistas e nomes das estatísticas, no idioma configurado; em cache por 7 dias), o que foi desbloqueado e quando (`GetPlayerAchievements`) a porcentagem de todos os jogadores que desbloquearam cada uma (`GetGlobalAchievementPercentagesForApp`, em centésimos de ponto percentual; cache de 1 dia, falhas não são guardadas) e o valor de cada estatística do jogador (`GetUserStatsForGame`, guardadas em `steam_games.stats`, até 300 por jogo, na ordem do esquema e com o nome dado pelo jogo — sem nome, a página mostra o identificador legível, como "Total kills ak47"). São buscadas para jogos com tempo de jogo nunca buscados, sem estatísticas ainda ou jogados desde a última busca (os mais recentes primeiro) e, ao abrir a página de um jogo nessa situação, logo depois de a página aparecer. Um jogo em que a Steam falha (erro 5xx) é pulado e tentado de novo na próxima vez, sem travar os outros; chave recusada, limite de consultas, perfil privado ou Steam fora do ar interrompem a busca. Na página do jogo as conquistas aparecem numa linha com o progresso, e a lista abre ao clicar; abaixo de 10% dos jogadores a conquista é marcada como **rara**; conquistas ocultas ainda bloqueadas escondem a descrição até o usuário pedir.
- **Lista de desejos** (`steam_wishlist_items`). Lida a cada sincronização (`IWishlistService/GetWishlist`: jogo, posição e data em que entrou) com os dados da loja de cada jogo (`IStoreBrowseService/GetItems`, 50 por consulta, no idioma e país configurados): nome, preço e preço original em **centavos inteiros** na moeda da loja (mais o texto que a loja mostra, ex. "R$33,99"), desconto, gratuito, lançamento ("Em breve" quando a loja diz ou a data é futura), análises (rótulo, % positivas, quantidade) e imagem. A lista é substituída pela da Steam (o que saiu é apagado); um jogo que a loja não mostra fica com o último nome conhecido (ou "App <id>"). Com os detalhes de jogo privados, a lista guardada não é tocada. A página segue a ordem da Steam (sem posição por último, os mais novos primeiro), marca os que já estão na biblioteca e soma o total e a economia das promoções só quando a loja é a do Brasil (`STEAM_COUNTRY=br`), em reais.
- **Amigos.** Lidos da Steam logo depois de `/games/friends` aparecer (`GetFriendList` e `GetPlayerSummaries`, 100 por consulta) e guardados só em cache por 5 minutos — nada sobre os amigos vai para o banco. Mostra nome, avatar, status, o que estão jogando (com link para a página do jogo quando ele está na sua biblioteca), quando foram vistos e desde quando são amigos; quem está jogando aparece primeiro, depois online e offline. Lista de amigos privada ou Steam fora do ar são explicadas na página (falhas não ficam em cache).
- **Tier list** (`steam_tier_entries`). Cada jogo pode estar em um tier — S, A, B, C, D ou F —, numa ordem escolhida pelo usuário. Na página, os jogos são arrastados entre os tiers (ou tocados e depois colocados pela barra que aparece embaixo, que também move para os lados e tira da lista); abaixo dos tiers ficam os jogos jogados ainda sem tier, com busca e a opção de incluir os nunca jogados. Cada mudança salva a lista inteira (`PUT /games/tiers`, a ordem de cada tier): jogos repetidos ou que não estão na biblioteca (nem já na lista) são recusados. A página de cada jogo também define o tier (vai para o fim do tier; o mesmo tier mantém o lugar) e as capas da biblioteca mostram a letra.
- **Para zerar** (`steam_backlog_entries`). Jogos da biblioteca que o usuário quer terminar, adicionados pela página — vários de uma vez: a busca na biblioteca marca quantos jogos quiser, que entram no fim da fila na ordem em que foram marcados (os que já estão na lista ficam onde estão) — ou pela página do jogo ("Quero zerar"); cada um guarda o tempo de jogo da Steam naquele momento. Marcando **Já zerei**, os jogos vão direto para os zerados, na data informada (meio-dia daquele dia; sem data, agora — datas futuras são recusadas), e os que estavam na fila também passam a zerados. Cada um está **na fila** (em ordem, que se muda com as setas), **jogando** ("Comecei" marca a data) ou **zerado** ("Zerei" marca a data e o tempo de jogo, para mostrar quanto foi jogado desde que entrou na lista). "Jogar de novo" volta o jogo para o fim da fila e esquece as datas. A página separa jogando, fila e zerados (mais recentes primeiro, com o tier de cada um).
- **As listas são do usuário.** A tier list e a lista para zerar pertencem a **quem as fez** (registros de outra pessoa respondem **404**) e guardam o id do jogo na Steam e o nome: **desconectar a Steam não as apaga**, e ao conectar de novo elas voltam a se ligar à biblioteca. Sem a Steam conectada, as páginas delas mandam para `/games`. Mudanças nas listas aceitam até 240 por minuto (`games-writes`).
- **Páginas sem espera.** Nenhuma página espera a Steam: a página do jogo mostra na hora o que está guardado (tempo, plataformas, histórico) e carrega em seguida, em duas requisições paralelas (deferred props do Inertia), a página da loja e as conquistas/estatísticas; a aba Amigos faz o mesmo com a lista. A biblioteca é lida sem models do Eloquent (só as colunas da lista) e as imagens são montadas no navegador a partir do id do jogo, o que mantém a página leve com milhares de jogos.
- **Loja.** A página do jogo mostra os dados públicos da loja (`store.steampowered.com/api/appdetails`, sem chave): descrição, gêneros, recursos, desenvolvedora, publicadora, lançamento, Metacritic, análises, preço, plataformas, controle e capturas de tela; em cache por 7 dias, falhas não são guardadas e a página continua com o que foi sincronizado. Imagens vêm direto dos CDNs da Steam (capa da biblioteca, cabeçalho ou ícone, nessa ordem).

### Open Finance (Pluggy)

**Configuração.** Crie uma aplicação no painel da Pluggy e preencha no `.env` do servidor `PLUGGY_CLIENT_ID`, `PLUGGY_CLIENT_SECRET` e `PLUGGY_WEBHOOK_TOKEN` (uma sequência aleatória de pelo menos 32 caracteres); depois rode `php artisan bank:webhook`, que registra na Pluggy o webhook `https://<domínio>/api/webhooks/pluggy` (evento `all`) com o cabeçalho `X-Gamidas-Token`. Alternativamente, gere o segredo de assinatura no painel e defina `PLUGGY_WEBHOOK_SIGNING_SECRET` (`whsec_...`): entregas com `X-Pluggy-Signature` válido (HMAC-SHA256 de `t.corpo`, até 5 minutos) também são aceitas. Nada disso fica no repositório. Para uso pessoal, o **Meu Pluggy** é gratuito (até 5 conexões): conecte o Nubank em meu.pluggy.ai e, no painel da Pluggy (Applications › Demo › Connect Account), use o conector **MeuPluggy**; o ID de cada conexão aparece em Connected Items e é adicionado em "Contas e cartões › Adicionar pelo ID". O botão **Conectar banco** abre o Pluggy Connect (script carregado do CDN da Pluggy só ao clicar), com um connect token de 30 minutos gerado pelo servidor.

**Privacidade.** Conexões, contas, faturas, investimentos, transações e regras pertencem a **quem conectou o banco**; registros de outra pessoa respondem **404**. Uma transação só chega à casa quando o dono a cataloga como despesa da casa. O ID da conexão (item) fica criptografado com a `APP_KEY`; o webhook acha a conexão pelo SHA-256 dele. A Pluggy conhece cada membro só por um identificador pseudônimo (`clientUserId`, HMAC do id), e uma conexão criada no widget para outra pessoa — ou já adicionada pelo outro membro — é recusada. Payloads nunca vão para o log. **Desconectar** revoga a conexão na Pluggy e apaga tudo o que foi importado por ela; as despesas e lançamentos já catalogados continuam.

**Importação.** A primeira busca traz os últimos `BANK_INITIAL_DAYS` dias (padrão 30). Depois, cada sincronização lê: tudo o que a Pluggy criou desde a última busca, seja qual for a data (parcelas de compras antigas chegam com a data da compra); tudo o que tem data nos últimos 45 dias (mudanças de situação perto do fechamento da fatura); e os ids que o webhook disse terem mudado. Tudo é casado pelo id da Pluggy, então importar duas vezes não duplica, e atualizar muda só o que vem do banco (data, valor, situação, fatura), nunca o que o dono decidiu. O webhook responde na hora e a busca roda depois da resposta (não há fila na hospedagem); se falhar, o pedido fica marcado e o `bank:sync` tenta de novo. "Buscar agora" lê o que a Pluggy tem — conexões do Meu Pluggy são atualizadas pelo banco uma vez por dia e não aceitam atualização manual.

**Valores e sinais.** Valores em centavos inteiros (o número da API passa por texto com duas casas, nunca por aritmética de ponto flutuante); a transação guarda o valor absoluto e a direção. No cartão, valor positivo é compra (saída) e negativo é pagamento ou estorno (entrada); na conta, a direção vem do `type` (`DEBIT` = saída, `CREDIT` = entrada). Datas sem hora mantêm o dia; horários reais são convertidos para `America/Sao_Paulo`.

**Classificação.** Cada transação ganha um tipo (PIX, cartão de crédito, transferência, boleto, débito, pagamento de fatura, investimento, tarifa/encargo, outro) pelos campos do Open Finance (`operationType`, `paymentData`) ou, quando faltam, pela descrição. No cartão, o Open Finance chama a compra de `PAGAMENTO` (pagamento feito com o cartão): só dinheiro entrando no cartão é pagamento de fatura. A contraparte vem de `paymentData` (quem recebeu numa saída, quem enviou numa entrada) ou do texto do PIX (`... Pix - NOME - ...` ou `... Pix|NOME|...`); CPF fica mascarado (`•••.456.789-••`), CNPJ inteiro.

**Cartão e faturas.** Faturas fechadas aparecem em "Contas e cartões". Uma compra conta no **vencimento da fatura que a paga**, nunca antes: a fatura fecha alguns dias antes do vencimento e leva tudo desde o fechamento anterior — vencendo dia 10 e fechando dia 3, uma compra em 12/11 vence em 10/12 e uma em 02/11, em 10/11. Compra numa fatura que o banco informou conta no vencimento dela; nas demais, o ciclo é projetado mês a mês a partir das faturas conhecidas e do vencimento atual do cartão (inclusive para trás e por cima de faturas que o banco não mandou), com o fechamento informado pelo banco ou, sem ele, 7 dias antes do vencimento (como no Nubank); sem nenhum vencimento, conta a data da compra. Parcelas vencem uma fatura depois da outra: a 1ª com a fatura da compra, a 3ª duas faturas depois (parcelas de compras antigas chegam com a data da compra). Despesas da casa pendentes de compras no cartão que tinham ficado num mês anterior ao da fatura foram movidas para o vencimento dela (só para a frente; pagas e datas postas à mão depois ficam; auditoria `bank.moved_to_bill`). **Pagamento de fatura** (no cartão e na conta) é ignorado automaticamente: as compras já entram pelo cartão, então nada é contado duas vezes. Encargos (IOF, juros) entram como as transações que são; os encargos da fatura são só informativos. Parcelas chegam uma a uma e a despesa criada guarda o número (`Parcela 2/10`); uma parcela já cadastrada à mão com o mesmo valor e número é sugerida para vínculo, sem duplicar. Compra pendente que o banco apaga e recria com outro id perto do fechamento herda o que foi decidido para a antiga; transação catalogada que some do banco fica marcada como **removida pelo banco** (a despesa continua) até reaparecer.

**Compensação (estorno × cobrança).** Uma entrada e uma saída da **mesma conta**, com o **mesmo valor**, que se anulam ficam as duas ignoradas, apontando uma para a outra (`offset_transaction_id`): nada vira despesa e o saldo líquido é zero. Quando a entrada se diz estorno (`estorno`, `de volta`, `devolução`, `reembolso`, `ressarcimento`, `cancelamento`/`cancelado`) e as descrições batem sem essa palavra (ex.: `IOF de "Zenrows.Com"` e `IOF de volta de Zenrows.Com`), o par é compensado **sozinho** na importação, numa janela de 60 dias para os dois lados — o estorno pode vir com data anterior à cobrança. Isso acontece antes das regras automáticas, e transações de uma mesma busca são todas gravadas antes de serem tratadas, então a ordem de chegada não importa; com duas cobranças iguais, fica a de data mais próxima (só pares em que cada lado é a melhor opção do outro). Pares já importados antes são compensados quando a busca os lê de novo. Sem a palavra de estorno, o mesmo valor de volta em até 7 dias — no cartão, ou da mesma contraparte numa conta — só é **sugerido** ("Anula X: compensar as duas"). Se a cobrança já foi catalogada (por exemplo, por uma regra automática antes de o estorno chegar), o estorno sugere "desfazer e compensar", que desfaz a catalogação (recusado se a despesa da casa criada já foi paga) e compensa. Também dá para compensar à mão ("Compensar com outra" lista as pendentes da mesma conta, valor e direção oposta) ou **várias de uma vez**: marque-as na lista (a seleção continua ao trocar de página ou filtro) e, quando a soma das entradas for igual à das saídas, **Compensar** ignora todas juntas — ex.: um PIX recebido de R$ 370,00 e dois enviados, de R$ 366,64 e R$ 3,36. Precisam ser da mesma conta e estar na caixa (2 a 50 por vez); num grupo, todas apontam para a primeira, e ela para a segunda. **Desfazer** em qualquer uma devolve todas à caixa. Se o banco recria uma com outro id, a nova herda o lugar dela; se uma some sem ser recriada, as outras voltam para a caixa. Somas diferentes (estorno parcial) não são compensadas. Auditoria: `bank.offset`.

**Caixa de entrada.** A janela "Catalogar" mostra primeiro as opções do dia a dia (despesa da casa, já cadastrada, pessoal; ou receita) e a sugerida para a transação; as demais ficam em "Mais opções". Para cada transação: **despesa da casa** (nova despesa avulsa, dividida pelos salários, vencimento sugerido pela data de referência; como quem cataloga é o criador, quem confirma o pagamento é o outro membro, que vê o selo "Extrato de Bruno" na despesa); **despesa pessoal**, **receita** ou **investimento** (lançamento em Finanças pessoais); **já cadastrada** (vincula a uma despesa da casa ainda sem transação: no topo, as sugeridas num intervalo de 45 dias do vencimento da fatura ou do dia da compra, de mesmo valor, valor a definir, mesma parcela ou título parecido; abaixo, qualquer outra despesa pendente de um ano atrás a três meses à frente, com busca por nome, mês ou "paga", para quando a sugestão não acerta — um PIX para uma pessoa que paga uma conta da casa: o valor da despesa passa a ser o do banco, o que preenche contas variáveis, e ela é marcada como paga na data da transação **se** a política `confirmPayment` deixar — uma despesa da casa que você mesmo cadastrou continua esperando o outro membro); **acerto da casa** (abaixo); ou **ignorar**. Despesas **já pagas** à mão antes de o banco ser conectado também podem ser vinculadas, para o histórico importado se encaixar nelas sem duplicar: entram nas sugestões (inclusive nas das regras de recorrência, que então apontam para o mês certo em vez do próximo pendente; no empate, a pendente vem antes) e na lista, as de três meses antes a três meses depois das transações da página, com o selo "Pago". Como despesa paga não pode ser editada, o vínculo só anexa o comprovante do banco: valor e pagamento continuam como estão, mesmo que o banco mostre outro valor. Saídas não viram receita e entradas só viram receita, acerto da casa ou são ignoradas. Uma despesa só pode estar vinculada a uma transação. **Desfazer** devolve a transação à caixa: apaga a despesa criada (se ainda pendente — paga, é preciso reabrir antes) ou o lançamento pessoal criado; um vínculo só é desfeito, sem mexer no valor nem no pagamento. Tudo fica na auditoria (`bank.catalogued`, `bank.ignored`, `bank.reopened`, `bank.connected`, `bank.disconnected`).

**Investimentos.** Cada busca grava as posições de investimento da conexão (saldo, valor aplicado `amountOriginal`, lucro `amountProfit` e valor líquido para resgate `amountWithdrawal`) e o **saldo do dia** de cada uma (`bank_investment_snapshots`, uma linha por posição e dia; a última busca do dia vale). A Pluggy só informa o saldo atual, então o gráfico de evolução começa no dia em que isso entrou no ar e cresce a cada dia. No total de um dia, uma posição sem busca naquele dia entra com o último saldo conhecido; uma resgatada por inteiro some da lista de posições, mas o histórico dela fica (até o fim dela), para o gráfico não mudar para trás. O valor aplicado é o do banco ou, sem ele, saldo − lucro; posições sem nenhum dos dois ficam fora do valor aplicado e do rendimento (que é bruto, antes do IR). Os aportes por mês são os lançamentos de investimento de Finanças pessoais dos últimos 12 meses. Desconectar o banco apaga também o histórico.

**Lançar antigas.** Para limpar o acumulado sem revisar uma a uma, "Lançar antigas" (em "Para catalogar") cataloga de uma vez as pendentes que contam **antes do mês escolhido** (padrão: o mês atual), das mais antigas para as mais novas, até 300 por clique (o aviso diz quantas faltam). Conta a data de referência: compra no cartão vale pelo vencimento da fatura, então uma compra de 25/10 que vence em 10/11 fica na caixa se o mês escolhido for novembro. Cada uma recebe a sugestão, quando há (regra, despesa que bate, compensação, acerto); sem sugestão — ou quando ela não serve mais —, vira lançamento pessoal com o **próprio nome** da transação: saída vira despesa pessoal (aplicação vira investimento) e entrada vira receita (resgate de aplicação é ignorado). Nenhuma regra é criada, e cada uma pode ser desfeita como qualquer outra.

**Acerto da casa.** Para uma casa de **dois membros**: quem cadastra as contas paga-as do próprio banco e o outro devolve, de uma vez, a parte dele no mês (ex.: PIX de R$ 614,58 da Letícia para o Bruno). Na caixa de entrada, qualquer PIX ou transferência (entrada ou saída) pode ser catalogado como **acerto da casa**: a lista mostra as despesas da casa pendentes, de um ano atrás a três meses à frente, agrupadas por mês, cada uma com a parte de quem não a cadastrou — o que quem enviou devia conta a favor; o que quem recebeu devia nas contas cadastradas por quem enviou é descontado (acerto **líquido**). Vem marcado o mês mais próximo da transferência cuja soma bate exatamente com o valor (só a parte de quem enviou, ou o líquido), e o rodapé mostra quanto falta ou passa (as partes não podem passar do valor em mais de R$ 1,00 quando o acerto paga despesas cadastradas por quem o registra; sem o nome do outro membro no extrato, ele as confirma em Despesas); uma transferência que bate assim também é **sugerida** sem regra. Ao registrar, tudo ou nada: cada despesa fica paga na data da transferência, em nome de quem devia a parte, com o evento "Acerto da casa: PIX de 03/11/2026 (R$ 614,58)" no histórico (o autor é quem registrou), o selo "Acerto de 03/11" em Despesas e uma linha em `bank_settlement_items` (transação, despesa, quem pagou, valor da parte). Nada entra em Finanças pessoais: a parte da casa já é calculada pelos salários. Uma despesa entra uma vez no acerto de cada membro: se o outro também conectou o banco, o mesmo PIX visto do lado dele lista as despesas já acertadas ("Já acertada") e só as vincula, sem pagar de novo. Despesas acertadas não podem ser reabertas uma a uma; **Desfazer** o acerto reabre todas (motivo "Acerto da casa desfeito na caixa de entrada."), exceto as que o acerto do outro membro ou o acerto do mês (veja [Confirmação de pagamento](#confirmação-de-pagamento)) também cobre. "Lembrar" cria uma regra de acerto: no mês seguinte o PIX chega com o mês que bate pré-marcado; se a regra for automática, o acerto é registrado já na importação quando algum mês bate, e senão a transação fica na caixa pedindo a escolha das despesas.

**Dividir valor.** Uma saída pode ser dividida em **partes** (2 a 10), cada uma catalogada por conta própria: **despesa existente**, **despesa da casa** nova, **despesa pessoal** ou **investimento** — ex.: de uma compra de R$ 454,41, R$ 170,00 pagam a parcela da Instalação já cadastrada e R$ 284,41 viram despesa pessoal. A soma das partes tem de bater exatamente com a transação (uma parte fica com o **restante** até você digitar o valor dela; o rodapé mostra quanto falta ou passa). Ao escolher em "Despesa existente" uma despesa de valor menor que a transação, o diálogo oferece **Dividir valor** já com ela e o resto em despesa pessoal. Cada parte segue a regra do seu tipo: a despesa existente recebe o comprovante (pendente, passa a valer o valor da parte e é marcada como paga **se** `confirmPayment` deixar; paga, só ganha o comprovante); a despesa da casa nova fica pendente para o outro membro confirmar, com o selo do extrato; as pessoais entram em Finanças pessoais com a data escolhida. Título por parte (padrão: nome da transação); data e observações valem para as partes novas. Uma despesa entra numa parte só, e a despesa vinculada por uma parte não é mais oferecida para outra transação. Tudo ou nada; uma linha por parte em `bank_split_items` (transação, tipo, valor, despesa ou lançamento) e as partes na auditoria. A divisão **não vira regra**. **Desfazer** desfaz cada parte: apaga as despesas da casa criadas (recusa se alguma já foi paga) e os lançamentos pessoais, e só desvincula as despesas existentes, sem mexer em valor ou pagamento.

**Várias de uma vez.** Na caixa de entrada dá para marcar transações (uma a uma ou todas da página; a seleção continua ao trocar de página ou filtro) e **ignorar** ou lançar como **pessoais** até 200 de uma vez: saídas viram despesa pessoal e entradas, receita, cada uma com o próprio nome e a data de referência, mesmo que tivesse outra sugestão. É tudo ou nada: se alguma não está mais na caixa, nenhuma é catalogada. Nenhuma regra é criada, e **Desfazer** é uma a uma. A mesma seleção serve para compensar.

**Regras.** Catalogar com "Lembrar" (padrão; a linha resume o que a regra fará, e "Ajustar" abre o valor e o "Catalogar sozinho") cria ou atualiza a regra exata da chave da transação — o nome da contraparte, ou a descrição sem números (parcelas e códigos mudam), sem maiúsculas, acentos ou pontuação. A regra vale **para qualquer valor** ou **só para o valor da transação**: assim a mesma pessoa pode ter várias regras (PIX de R$ 1.500,00 para a Letícia → Parcela da casa; outros valores → Academia). Ao escolher algo diferente do que uma regra sugeriu, a nova regra já vem marcada "só este valor" e a antiga continua valendo para os demais valores. Regras são comparadas com o nome da contraparte e também com a descrição, então regras escritas a partir de qualquer um dos dois funcionam. Um **acerto da casa** cria uma regra de acerto (sem título). Vincular a uma despesa **recorrente** cria uma regra para a recorrência: as próximas transações sugerem o mês dela mais próximo da data (ex.: PIX para Fulano → Aluguel de dezembro). As próximas transações que batem vêm com a **sugestão** pré-preenchida e um botão **Confirmar** (ou "Confirmar sugestões" para todas); ajustar a sugestão atualiza a regra. Em "Para catalogar", o filtro **Sugestão** separa as transações com sugestão (regra, despesa que bate ou compensação) das que precisam ser catalogadas à mão; como a sugestão é calculada transação a transação, o filtro olha as 500 pendentes mais recentes. Regra marcada como **automática** ("Catalogar sozinho") cataloga já na importação e, ao ser marcada — ao salvar a regra em `/bank/rules` ou ao catalogar com "Lembrar" e "Catalogar sozinho" —, também cataloga na hora as **pendentes** que batem com ela: só aquelas em que ela é a regra escolhida (pela precedência abaixo) e cuja sugestão na caixa é ela mesma, então um estorno esperando compensação, uma recorrência sem mês perto da data ou uma despesa já tomada deixam a transação na caixa. O aviso mostra quantas pendentes foram verificadas, quantas batem com a regra e quantas foram catalogadas (ou vinculadas, numa recorrência). Em `/bank/rules` dá para ver, buscar, criar (com "é igual a" ou "contém" e valor opcional), editar e remover regras. Precedência: a regra do valor exato vence as de qualquer valor; depois a exata vence as de "contém", e entre essas a mais longa. Remover uma regra não muda o que já foi catalogado.

### Base de Conhecimento

- Matérias (`knowledge_subjects`), categorias (`knowledge_categories`), páginas (`knowledge_pages`) e anexos (`knowledge_attachments`) pertencem a **um usuário**: cada pessoa monta a própria base e não vê a do outro membro. Políticas respondem **404** para registros alheios, e IDs de matéria ou categoria enviados pelo navegador só são aceitos se forem do próprio usuário.
- Categorias são opcionais e cada matéria tem as suas. Uma categoria pode ficar dentro de outra da mesma matéria (`parent_id`), até 5 níveis; nunca dentro dela mesma ou de uma subcategoria dela. Cada página fica em no máximo uma categoria. Excluir uma categoria **não** apaga nada dentro dela: as páginas e subcategorias vão para o fim da categoria de cima (no primeiro nível, as páginas vão para "Sem categoria" e as subcategorias sobem para o primeiro nível). No sumário e na navegação entre páginas, cada categoria vem com as páginas dela e depois as subcategorias, em ordem; por último, as páginas sem categoria; páginas arquivadas ficam de fora.
- Até out/2026 a seção se chamava "Estudos" (tabelas `study_*`, capítulos em vez de categorias, rota `/study`). A migração `2026_10_25_000001_move_study_to_knowledge_base` copia os dados para as tabelas `knowledge_*` mantendo os ids, transforma capítulos em categorias de primeiro nível, renomeia os blocos de anexo dentro das páginas e move os arquivos de `study/` para `knowledge/`. Links antigos em `/study/...` redirecionam.
- O conteúdo da página é o documento do editor (Tiptap/ProseMirror, JSON). No servidor ele é reconstruído com uma lista fechada de blocos, marcas e atributos: links só `http(s)` e `mailto`, blocos de anexo só com anexos da própria página. O modo de leitura monta o documento como componentes React, sem injetar HTML. O texto puro (`content_text`) alimenta a busca.
- **Salvamento automático**: cada salvamento leva a revisão em que o editor se baseou. Se a página foi salva em outra aba ou aparelho depois disso, o servidor responde **409** e nada é sobrescrito até a pessoa escolher entre a versão salva e a dela. Falhas de rede tentam de novo sem perder o texto; ao sair do editor ou mandar o app para segundo plano, salva na hora.
- **Anexos**: imagens JPEG, PNG, WebP ou GIF (até `KNOWLEDGE_MAX_IMAGE_KB`, padrão 10 MB), PDFs e arquivos do Office — PowerPoint `.pptx`, Word `.docx`, Excel `.xlsx` (até `KNOWLEDGE_MAX_FILE_KB`, padrão 30 MB; o nome antigo `KNOWLEDGE_MAX_PDF_KB` ainda vale). O tipo é detectado pelo conteúdo do arquivo, nunca pelo nome ou pelo tipo enviado pelo navegador (SVG não é aceito; arquivos do Office são reconhecidos pelas partes internas do ZIP, como `ppt/presentation.xml`). Formatos antigos (`.ppt`, `.doc`, `.xls`) não são aceitos. Os arquivos ficam no disco privado (`storage/app/private/knowledge/<usuário>/`) com nome aleatório e só são servidos pela rota autenticada `/knowledge/files/{id}`, com `X-Content-Type-Options: nosniff`.
- Um anexo novo fica "solto" até o texto que o posiciona ser salvo; anexos tirados do texto também ficam soltos e são apagados depois do prazo (veja [Tarefas agendadas](#tarefas-agendadas)). Excluir uma página ou matéria apaga na hora os arquivos dela; duplicar uma página copia os arquivos; mover uma página para outra matéria leva os anexos junto.
- **Leitor embutido**: PDFs (pdf.js), apresentações (pptx-preview) e documentos do Word (docx-preview) abrem dentro do app, no computador e no celular, renderizados no navegador — o arquivo não sai do servidor para nenhum serviço externo. As bibliotecas só são baixadas quando um arquivo é aberto. Planilhas são só baixadas. O leitor guarda a página (ou slide) em que você está em `reading_page` / `page_count` do anexo e abre ali da próxima vez; links dentro do arquivo só funcionam se forem `http(s)` ou `mailto`.
- **Anexos da matéria** ("Adicionar anexo", ao lado de "Nova página" e "Nova categoria"): arquivos que pertencem à matéria, sem estar em nenhuma página (`is_subject_file`). Aceitam os mesmos tipos e limites, podem ser renomeados (a extensão é mantida) e excluídos, e nunca são apagados pela limpeza de anexos soltos. Arquivos dentro de páginas só saem pelo editor da página (excluí-los à parte responde 403).
- **Arquivos** (menu Estudos, abaixo de Base de conhecimento): todos os anexos das matérias e os arquivos colocados em páginas (sem as imagens do texto nem as capas), do mais novo ao mais antigo, com a matéria — e a página, quando houver — de cada um, filtro por matéria, tipo e nome.
- Status de estudo por página (não lida, estudando, revisada) é manual e opcional; a matéria mostra o progresso. Marcar, mudar status ou abrir uma página não altera a data de edição.

### Segurança e integridade

- Autenticação do starter kit (Fortify) com limite de tentativas de login, 2FA e passkeys; proteção CSRF do framework.
- Toda rota financeira exige login, e-mail verificado e participação em uma residência.
- Políticas verificam residência e dono em toda leitura e escrita. Registros de outra residência ou de outro dono respondem **404**, e a autorização acontece antes da validação.
- IDs enviados pelo navegador (membro) só são aceitos se pertencerem à residência do usuário.
- Escritas financeiras usam transações, bloqueio de linha (`lockForUpdate`), chaves estrangeiras e limite de 60 requisições/minuto por usuário.
- Auditoria (`audit_logs`) de salários, pagamentos, reaberturas, criação, edição, exclusão e mudança para pessoal de despesas e recorrências.
- Membros de uma residência não podem excluir a própria conta, para preservar o histórico.

## Premissas e limitações

- Cada usuário pertence a uma única residência. O modelo suporta mais de dois membros: a divisão é proporcional entre todos e qualquer membro diferente do criador pode confirmar o pagamento.
- Cartões de crédito não têm cadastro próprio: com o Open Finance, as compras chegam pelo banco e viram despesas avulsas (com o número da parcela); sem ele, compras parceladas são despesas avulsas com número de parcelas cadastradas à mão. Parcelas de cartão cadastradas antes dessa mudança foram convertidas em despesas avulsas parceladas, no mês do respectivo vencimento.
- A categorização automática da Pluggy (categoria, estabelecimento) é paga e não é usada: a classificação vem das regras de cada membro. Pagamentos iniciados pelo app (Pix Automático) e empréstimos estão fora do escopo; investimentos mostram só as posições e o saldo.
- Despesas e lançamentos não têm categoria: apenas título e observações.
- Não há importação automática das planilhas existentes.
- O módulo de tempo fica na mesma área autenticada (exige participação em uma residência), mas os dados são individuais. O fuso de referência é o da aplicação (`America/Sao_Paulo`).
