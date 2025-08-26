# Student Social Network - SaaS para Estudantes do Ensino Médio

Uma plataforma social exclusiva para alunos do ensino médio, permitindo compartilhamento de ideias, fotos e materiais acadêmicos com foco em aprendizado colaborativo.

## 🚀 Características Principais

- **Autenticação Segura**: JWT com refresh tokens e validação CSRF
- **Perfis Detalhados**: Nome, idade, escola, formação, interesses acadêmicos
- **Feed Inteligente**: Algoritmo de relevância baseado em interesses e conexões
- **Interações Sociais**: Seguir usuários, curtir posts, comentários aninhados
- **Sistema de Roles**: Admin, Moderador e Estudante com permissões granulares
- **Upload de Arquivos**: Suporte a imagens, PDFs e documentos
- **Notificações em Tempo Real**: Sistema de notificações para interações
- **Moderação de Conteúdo**: Ferramentas para administradores e moderadores
- **Auditoria Completa**: Logs de todas as ações para compliance

## 🏗️ Arquitetura

### Modelo em Camadas (Layered Architecture)

1. **Presentation Layer**: Controllers e respostas JSON
2. **Application Layer**: Services com lógica de negócio
3. **Domain Layer**: Models com regras de negócio
4. **Persistence Layer**: Database com Repository Pattern

### Tecnologias Utilizadas

- **Backend**: PHP 8.1+ com arquitetura MVC
- **Banco de Dados**: MySQL/PostgreSQL com PDO
- **Autenticação**: JWT (Firebase) com refresh tokens
- **Segurança**: CSRF, XSS protection, SQL injection prevention
- **Upload**: Validação de arquivos e processamento de imagens
- **Logs**: Sistema de auditoria centralizado

## 📋 Pré-requisitos

- PHP 8.1 ou superior
- MySQL 8.0+ ou PostgreSQL 12+
- Composer
- Extensões PHP: PDO, JSON, OpenSSL, Mbstring

## 🛠️ Instalação

### 1. Clone o repositório

```bash
git clone https://github.com/seu-usuario/student-social-network.git
cd student-social-network
```

### 2. Instale as dependências

```bash
composer install
```

### 3. Configure o ambiente

```bash
cp env.example .env
```

Edite o arquivo `.env` com suas configurações:

```env
# Configurações do Banco de Dados
DB_HOST=localhost
DB_NAME=student_social_network
DB_USER=seu_usuario
DB_PASS=sua_senha

# Configurações JWT
JWT_SECRET=sua-chave-super-secreta-aqui
JWT_EXPIRATION=900
JWT_REFRESH_EXPIRATION=604800

# Configurações de Email
SMTP_HOST=smtp.gmail.com
SMTP_PORT=587
SMTP_USER=seu-email@gmail.com
SMTP_PASS=sua-senha-de-app

# Configurações de Segurança
CSRF_SECRET=sua-chave-csrf-secreta
```

### 4. Configure o banco de dados

Execute o script SQL para criar as tabelas:

```bash
mysql -u seu_usuario -p student_social_network < database/schema.sql
```

### 5. Configure o servidor web

#### Apache (.htaccess)

```apache
RewriteEngine On
RewriteCond %{REQUEST_FILENAME} !-f
RewriteCond %{REQUEST_FILENAME} !-d
RewriteRule ^(.*)$ index.php [QSA,L]
```

#### Nginx

```nginx
location / {
    try_files $uri $uri/ /index.php?$query_string;
}
```

### 6. Configure permissões

```bash
chmod -R 755 public/
chmod -R 777 public/uploads/
```

## 🗄️ Estrutura do Banco de Dados

### Tabelas Principais

- **users**: Perfis dos usuários
- **posts**: Conteúdo compartilhado
- **comments**: Comentários nos posts
- **followers**: Relacionamentos de seguidores
- **likes**: Curtidas nos posts
- **attachments**: Anexos dos posts
- **notifications**: Sistema de notificações
- **roles**: Sistema de permissões
- **audit_logs**: Logs de auditoria

### Índices e Performance

- Índices compostos para consultas frequentes
- Chaves estrangeiras com CASCADE
- Constraints de integridade
- Otimizações para JSON fields

## 🔐 Segurança

### Autenticação JWT

- Tokens de curta duração (15 minutos)
- Refresh tokens seguros (7 dias)
- Armazenamento em cookies HttpOnly
- Validação de assinatura e expiração

### Proteção CSRF

- Tokens únicos por sessão
- Validação em todas as operações de escrita
- Expiração automática (24 horas)
- Headers personalizados

### Validação de Input

