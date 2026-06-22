# RedScope Security — Sistema de Contratação de Serviços de Pentest

Sistema web em **PHP + MySQL + Bootstrap 5** para a empresa fictícia de
cibersegurança **RedScope Security**. Permite cadastrar clientes, exibir um
catálogo de serviços de pentest, criar contratos (N:N entre contratos e
serviços) e calcular orçamentos com desconto.

> Stack: PHP 8 / Apache (XAMPP) / MySQL / Bootstrap 5 + Bootstrap Icons (CDN).

---

## 1. Estrutura de diretórios

```
/htdocs/BatRecon/
├── index.php                  → redireciona para /pages/index.php
├── .htaccess                  → Options -Indexes
├── banco.sql                  → criação + seed do banco
├── README.md
├── includes/
│   ├── db.php                 → conexão PDO (host configurável)
│   ├── header.php             → template de topo (navbar Bootstrap)
│   └── footer.php             → template de rodapé
├── functions/
│   └── calculos.php           → funções puras (parâmetros + return)
└── pages/
    ├── index.php              → dashboard (cards + contratos recentes)
    ├── clientes.php           → cadastro (POST) + listagem
    ├── servicos.php           → catálogo com filtro por categoria (GET)
    ├── contratos.php          → lista de contratos
    ├── novo_contrato.php      → criar contrato (cliente + serviços)
    └── contrato_detalhe.php   → detalhe + cálculo do total final
```

---

## 2. Instalação no XAMPP

1. Copie a pasta do projeto para dentro de `C:\xampp\htdocs\` (já está em
   `C:\xampp\htdocs\BatRecon`).
2. Abra o **XAMPP Control Panel** e inicie **Apache** e **MySQL**.
3. **Importe o banco** de uma das formas:
   - **phpMyAdmin**: acesse `http://localhost/phpmyadmin` → aba *Importar* →
     selecione `banco.sql` → *Executar*.
   - **Linha de comando**:
     ```bash
     C:\xampp\mysql\bin\mysql.exe -u root < banco.sql
     ```
   O script cria o banco `redscope_db`, todas as tabelas e os dados de seed.
4. Acesse o sistema (ver seções de porta/DNS abaixo).

### Credenciais do banco (padrão XAMPP)
Definidas em `includes/db.php`:
```php
DB_HOST = 127.0.0.1   // em produção: IP fixo do servidor de banco
DB_USER = root
DB_PASS = (vazio)
DB_NAME = redscope_db
```

---

## 3. Configurar Apache na porta 8080

Edite `C:\xampp\apache\conf\httpd.conf`:

```apache
# Troque a porta de escuta
Listen 8080
ServerName localhost:8080
```

Se usar VirtualHost (recomendado, ver seção 4), garanta também:
```apache
<VirtualHost *:8080>
    ...
</VirtualHost>
```

Reinicie o Apache pelo XAMPP Control Panel. O sistema passa a responder em
`http://localhost:8080`.

> **Observação:** se a porta 8080 já estiver em uso por outro serviço, escolha
> outra porta livre e ajuste de forma equivalente.

---

## 4. DNS local — `redscope.local`

### 4.1 Arquivo hosts (Windows)
Edite, como **Administrador**, o arquivo:
```
C:\Windows\System32\drivers\etc\hosts
```
Adicione a linha:
```
127.0.0.1   redscope.local
```

### 4.2 VirtualHost no Apache
Edite `C:\xampp\apache\conf\extra\httpd-vhosts.conf` e adicione:

```apache
<VirtualHost *:8080>
    DocumentRoot "C:/xampp/htdocs/BatRecon"
    ServerName redscope.local
    <Directory "C:/xampp/htdocs/BatRecon">
        Options -Indexes +FollowSymLinks
        AllowOverride All
        Require all granted
    </Directory>
</VirtualHost>
```

Reinicie o Apache. O sistema fica acessível em:
```
http://redscope.local:8080
```
(o `index.php` da raiz redireciona para `pages/index.php`).

