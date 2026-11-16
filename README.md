# Compartilha Bairro

Plataforma web para emprestar, doar e trocar objetos entre moradores de um bairro (ODS 11 e 12 da ONU). PHP 8+, MySQL/MariaDB com PDO, HTML/CSS/JS, sem Node.js, Docker ou serviços pagos.

## 1. Requisitos

- Windows com XAMPP (PHP 8.1 ou superior, Apache, MySQL/MariaDB 10.4+ ou MySQL 5.7+). Extensões `pdo_mysql`, `fileinfo` e `mbstring` (ativas por padrão no XAMPP).
- VS Code (opcional) e phpMyAdmin (já incluso no XAMPP).

## 2. Colocar o projeto no htdocs

Copie a pasta `compartilha-bairro` para `C:\xampp\htdocs\`. O resultado deve ser `C:\xampp\htdocs\compartilha-bairro\public\index.php`.

O Apache precisa ler o `.htaccess` de `public/`: no XAMPP padrão isso já funciona (`AllowOverride All` e `mod_rewrite` ativos). Se as rotas derem 404, confira essas duas configurações em `C:\xampp\apache\conf\httpd.conf`.

## 3. Iniciar Apache e MySQL

Abra o XAMPP Control Panel e clique em **Start** em Apache e MySQL.

## 4. Criar o banco

1. Acesse `http://localhost/phpmyadmin`.
2. Aba **Importar** > escolha `database/schema.sql` > **Importar**.

O arquivo cria o banco `compartilha_bairro`, tabelas, chaves, índices e as 7 categorias iniciais. Não há anúncios de demonstração.

## 5. Configurar a conexão PDO

Copie `config/local.exemplo.php` para `config/local.php` e ajuste usuário e senha do seu MySQL. A senha do `root` no XAMPP costuma ser vazia, mas pode ter sido alterada na sua instalação:

```php
<?php
return [
    'db' => ['host' => '127.0.0.1', 'porta' => 3306, 'nome' => 'compartilha_bairro', 'usuario' => 'root', 'senha' => 'SUA_SENHA'],
    'contato_email' => 'seu@email.com',
];
```

`config/local.php` não deve ser versionado nem publicado. Chaves opcionais: `url_publica`, `upload_max` (bytes, padrão 2 MB), `debug`.

## 6. Acessar

` `

## 7. Criar a conta administrativa

Não existe administrador padrão nem senha fixa. Pelo terminal, na pasta do projeto:

```
C:\xampp\php\php.exe database\admin.php admin@seudominio.com "Nome do Administrador"
```

O script pede a senha (mínimo 12 caracteres). Se o e-mail já existir, a conta é promovida a administradora. O papel de administrador só pode ser concedido por este script (ou direto no banco), nunca por formulário.

## 8. Permissões de upload

No Windows/XAMPP a pasta `public/uploads/` já é gravável. Em Linux: `chmod 775 public/uploads` e dono igual ao usuário do Apache. O `.htaccess` dessa pasta bloqueia a execução de scripts. Só são aceitos JPG, PNG e WebP (extensão, MIME real, dimensões e tamanho verificados); os arquivos são salvos com nome aleatório.

## 9. Testes

Com Apache e MySQL rodando e o banco importado:

```
C:\xampp\php\php.exe tests\teste.php http://localhost/compartilha-bairro/public
```

Requer a extensão `curl` e `gd` do PHP (habilite `extension=curl` e `extension=gd` em `C:\xampp\php\php.ini` se necessário). O script cria registros de teste (e-mails `teste_*@exemplo.test`) no banco configurado; use um banco de desenvolvimento. Ele cobre os 15 cenários do roteiro: cadastro, login, páginas privadas, anúncios, busca, solicitações, conflitos, conclusão dos três fluxos, avaliações, autorização, uploads inválidos, área administrativa, CSRF/XSS/SQL e verificações estáticas de responsividade.

## 10. Erros comuns

- **Erro 500 / "Algo deu errado"**: normalmente a conexão com o banco. Confira `config/local.php` e se o MySQL está iniciado. Para ver detalhes, use `'debug' => true` temporariamente e consulte o log de erros do Apache.
- **404 em todas as rotas**: `mod_rewrite` desativado ou `AllowOverride` diferente de `All`.
- **CSS não carrega**: acesse pela URL com `/public/` no final.
- **Upload falha**: aumente `upload_max_filesize` e `post_max_size` no `php.ini` se precisar de imagens maiores que o limite do PHP.
- **Importação do SQL falha**: use MariaDB 10.2+ ou MySQL 5.7+ (o esquema usa coluna gerada).
- **Link de recuperação de senha**: não há envio de e-mail; o link é gravado em `storage/emails.log`.

## 11. Funcionalidades implementadas

Cadastro, login/logout, recuperação de senha por link (registrado em log local), bloqueio temporário após 5 senhas erradas, perfil público e privado com edição de dados, foto e senha; catálogo com busca, filtros combinados e paginação; publicar, editar, pausar, marcar indisponível, arquivar e excluir anúncios; solicitações para empréstimo, doação e troca com fluxo completo de status; mensagens por solicitação; avaliações de 1 a 5; notificações; denúncias; área administrativa (indicadores, denúncias, anúncios, usuários, categorias); Termos e Privacidade (textos-base para revisão jurídica).