- Sanitização de dados
- Prepared statements
- Validação de tipos e formatos
- Rate limiting para operações sensíveis

## 📱 API Endpoints

### Autenticação

```
POST   /api/auth/register          # Cadastro de usuário
POST   /api/auth/login             # Login e JWT
POST   /api/auth/logout            # Logout
POST   /api/auth/refresh           # Renovar token
GET    /api/auth/activate/{token}  # Ativar conta
POST   /api/auth/change-password   # Alterar senha
GET    /api/auth/csrf-token        # Obter token CSRF
```

### Usuários

```
GET    /api/users/{id}             # Perfil do usuário
PUT    /api/users/{id}             # Atualizar perfil
GET    /api/users/search           # Buscar usuários
GET    /api/users/by-school        # Usuários por escola
GET    /api/users/by-interests     # Usuários por interesses
POST   /api/users/{id}/follow      # Seguir usuário
DELETE /api/users/{id}/follow      # Deixar de seguir
GET    /api/users/{id}/followers   # Seguidores
GET    /api/users/{id}/following   # Seguindo
GET    /api/users/suggested        # Usuários sugeridos
```

### Posts

```
GET    /api/posts/feed             # Feed principal
POST   /api/posts                  # Criar post
GET    /api/posts/{id}             # Detalhes do post
PUT    /api/posts/{id}             # Editar post
DELETE /api/posts/{id}             # Deletar post
POST   /api/posts/{id}/like        # Curtir post
DELETE /api/posts/{id}/like        # Descurtir post
GET    /api/posts/{id}/likes       # Lista de curtidas
GET    /api/posts/{id}/comments    # Comentários do post
GET    /api/posts/search           # Buscar posts
GET    /api/posts/by-tag           # Posts por tag
GET    /api/users/{id}/posts       # Posts do usuário
```

### Comentários

```
POST   /api/posts/{id}/comments    # Criar comentário
PUT    /api/comments/{id}          # Editar comentário
DELETE /api/comments/{id}          # Deletar comentário
GET    /api/comments/{id}/replies  # Respostas do comentário
GET    /api/users/{id}/comments    # Comentários do usuário
GET    /api/comments/search        # Buscar comentários
```

## 🧪 Testes

### Executar testes

```bash
composer test
```

### Verificar qualidade do código

```bash
composer cs      # PHP CodeSniffer (PSR-12)
composer stan    # PHPStan (análise estática)
```

## 📊 Monitoramento e Logs

### Logs de Auditoria

- Todas as ações dos usuários são registradas
- Logs incluem IP, User-Agent e timestamp
- Sistema de retenção configurável
- Exportação para análise externa

### Métricas de Performance

- Tempo de resposta das APIs
- Uso de memória e CPU
- Queries de banco de dados
- Taxa de erros e exceções

## 🚀 Deploy em Produção

### Configurações de Segurança

1. **HTTPS obrigatório**
2. **Headers de segurança**
3. **Rate limiting**
4. **Validação de entrada rigorosa**
5. **Logs de auditoria ativos**

### Otimizações

1. **Cache de consultas**
2. **CDN para arquivos estáticos**
3. **Compressão gzip**
4. **Otimização de banco de dados**
5. **Load balancing**

## 🤝 Contribuição

1. Fork o projeto
2. Crie uma branch para sua feature (`git checkout -b feature/AmazingFeature`)
3. Commit suas mudanças (`git commit -m 'Add some AmazingFeature'`)
4. Push para a branch (`git push origin feature/AmazingFeature`)
5. Abra um Pull Request

## 📄 Licença

Este projeto está sob a licença MIT. Veja o arquivo [LICENSE](LICENSE) para mais detalhes.

## 📞 Suporte

- **Email**: suporte@studentnetwork.com
- **Documentação**: [docs.studentnetwork.com](https://docs.studentnetwork.com)
- **Issues**: [GitHub Issues](https://github.com/seu-usuario/student-social-network/issues)

## 🔮 Roadmap

### Versão 2.0
- [ ] Sistema de grupos de estudo
- [ ] Chat em tempo real
- [ ] Integração com APIs educacionais
- [ ] Sistema de gamificação
- [ ] Machine learning para recomendações

### Versão 2.1
- [ ] App mobile nativo
- [ ] Notificações push
- [ ] Sistema de badges e conquistas
- [ ] Analytics avançados
- [ ] Integração com calendários escolares

## 🙏 Agradecimentos

- Comunidade PHP
- Contribuidores do projeto
- Estudantes e educadores que testaram a plataforma
- Framework e bibliotecas utilizadas

---

**Desenvolvido com ❤️ para a comunidade educacional**