> Sem o VirtualHost, o sistema também funciona em
> `http://localhost:8080/BatRecon/`.

---

## 5. Arquitetura App ↔ Banco (separação em 2 máquinas)

Em **produção**, a aplicação e o banco de dados rodam em máquinas separadas,
ligadas por rede interna:

```
   ┌─────────────────────────┐         ┌──────────────────────────┐
   │   MÁQUINA APP (Web)      │         │   MÁQUINA BANCO (BD)     │
   │  Apache + PHP            │  TCP    │  MySQL                   │
   │  porta 8080              │ ──────► │  IP fixo: ex. 192.168.0.50│
   │  redscope.local          │  3306   │  porta 3306              │
   └─────────────────────────┘         └──────────────────────────┘
```

- O servidor de banco recebe um **IP fixo** dedicado.
- A aplicação se conecta a esse IP por meio da constante `DB_HOST` em
  `includes/db.php`. Para apontar para o banco remoto, basta alterar:
  ```php
  define('DB_HOST', '192.168.0.50'); // IP fixo do servidor de banco
  ```
- Em **desenvolvimento** (este projeto), ambos rodam no mesmo XAMPP, então
  `DB_HOST` aponta para `127.0.0.1`.

---

## 6. Diagrama das tabelas (DER textual)

```
┌──────────────────────┐
│       clientes       │
├──────────────────────┤
│ id  (PK)  INT AI      │
│ nome       VARCHAR    │
│ empresa    VARCHAR    │
│ email      VARCHAR    │
│ telefone   VARCHAR    │
│ created_at TIMESTAMP  │
└─────────┬────────────┘
          │ 1
          │
          │ N
┌─────────┴────────────┐
│      contratos       │
├──────────────────────┤
│ id  (PK)  INT AI      │
│ cliente_id (FK)──────►│ clientes.id
│ data_inicio DATE      │
│ status      ENUM      │  (Ativo / Concluído / Cancelado)
│ desconto_pct DECIMAL  │
│ observacoes TEXT      │
│ created_at  TIMESTAMP │
└─────────┬────────────┘
          │ 1
          │
          │ N
┌─────────┴────────────┐        ┌──────────────────────┐
│  contrato_servicos   │  N   1 │       servicos       │
│      (pivot N:N)     │◄───────┤                      │
├──────────────────────┤        ├──────────────────────┤
│ id  (PK)   INT AI     │        │ id  (PK)   INT AI      │
│ contrato_id (FK)─────►│ contr. │ nome        VARCHAR    │
│ servico_id  (FK)─────────────► │ categoria   ENUM       │
│ quantidade  INT       │        │ descricao   TEXT       │
└──────────────────────┘        │ preco       DECIMAL    │
                                │ duracao_dias INT       │
                                └──────────────────────┘
```

**Relacionamentos**
- `clientes` 1 — N `contratos` (FK `contratos.cliente_id`)
- `contratos` N — N `servicos` através da pivot `contrato_servicos`
  (FKs `contrato_id` e `servico_id`)

> O `banco.sql` está pronto para *Reverse Engineer* no MySQL Workbench, que
> gera o DER visual automaticamente.

---

## Estrutura do Banco de Dados

Banco: **`redscope_db`** (MySQL / InnoDB / `utf8mb4`). São **7 tabelas** no total.

### Visão geral e relacionamentos

| Tabela | Relação | Chave Estrangeira |
|--------|---------|-------------------|
| `clientes` | Tabela base — 1:N com `contratos`, `chamados` e `usuarios` | — (nenhuma) |
| `servicos` | Catálogo — N:N com `contratos` através de `contrato_servicos` | — (nenhuma) |
| `contratos` | N:1 — vários contratos pertencem a 1 cliente | `cliente_id` → `clientes.id` |
| `contrato_servicos` | Pivot N:N entre `contratos` e `servicos` | `contrato_id` → `contratos.id`<br>`servico_id` → `servicos.id` |
| `usuarios` | N:1 opcional — um usuário pode estar vinculado a 1 cliente | `cliente_id` → `clientes.id` (NULL) |
| `chamados` | N:1 — vários chamados pertencem a 1 cliente | `cliente_id` → `clientes.id` |
| `demandas` | Independente — formulário público, sem relacionamento | — (nenhuma) |