## 12. Limitações conhecidas

- Regra de reserva do MVP: **um único empréstimo/doação/troca ativo (aceito ou em andamento) por objeto**, garantido por transação com bloqueio de linha e por índice único no banco. Não há calendário de reservas por período.
- Uma foto por anúncio. Busca por proximidade apenas por texto do bairro, sem mapa.
- Recuperação de senha sem envio real de e-mail (adequado a ambiente local; em produção é preciso configurar SMTP).
- Proteção contra força bruta apenas por bloqueio de conta no login; sem limitação geral de requisições.
- Os testes automatizados foram executados em PHP 8.3 + MariaDB 10.11 (Linux, servidor embutido do PHP), não em XAMPP/Windows. A responsividade foi verificada apenas no markup/CSS; a conferência visual em celular e tablet reais continua pendente.
- Os textos legais precisam de revisão jurídica antes de uso público.

## Estrutura e rotas

```
app/core          Banco (PDO), Rota, Sessao, Visao, Upload, Ctl, funções auxiliares
app/controllers   *Ctl: recebem a requisição, validam e escolhem a view
app/repositories  acesso ao banco e regras de negócio (consultas preparadas, transações)
app/middleware    Guarda: CSRF, login, visitante, admin
app/views         templates PHP (todo texto passa por e())
routes/web.php    tabela de rotas: método, padrão, Controller@acao, guardas
public            index.php (front controller), assets, uploads
database          schema.sql e admin.php
storage           logs locais (emails.log)
```

Toda requisição passa por `public/index.php`, que carrega o autoload, inicia a sessão e despacha pela tabela em `routes/web.php`. Todo POST tem CSRF validado automaticamente no roteador.

## Decisões de modelagem

- `solicitacoes` guarda pedido e transação na mesma tabela (o pedido evolui de status), evitando duplicar dados.
- Coluna gerada `reserva_objeto` + índice único impede duas reservas ativas do mesmo objeto, mesmo sob concorrência.
- Avaliações têm unicidade por (transação, avaliador, avaliado) e `CHECK` de nota 1 a 5.

## Atualização 1: como aplicar sobre um banco que já existe

1. Faça backup: phpMyAdmin > banco `compartilha_bairro` > Exportar.
2. phpMyAdmin > banco `compartilha_bairro` > Importar > `database/migracao1.sql`. Ele só adiciona colunas (pode ser importado mais de uma vez) e não apaga usuários, anúncios nem mensagens. Requer MariaDB (o do XAMPP) ou MySQL 8+ compatível com `ADD COLUMN IF NOT EXISTS`.
3. Copie por cima do projeto os arquivos da atualização, sem substituir `config/local.php`.
4. Instalação nova continua usando `database/schema.sql`, que já inclui tudo.

### Novidades

- **Data de retirada** já vem com a data de hoje; datas passadas são bloqueadas no navegador e no servidor.
- **Conversas** (menu e painel): caixa de entrada com todas as solicitações, última mensagem e contador de não lidas. A conversa em si continua na página da solicitação, agora com rolagem própria.
- **Bairros**: o campo oferece sugestões (lista em `app/views/_bairros.php`), mas continua aceitando qualquer texto.
- **Administração**: busca de anúncios e usuários, edição e exclusão de anúncios (exclusão só sem histórico), mudança de status, edição de usuários, criação e renomeação de categorias.
- **Segurança nos empréstimos**:
  - CPF obrigatório para publicar ou pedir empréstimos. É validado pelos dígitos verificadores e guardado só como hash HMAC mais os 2 últimos dígitos, nunca em texto. Quem vê o perfil só enxerga o selo "CPF informado". A chave do hash fica em `storage/chave.key` (gerada sozinha): faça backup dela, porque sem ela a checagem de CPF duplicado deixa de funcionar.
  - Código de retirada de 6 dígitos: o solicitante vê o código, o proprietário precisa digitá-lo para registrar a retirada. Após 5 erros um código novo é gerado.
  - Registro do estado do objeto na retirada.
  - Termo de responsabilidade aceito no pedido de empréstimo, com data registrada.
  - Reputação visível na solicitação: tempo de conta, transações concluídas, média, selo de CPF e aviso de "conta sem histórico".
  - Contas sem nenhuma transação concluída podem ter no máximo 2 solicitações em aberto.
  - Dicas de segurança na solicitação e aviso de atraso (selo "Atrasado" e notificação) quando passa a data de devolução.

### Limitações desta atualização

- O CPF não prova identidade: só confirma que o número é válido e não repetido. Para uma verificação real seria preciso consultar um serviço oficial.
- Não há foto do estado do objeto, apenas texto.
- O aviso de atraso é gerado quando o proprietário ou o solicitante abre o painel (não há tarefa agendada).
