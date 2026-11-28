# Segurança e controle de acesso

## Identidade e sessão

Login aceita e-mail, telefone ou chapa, mantendo a senha. `password_hash()` e `password_verify()` cuidam do segredo. Telefone é normalizado antes da comparação; chapa usa maiúsculas. Identificadores não devem apontar para pessoas diferentes. Se uma entrada corresponder a mais de uma conta, o login recusa a ambiguidade.

Sessão é regenerada ao autenticar. `refresh_user_session()` atualiza o contexto nas requisições internas; não confie em campos do navegador para determinar perfil. A opção lembrar usa tokens revogáveis. Recuperação tem código de 120 segundos, limite de cinco tentativas e fluxo de uso único em `password_reset_module.php`. Alteração de senha deve ser homologada também quanto a sessões/tokens já emitidos.

## Autorização

`can(recurso, ação)` é a porta de entrada; listas e buscas ainda precisam aplicar escopo de empresa, cliente, marca ou proprietário. Esconder um botão não protege o endpoint. Sempre valide IDs recebidos, relações entre marca/família/modelo e vínculos de empresa.

| Situação | Regra relevante |
| --- | --- |
| Master | `is_master()` reconhece `role_slug=administrador`; visão global e guardas exclusivas |
| Perfil por empresa | `usuario_empresas` permite perfis diferentes conforme empresa ativa |
| Usuário cliente | Empresa ativa e nível/perfil definem escopo; marca também restringe conteúdo |
| Colaborador no Service Desk | Colaborador do cliente e VWCO visualizam os próprios relatos conforme cláusula de acesso |
| Gestor cliente | Escopo da empresa cliente, sem gerenciamento de resolução no fluxo atual |
| Coordenação no Service Desk | Visão geral e criação; a função de gerenciamento bloqueia atualização de resolução para esse perfil |
| Edição pessoal | Nome, e-mail, telefone, chapa, foto e senha; preserva vínculos, perfil, marcas e situação |

As condições exatas estão em `bootstrap.php` (`can`, contexto e empresas acessíveis) e `service_desk_module.php` (`service_desk_access_clause`, `service_desk_can_manage`). Não recrie uma matriz paralela no JavaScript.

## Assistente e isolamento

Vídeos exigem permissão de biblioteca e escopo de marcas/compatibilidade; modelos exigem catálogo; análises de frota exigem permissão de frota. Reutilização de resposta exige contexto exato que inclui usuário, empresa e conteúdo. A semelhança textual global não é mais usada para autorizar cache. Não reative essa busca sem validar as fontes e permissões.

## Entrada e saída

POSTs usam CSRF. PDO parametriza dados; nomes dinâmicos de colunas/ordenação devem vir de listas fechadas. Use `e()` em HTML e `textContent` em texto do DOM. JSON embutido no HTML precisa de `JSON_HEX_TAG` e demais flags adequadas para não encerrar a tag `script`.

Exportação CSV neutraliza prefixos de fórmulas. Não remova essa proteção ao alterar formatação. Mensagens ao usuário não devem expor SQL, caminhos internos, senhas ou chaves; registre diagnóstico necessário sem conteúdo sensível.

## Uploads

Valide tamanho, MIME real, extensão permitida e caminho. Nome original serve para apresentação/download, não para construir caminho de gravação. Ao remover arquivo, valide `realpath` dentro da pasta correta, incluindo o separador para impedir diretórios irmãos com prefixo semelhante.

Anexos do Service Desk usam `service-desk/anexo?id=...`, com autenticação, permissão e acesso ao chamado. Os dois `.htaccess` bloqueiam a pasta direta. Teste que a hospedagem respeita essas regras. Outros assets, como fotos/documentos do catálogo e evidências do benchmark, não herdam automaticamente a mesma proteção; trate-os conforme seu grau de confidencialidade.

## Pendências de endurecimento

Honeypot, CSRF e espera por sessão na solicitação pública não equivalem a proteção antispam por IP distribuída. Login também não deve ser considerado protegido por rate limiting abrangente sem implementação específica. Antes de ampliar a exposição pública, planeje limitação de tentativas, monitoramento, revisão de dados pessoais e política de retenção.

Forçar HTTPS, proteger segredos fora do alcance HTTP e restringir o usuário do banco são responsabilidades de implantação. Configuração local não prova a segurança do ambiente publicado.