### Tabela `clientes`

| Campo | Tipo | Chave | Descrição |
|-------|------|-------|-----------|
| `id` | INT AUTO_INCREMENT | PK | Identificador único do cliente |
| `nome` | VARCHAR(100) | | Nome do contato (obrigatório) |
| `empresa` | VARCHAR(100) | | Empresa do cliente (obrigatório) |
| `email` | VARCHAR(100) | | E-mail de contato (obrigatório) |
| `telefone` | VARCHAR(20) | | Telefone (opcional) |
| `created_at` | TIMESTAMP | | Data de criação (default `CURRENT_TIMESTAMP`) |

### Tabela `servicos`

| Campo | Tipo | Chave | Descrição |
|-------|------|-------|-----------|
| `id` | INT AUTO_INCREMENT | PK | Identificador único do serviço |
| `nome` | VARCHAR(100) | | Nome do serviço de pentest (obrigatório) |
| `categoria` | ENUM('Rede','Web','Mobile','Social Engineering','Cloud') | | Categoria do serviço (obrigatório) |
| `descricao` | TEXT | | Descrição detalhada do serviço |
| `preco` | DECIMAL(10,2) | | Preço unitário em R$ (obrigatório) |
| `duracao_dias` | INT | | Duração estimada em dias (default `1`) |

### Tabela `contratos`

| Campo | Tipo | Chave | Descrição |
|-------|------|-------|-----------|
| `id` | INT AUTO_INCREMENT | PK | Identificador único do contrato |
| `cliente_id` | INT | FK | Aponta para `clientes.id` (ON DELETE CASCADE) |
| `data_inicio` | DATE | | Data de início do contrato (obrigatório) |
| `status` | ENUM('Ativo','Concluído','Cancelado') | | Situação do contrato (default `Ativo`) |
| `desconto_pct` | DECIMAL(5,2) | | Percentual de desconto aplicado (default `0`) |
| `observacoes` | TEXT | | Observações livres sobre o contrato |
| `created_at` | TIMESTAMP | | Data de criação (default `CURRENT_TIMESTAMP`) |

### Tabela `contrato_servicos` (pivot N:N)

| Campo | Tipo | Chave | Descrição |
|-------|------|-------|-----------|
| `id` | INT AUTO_INCREMENT | PK | Identificador único da linha do pivot |
| `contrato_id` | INT | FK | Aponta para `contratos.id` (ON DELETE CASCADE) |
| `servico_id` | INT | FK | Aponta para `servicos.id` (ON DELETE CASCADE) |
| `quantidade` | INT | | Quantidade contratada do serviço (default `1`) |

> Restrição `UNIQUE (contrato_id, servico_id)`: o mesmo serviço não pode ser
> repetido duas vezes no mesmo contrato.

### Tabela `usuarios`

| Campo | Tipo | Chave | Descrição |
|-------|------|-------|-----------|
| `id` | INT AUTO_INCREMENT | PK | Identificador único do usuário |
| `nome` | VARCHAR(100) | | Nome do usuário (obrigatório) |
| `email` | VARCHAR(100) UNIQUE | | E-mail de login, único (obrigatório) |
| `senha` | VARCHAR(255) | | Hash da senha (bcrypt) |
| `perfil` | ENUM('admin','cliente_ativo','visitante') | | Nível de acesso (obrigatório) |
| `cliente_id` | INT | FK | Aponta para `clientes.id`, opcional/NULL (ON DELETE SET NULL) |
| `created_at` | TIMESTAMP | | Data de criação (default `CURRENT_TIMESTAMP`) |

### Tabela `chamados`

| Campo | Tipo | Chave | Descrição |
|-------|------|-------|-----------|
| `id` | INT AUTO_INCREMENT | PK | Identificador único do chamado |
| `cliente_id` | INT | FK | Aponta para `clientes.id` (ON DELETE CASCADE) |
| `assunto` | VARCHAR(200) | | Assunto do chamado (obrigatório) |
| `mensagem` | TEXT | | Mensagem do chamado (obrigatório) |
| `status` | ENUM('Aberto','Em andamento','Fechado') | | Situação do chamado (default `Aberto`) |
| `created_at` | TIMESTAMP | | Data de criação (default `CURRENT_TIMESTAMP`) |

### Tabela `demandas`

| Campo | Tipo | Chave | Descrição |
|-------|------|-------|-----------|
| `id` | INT AUTO_INCREMENT | PK | Identificador único da demanda |
| `nome` | VARCHAR(100) | | Nome de quem solicitou (obrigatório) |
| `empresa` | VARCHAR(100) | | Empresa (opcional) |
| `email` | VARCHAR(100) | | E-mail de contato (obrigatório) |
| `tipo_servico` | VARCHAR(100) | | Tipo de serviço desejado (obrigatório) |
| `descricao` | TEXT | | Descrição da demanda (obrigatório) |
| `created_at` | TIMESTAMP | | Data de criação (default `CURRENT_TIMESTAMP`) |

### Relacionamento N:N entre `contratos` e `servicos`

Um **contrato** pode conter **vários serviços**, e um mesmo **serviço** pode
fazer parte de **vários contratos**. Esse tipo de relação (muitos-para-muitos,
ou N:N) não pode ser representado com uma única chave estrangeira — por isso
existe a tabela intermediária (pivot) **`contrato_servicos`**, que liga as duas
pontas: cada linha guarda um par `contrato_id` + `servico_id` (mais a
`quantidade`).

**Exemplo numérico:** o contrato **#1** foi fechado com **3 serviços**
(Pentest Web App, Pentest de Rede Interna e Phishing Simulation). Ele, portanto,
gera **3 linhas** na tabela `contrato_servicos`:

| id | contrato_id | servico_id | quantidade |
|----|-------------|------------|------------|
| 1 | 1 | 1 | 1 |
| 2 | 1 | 2 | 1 |
| 3 | 1 | 4 | 2 |

Para descobrir todos os serviços de um contrato, faz-se o `JOIN`:
`contratos → contrato_servicos → servicos`. Da mesma forma, o serviço de `id = 1`
(Pentest Web App) aparece tanto no contrato #1 quanto no contrato #2 — provando
que a relação funciona nos dois sentidos.

---

## 7. Funções de cálculo (`functions/calculos.php`)

| Função | Assinatura | Retorno |
|---|---|---|
| `calcularSubtotal` | `(array $servicos): float` | Soma de `preco × quantidade` |
| `calcularDesconto` | `(float $subtotal, float $percentual): float` | Valor do desconto em R$ |
| `filtrarPorCategoria` | `(array $servicos, string $categoria): array` | Serviços da categoria |
| `validarServicos` | `(array $servicos): bool` | `false` se vazio ou preço negativo |
| `servicoMaisCaro` | `(array $servicos): array` | Serviço de maior preço |

---

## 8. Como usar o sistema

1. **Dashboard** (`/pages/index.php`): visão geral — clientes, contratos ativos,
   receita total e contratos recentes.
2. **Clientes**: cadastre novos clientes pelo formulário (validação com if/else).
3. **Serviços**: navegue pelo catálogo e filtre por categoria (Rede, Web, Mobile,
   Social Engineering, Cloud).
4. **Novo Contrato**: escolha o cliente, marque os serviços, defina desconto e
   salve. O sistema grava na tabela `contratos` e na pivot `contrato_servicos`.
5. **Detalhe do contrato**: veja os serviços, subtotal, desconto e total final.
